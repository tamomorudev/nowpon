<?php

namespace App\Services;

use App\Models\Coupons;
use App\Models\PurchaseCoupos;
use App\Models\StripeLogs;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\CardException;
use Stripe\PaymentIntent;
use Stripe\Stripe;

class CouponCheckoutService
{
    private const HOLD_MINUTES = 10;
    public const CARD_UNAVAILABLE = '現在、カード決済はご利用いただけません。';

    /** 購入・返金と通知の受信で、同じサーバー設定とテスト／本番の区分を確認する。 */
    public static function webhookMode(): ?string
    {
        $key = (string) config('services.stripe.secret');
        $secret = (string) config('services.stripe.webhook_secret');
        if (!preg_match('/^(?:sk|rk)_(test|live)_\S+\z/', $key, $mode)
            || !preg_match('/^whsec_\S+\z/', $secret)) {
            return null;
        }
        return $mode[1];
    }

    /** カード入力と新規決済には、サーバー設定と同じ環境の公開キーも必要。 */
    public static function cardKey(): ?string
    {
        $mode = self::webhookMode();
        $key = (string) config('services.stripe.key');
        return $mode && preg_match('/^pk_'.$mode.'_\S+\z/', $key) ? $key : null;
    }

    /** 決済前に枠を確保する。Stripeとの通信中にはDBのロックを保持しない。 */
    public function start(Coupons $coupon, int $userId, string $method): PaymentIntent
    {
        $this->releaseExpired($coupon->id);
        $log = DB::transaction(function () use ($coupon, $userId, $method) {
            $slot = Coupons::whereKey($coupon->id)->purchasableAt(now())->lockForUpdate()->first();
            abort_unless($slot && $slot->coupon_code === $coupon->coupon_code
                && $slot->reservation_fee == $coupon->reservation_fee && $slot->customer_total == $coupon->customer_total
                && $slot->cource_start === $coupon->cource_start && $slot->store_id == $coupon->store_id,
                409, '販売状況が変わりました。クーポンの内容をご確認ください。');
            abort_unless($slot->changeOptions()['canChange'], 409, 'この枠は決済手続き中です。しばらくしてからページを更新してください。');

            return StripeLogs::create([
                'checkout_coupon_id' => $slot->id,
                'coupon_code' => $slot->coupon_code,
                'user_id' => $userId,
                'payment_method_id' => $method,
                'amount' => (int) $slot->reservation_fee,
                'currency' => 'jpy',
                'status' => 'creating',
                'stripe_response' => json_encode([
                    'attempt' => (string) Str::uuid(),
                    'total' => (int) $slot->customer_total,
                ]),
            ]);
        }, 3);

        // 未確定で作成し、決済IDの保存に成功した場合だけカードへ請求する。
        Stripe::setApiKey(config('services.stripe.secret'));
        $metadata = $this->metadata($log);
        try {
            $intent = PaymentIntent::create([
                'amount' => $log->amount,
                'currency' => $log->currency,
                'payment_method_types' => ['card'],
                'payment_method' => $method,
                'confirmation_method' => 'manual',
                'metadata' => $metadata,
            ], ['idempotency_key' => 'create-'.$metadata['checkout_attempt']]);
        } catch (ApiErrorException $e) {
            $this->releaseUnconfirmed($log);
            throw $e;
        }

        abort_unless(!empty($intent->id) && $intent->status === PaymentIntent::STATUS_REQUIRES_CONFIRMATION
            && $this->matches($log, $intent), 409, '決済情報を確認できませんでした。');
        $saved = $this->held($log)->whereNull('payment_intent_id')->update([
            'payment_intent_id' => $intent->id, 'status' => $intent->status,
        ]);
        abort_unless($saved, 409, '決済の有効時間を過ぎました。クーポンの内容をご確認ください。');
        $log->payment_intent_id = $intent->id;

        return $this->confirm($log, $intent, 'initial');
    }

    /** 本人認証から戻った会員と、認証を開始した購入試行が一致するときだけ再確定する。 */
    public function resume(StripeLogs $log, bool $aborted): PaymentIntent
    {
        Stripe::setApiKey(config('services.stripe.secret'));
        $intent = PaymentIntent::retrieve($log->payment_intent_id);
        abort_unless($this->matches($log, $intent), 409);
        if ($intent->status === PaymentIntent::STATUS_REQUIRES_CONFIRMATION && !$aborted
            && $log->status === PaymentIntent::STATUS_REQUIRES_ACTION) {
            return $this->confirm($log, $intent, 'authenticated');
        }

        return $this->resolve($log, $intent);
    }

    private function confirm(StripeLogs $log, PaymentIntent $intent, string $step): PaymentIntent
    {
        // 認証中に販売期限が切れた場合は、請求前に未確定の決済を取り消す。
        $coupon = Coupons::whereKey($log->checkout_coupon_id)->purchasableAt(now())->first();
        if (!$coupon || $coupon->coupon_code !== $log->coupon_code
            || $coupon->reservation_fee != $log->amount || (string) $coupon->customer_total !== $intent->metadata->total
            || self::holdExpired($log) || !$this->held($log)->exists()) {
            return $this->resolve($log, $intent);
        }

        try {
            $intent->confirm([
                'return_url' => route('checkout.3ds_callback', ['cid' => $log->coupon_code]),
                'use_stripe_sdk' => true,
            ], ['idempotency_key' => $step.'-'.$intent->id]);
        } catch (CardException $e) {
            // カード拒否時もStripe側で取消が確定してから再購入を許可する。
            $result = $this->resolve($log, PaymentIntent::retrieve($intent->id));
            if ($result->status !== PaymentIntent::STATUS_CANCELED) {
                return $result;
            }
            throw $e;
        }

        abort_unless($this->matches($log, $intent), 409);
        if ($intent->status === PaymentIntent::STATUS_REQUIRES_ACTION && $step === 'initial') {
            // Webhookが先着して購入が確定した行は更新しない。
            $this->held($log)->update(['status' => $intent->status]);
            return $intent;
        }

        return $this->resolve($log, $intent);
    }

    /** 期限超過だけでは枠を解放しない。次の購入・店舗操作時に決済の結果を確認する。 */
    public function releaseExpired(int $couponId): void
    {
        $log = StripeLogs::where('checkout_coupon_id', $couponId)->first();
        if (!$log || !self::holdExpired($log)) {
            return;
        }
        if (!$log->payment_intent_id) {
            $this->releaseUnconfirmed($log);
            return;
        }
        if (!config('services.stripe.secret')) {
            return;
        }

        Stripe::setApiKey(config('services.stripe.secret'));
        try {
            $this->resolve($log, PaymentIntent::retrieve($log->payment_intent_id));
        } catch (ApiErrorException $e) {
            Log::warning('仮確保した決済の結果を照会できませんでした', ['log_id' => $log->id]);
        }
    }

    public static function holdExpired(StripeLogs $log): bool
    {
        return $log->created_at->copy()->addMinutes(self::HOLD_MINUTES)->lte(now());
    }

    private function held(StripeLogs $log)
    {
        return StripeLogs::whereKey($log->id)->where('checkout_coupon_id', $log->checkout_coupon_id);
    }

    private function releaseUnconfirmed(StripeLogs $log): void
    {
        $this->held($log)->whereNull('payment_intent_id')->update([
            'checkout_coupon_id' => null, 'status' => 'failed',
        ]);
    }

    /** 処理中や通信断では枠を保持し、成功か取消が確定したときだけ手放す。 */
    private function resolve(StripeLogs $log, PaymentIntent $intent): PaymentIntent
    {
        abort_unless($this->matches($log, $intent), 409);
        if (in_array($intent->status, [PaymentIntent::STATUS_REQUIRES_CONFIRMATION,
            PaymentIntent::STATUS_REQUIRES_ACTION, PaymentIntent::STATUS_REQUIRES_PAYMENT_METHOD], true)) {
            $intent->cancel([], ['idempotency_key' => 'cancel-'.$intent->id]);
        }
        if ($intent->status === PaymentIntent::STATUS_SUCCEEDED) {
            $this->complete($intent);
        } elseif ($intent->status === PaymentIntent::STATUS_CANCELED && $this->matches($log, $intent)) {
            $this->held($log)->update(['checkout_coupon_id' => null, 'status' => $intent->status]);
        }

        return $intent;
    }

    private function metadata(StripeLogs $log): array
    {
        $context = json_decode($log->stripe_response, true);
        return [
            'checkout_attempt' => $context['attempt'],
            'purchase_user_id' => (string) $log->user_id,
            'coupon_id' => (string) $log->checkout_coupon_id,
            'coupon_code' => $log->coupon_code,
            'total' => (string) $context['total'],
        ];
    }

    private function matches(StripeLogs $log, PaymentIntent $intent): bool
    {
        if (($log->payment_intent_id && $log->payment_intent_id !== $intent->id)
            || $intent->currency !== 'jpy' || $log->currency !== 'jpy' || $intent->amount !== (int) $log->amount) {
            return false;
        }
        foreach ($this->metadata($log) as $key => $value) {
            if (($intent->metadata->$key ?? null) !== $value) {
                return false;
            }
        }
        return true;
    }

    /** 決済直後・本人認証・Webhook・仮確保の再確認で購入確定処理を共有する。 */
    public function complete(PaymentIntent $intent): void
    {
        if (empty($intent->id) || $intent->status !== PaymentIntent::STATUS_SUCCEEDED) {
            return;
        }
        $log = StripeLogs::where('payment_intent_id', $intent->id)->whereNotNull('checkout_coupon_id')->first();
        if (!$log) {
            // 他環境の通知や処理済みの再送は、キャンセル後も含めて何もしない。
            return;
        }

        DB::transaction(function () use ($log, $intent) {
            $coupon = Coupons::whereKey($log->checkout_coupon_id)->lockForUpdate()->first();
            $held = $this->held($log)->lockForUpdate()->first();
            if (!$held) {
                return;
            }

            // 期限内に開始した決済は成功通知が販売終了後に到着しても反映する。
            if (!$coupon || $coupon->status != 0 || $coupon->coupon_code !== $held->coupon_code
                || !$this->matches($held, $intent) || $intent->amount_received !== (int) $held->amount
                || PurchaseCoupos::where('coupon_id', $coupon->id)->where('cancel_flg', 0)->exists()) {
                Log::error('決済成功通知と確保した枠が一致しません', ['log_id' => $held->id]);
                abort(409);
            }

            $purchase = PurchaseCoupos::create([
                'purchase_code' => 'PU'.random_int(1000000, 9999999),
                'coupon_id' => $coupon->id,
                'coupon_code' => $coupon->coupon_code,
                'company_id' => $coupon->company_id,
                'store_id' => $coupon->store_id,
                'purchase_user_id' => $held->user_id,
                'purchase_date' => now(),
                'status' => 0,
                'payment_id' => $intent->id,
                'payment_amount' => $held->amount,
                'created_by' => $held->user_id,
                'updated_by' => $held->user_id,
            ]);
            // 店舗売上も決済時の内訳で確定する。店舗支払額が未設定の旧クーポンでも売上を0円にしない。
            $coupon->update([
                'status' => 1,
                'purchase_date' => $purchase->purchase_date,
                'purchase_user_id' => $purchase->purchase_user_id,
                'store_pay_price' => (int) $intent->metadata->total - (int) $purchase->payment_amount,
                'service_price' => $purchase->payment_amount,
                'cancel_date' => null,
            ]);
            $held->update(['checkout_coupon_id' => null, 'status' => $intent->status]);
        }, 3);
    }
}
