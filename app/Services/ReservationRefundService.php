<?php

namespace App\Services;

use App\Models\Coupons;
use App\Models\PurchaseCoupos;
use App\Models\StripeLogs;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Refund;
use Stripe\Stripe;

class ReservationRefundService
{
    // キャンセル直後と購入履歴で、案内と再申請できる状態を揃える。
    private const RETRYABLE = [Refund::STATUS_FAILED, Refund::STATUS_CANCELED];
    private const LABELS = [
        Refund::STATUS_PENDING => '予約料の返金処理中',
        Refund::STATUS_REQUIRES_ACTION => '追加手続きが必要です',
        Refund::STATUS_FAILED => '予約料の返金に失敗',
        Refund::STATUS_CANCELED => '予約料の返金取消',
    ];
    private const MESSAGES = [
        Refund::STATUS_PENDING => '予約料の返金を処理しています。キャンセルが完了するまで再操作せずにお待ちください。',
        Refund::STATUS_REQUIRES_ACTION => '返金に追加の手続きが必要です。キャンセルは完了していません。運営にお問い合わせください。',
        Refund::STATUS_FAILED => '予約料の返金に失敗しました。購入はキャンセルされていません。',
        Refund::STATUS_CANCELED => '予約料の返金が取り消されました。購入はキャンセルされていません。',
        'unavailable' => '現在、サイトからキャンセルできません。予約は有効です。キャンセルをご希望の場合は、注文番号を添えて運営にお問い合わせください。',
        'unknown' => '返金結果を確認できませんでした。再操作せず運営にお問い合わせください。',
    ];

    public static function message(string $status): string
    {
        return self::MESSAGES[$status] ?? self::MESSAGES['unknown'];
    }

    /** 購入確認・履歴・キャンセル受付とも、利用開始のちょうど1時間前に受付を終了する。 */
    public static function cancellationDeadline($start): ?Carbon
    {
        return $start ? Carbon::parse($start)->subHour() : null;
    }

    /** 予約の取消と返金の確定を区別し、一覧・明細・再申請の判定を揃える。 */
    public static function historyStatus(Coupons $order, ?string $refund, Carbon $now): array
    {
        $start = $order->use_at;
        $cancelled = (bool) $order->cancel_flg;
        $refunded = $cancelled && $refund === Refund::STATUS_SUCCEEDED;
        $pending = $refund === Refund::STATUS_PENDING;
        $status = $label = $message = '';
        if ($cancelled) {
            // 再販売後に返金の失敗通知が届いても、元の予約は復活させない。
            $status = 'キャンセル済み';
            if (!$refunded) {
                $label = '返金状況は要確認';
                $message = '返金状況については、注文番号を添えて運営にお問い合わせください。';
            }
        } elseif ($refund !== null) {
            $status = $pending ? 'キャンセル手続き中' : 'キャンセル未完了';
            $label = self::LABELS[$refund] ?? '返金状況を確認中';
            $message = self::message($refund);
        }

        // 初回と返金失敗・取消後に限り、受付期限内であれば申請できる。
        $eligible = !$cancelled && ($refund === null || in_array($refund, self::RETRYABLE, true));
        $canCancel = $eligible && $start && self::cancellationDeadline($start) > $now;
        if ($canCancel && !CouponCheckoutService::webhookMode()) {
            $canCancel = false;
            $message .= self::message('unavailable');
        } elseif ($eligible && !$canCancel) {
            if (!$start) {
                $message .= '利用日時は店舗にご確認ください。';
            } elseif ($start <= $now) {
                $message .= '利用日時を過ぎているため、キャンセルできません。';
            } else {
                $message .= '利用時間の1時間前を過ぎているため、キャンセルできません。';
            }
        }
        return compact('start', 'cancelled', 'refunded', 'pending', 'status', 'label', 'message', 'canCancel');
    }

    /** 予約料の返金を依頼する。通信中も二重に依頼しないよう、先に決済ログを残す。 */
    public function request(PurchaseCoupos $purchase, int $reason): string
    {
        if (!$purchase->payment_id || $purchase->payment_amount <= 0 || !$purchase->coupon_code) {
            Log::error('返金に必要な決済情報がありません', ['purchase_id' => $purchase->id]);
            return 'unknown';
        }

        // キャンセル後の再販売に備え、申請時点の利用枠をナウポン側の返金記録に残す。
        $context = [
            'purchase_id' => $purchase->id,
            'cancel_reason' => $reason,
            'slot' => $purchase->only(['coupon_name', 'cource_start', 'cource_time']),
        ];
        $log = DB::transaction(function () use ($purchase, $context) {
            $order = PurchaseCoupos::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($order->cancel_flg || $order->payment_id !== $purchase->payment_id
                || (int) $order->payment_amount !== (int) $purchase->payment_amount) {
                return 'unknown';
            }
            if (PurchaseCoupos::where('payment_id', $order->payment_id)->where('id', '!=', $order->id)->exists()) {
                Log::critical('同じ決済に複数の購入があるため返金を中止しました', ['purchase_id' => $order->id]);
                return 'unknown';
            }

            $previous = StripeLogs::where('payment_intent_id', $purchase->payment_id)
                ->where('status', 'like', 'refund:%')->latest('id')->value('status');
            if ($previous) {
                $status = substr($previous, strlen('refund:'));
                if (!in_array($status, self::RETRYABLE, true)) {
                    return $status === Refund::STATUS_SUCCEEDED ? 'unknown' : $status;
                }
            }

            // 保留後の結果を受信できない場合は返金を開始せず、設定復旧後に再申請できる状態を保つ。
            if (!CouponCheckoutService::webhookMode()) {
                Log::error('返金に必要なStripe設定が不足しています', ['purchase_id' => $order->id]);
                return 'unavailable';
            }

            return StripeLogs::create([
                'coupon_code' => $purchase->coupon_code,
                'user_id' => $purchase->purchase_user_id,
                'payment_intent_id' => $purchase->payment_id,
                'amount' => $purchase->payment_amount,
                'currency' => 'jpy',
                'status' => 'refund:unknown',
                'stripe_response' => json_encode($context),
            ]);
        });
        if (is_string($log)) {
            return $log;
        }

        // 外部通信中はDBをロックしない。応答より通知が先に届く場合も同じ依頼を特定する。
        try {
            Stripe::setApiKey(config('services.stripe.secret'));
            $refund = Refund::create([
                'payment_intent' => $log->payment_intent_id,
                'amount' => (int) $log->amount,
                'metadata' => [
                    'nowpon_purchase_id' => (string) $purchase->id,
                    'nowpon_refund_log_id' => (string) $log->id,
                ],
            ], [
                'idempotency_key' => 'purchase-cancel-'.$log->payment_intent_id.'-'.$log->id,
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::warning('予約料の返金結果を確認できません', $context + [
                'request_id' => $e->getRequestId(), 'error_code' => $e->getStripeCode(),
            ]);
            return 'unknown';
        }

        return $this->record($refund, $log->id);
    }

    /** APIの応答とWebhookの双方で、同じ返金の結果を一度だけ反映する。 */
    public function record(Refund $refund, ?int $requestId = null, int $eventTime = 0): string
    {
        if (empty($refund->id) || empty($refund->payment_intent) || !is_string($refund->payment_intent)) {
            return 'unknown';
        }

        return DB::transaction(function () use ($refund, $requestId, $eventTime) {
            $logId = $requestId ?? $refund->metadata->nowpon_refund_log_id ?? null;
            $query = StripeLogs::where('payment_intent_id', $refund->payment_intent)
                ->where('status', 'like', 'refund:%');
            if ($logId !== null) {
                if (!ctype_digit((string) $logId)) {
                    return 'unknown';
                }
                $query->whereKey($logId);
            }
            $log = $query->latest('id')->lockForUpdate()->first();
            if (!$log || $log->payment_intent_id !== $refund->payment_intent
                || ($refund->currency ?? null) !== 'jpy' || $log->currency !== $refund->currency
                || ($refund->amount ?? null) !== (int) $log->amount || $refund->amount <= 0) {
                return 'unknown';
            }

            $context = json_decode($log->stripe_response, true);
            if (!isset($context['purchase_id'], $context['cancel_reason'])) {
                return 'unknown';
            }

            // 先に通知が届いたときは購入IDと依頼ごとのログIDを両方照合する。
            if (isset($context['refund_id'])) {
                if ($context['refund_id'] !== $refund->id) {
                    return 'unknown';
                }
            } elseif (!$requestId && ((string) $logId !== (string) $log->id
                || ($refund->metadata->nowpon_purchase_id ?? null) !== (string) $context['purchase_id'])) {
                return 'unknown';
            }

            $status = $refund->status ?? null;
            if (!in_array($status, [Refund::STATUS_PENDING, Refund::STATUS_REQUIRES_ACTION,
                Refund::STATUS_SUCCEEDED, Refund::STATUS_FAILED, Refund::STATUS_CANCELED], true)) {
                return 'unknown';
            }

            // 再送や順序の逆転で確定済みの状態を戻さない。再販済みの枠にも触れない。
            $previous = substr($log->status, strlen('refund:'));
            if (in_array($previous, self::RETRYABLE, true)) {
                return $previous;
            }
            if ($previous === Refund::STATUS_SUCCEEDED) {
                if ($status !== Refund::STATUS_FAILED) {
                    return $previous;
                }
                Log::critical('返金完了後に失敗通知を受信しました。要確認', ['purchase_id' => $context['purchase_id']]);
            }

            // 途中経過は通知の発生順で判断する。初回応答の遅延や同秒の通知では追加手続きの案内を優先する。
            if (in_array($status, [Refund::STATUS_PENDING, Refund::STATUS_REQUIRES_ACTION], true)) {
                $lastTime = $context['event_time'] ?? 0;
                if ($eventTime < $lastTime || ($eventTime === $lastTime
                    && ($previous === $status || $previous === Refund::STATUS_REQUIRES_ACTION))) {
                    return $previous;
                }
                $context['event_time'] = $eventTime;
            }

            $context['refund_id'] = $refund->id;
            $context['stripe_status'] = $status;
            $log->update([
                'status' => 'refund:'.$status,
                'error_code' => $refund->failure_reason ?? null,
                'stripe_response' => json_encode($context),
            ]);

            if ($status === Refund::STATUS_SUCCEEDED) {
                // 受付時に期限を判定済み。保留中に期限を過ぎても、返金が確定した購入を取り消す。
                $purchase = PurchaseCoupos::whereKey($context['purchase_id'])
                    ->where('purchase_user_id', $log->user_id)
                    ->where('payment_id', $log->payment_intent_id)
                    ->where('payment_amount', $log->amount)
                    ->lockForUpdate()->firstOrFail();
                if (!$purchase->cancel_flg) {
                    $purchase->update([
                        'status' => 2,
                        'cancel_flg' => 1,
                        'cancel_reason' => $context['cancel_reason'],
                        'cancel_date' => now(),
                    ]);
                    // 同じ枠に別の有効な購入があるときは再販しない。
                    $occupied = PurchaseCoupos::where('coupon_id', $purchase->coupon_id)->where('cancel_flg', 0)->exists();
                    if ($occupied || !Coupons::whereKey($purchase->coupon_id)->where('coupon_code', $log->coupon_code)
                        ->where('status', 1)->update([
                            'status' => 0,
                            'purchase_date' => null,
                            'purchase_user_id' => 0,
                            'cancel_date' => $purchase->cancel_date,
                        ])) {
                        Log::warning('返金後の予約枠を再販せず保持しました。要確認', ['purchase_id' => $purchase->id]);
                    }
                }
            }

            return $status;
        }, 3);
    }
}
