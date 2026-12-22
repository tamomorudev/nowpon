<?php

namespace App\Http\Controllers;

use App\Models\Coupons;
use App\Models\PurchaseCoupos;
use App\Models\SpecialFutures;
use App\Models\StripeLogs;
use App\Models\Zipcodes;
use App\Services\CouponCheckoutService;
use App\Services\ReservationRefundService;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\Webhook;

class SiteController extends Controller
{
    private const PAYMENT_UNKNOWN = '決済結果を確認できません。再操作せず運営にお問い合わせください。';

    public function list()
    {
        return view('site.list');
    }

    public function cart()
    {
        return view('site.cart');
    }

    /** 確認画面・カード決済・本人認証の復帰時に同じ販売条件と料金を参照する。 */
    private function checkoutCoupon(string $code)
    {
        return Coupons::select(Coupons::SUMMARY_COLUMNS)->addSelect('coupons.id', 'coupons.store_id', 'coupons.img_url')
            ->withStoreByCode($code)->purchasableAt(now())->first();
    }

    public function checkout(Request $request)
    {
        $coupon_code = $request->query('cid');
        abort_unless(is_string($coupon_code) && $coupon_code !== '', 404);
        $coupon = $this->checkoutCoupon($coupon_code);
        abort_unless($coupon, 404);

        $filters = $this->couponFilters($request, true);
        $stripeKey = CouponCheckoutService::cardKey();
        return view('site.checkout', compact('coupon', 'filters', 'stripeKey'));
    }

    public function charge(Request $request, CouponCheckoutService $checkout)
    {
        $code = $request->cid;
        $method = $request->payment_method_id;
        if (!is_string($code) || $code === '' || !is_string($method) || $method === '' || $request->payment_intent_id) {
            return response()->json(['success' => false, 'message' => 'クーポンとカード情報をご確認ください。'], 422);
        }
        if (!CouponCheckoutService::cardKey()) {
            return response()->json(['success' => false, 'code' => 'payment_unavailable',
                'message' => CouponCheckoutService::CARD_UNAVAILABLE], 503);
        }

        $coupon = $this->checkoutCoupon($code);
        if (!$coupon) {
            return response()->json(['success' => false, 'message' => 'このクーポンは購入できません。'], 409);
        }
        // 古い画面で金額や利用枠を確認できない場合も、決済を始めず再確認を求める。
        if ($request->input('fee') !== (string) $coupon->reservation_fee
            || $request->input('total') !== (string) $coupon->customer_total
            || $request->input('slot') !== $coupon->id.'@'.$coupon->cource_start) {
            return response()->json(['success' => false, 'message' => 'ページを更新して購入内容を再度ご確認ください。'], 409);
        }

        try {
            $intent = $checkout->start($coupon, Auth::guard('web')->id(), $method);
        } catch (\Stripe\Exception\CardException $e) {
            return response()->json(['success' => false, 'message' => $this->getCardErrorMessage($e->getDeclineCode())], 422);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::warning('カード決済の結果を確認できませんでした', ['request_id' => $e->getRequestId()]);
            return response()->json(['success' => false, 'message' => self::PAYMENT_UNKNOWN], 503);
        }

        if ($intent->status === PaymentIntent::STATUS_REQUIRES_ACTION) {
            return response()->json([
                'success' => false, 'requires_action' => true,
                'payment_intent_id' => $intent->id, 'client_secret' => $intent->client_secret,
                'redirect' => route('checkout.3ds_callback', ['cid' => $code, 'payment_intent' => $intent->id]),
            ]);
        }
        if ($intent->status === PaymentIntent::STATUS_SUCCEEDED) {
            return response()->json([
                'success' => true, 'payment_id' => $intent->id,
                'redirect' => route('checkout.complete', ['cid' => $code, 'payment_id' => $intent->id]),
            ]);
        }
        if ($intent->status === PaymentIntent::STATUS_CANCELED) {
            return response()->json(['success' => false, 'message' => '決済は取り消されました。購入内容を再度ご確認ください。'], 422);
        }

        return response()->json(['success' => false, 'message' => self::PAYMENT_UNKNOWN], 503);
    }

    private function getCardErrorMessage(?string $declineCode): string
    {
        $messages = [
            'insufficient_funds'      => '残高不足です。別のカードをお試しください。',
            'card_declined'           => 'カードが拒否されました。別のカードをお試しください。',
            'expired_card'            => 'カードの有効期限が切れています。',
            'incorrect_cvc'           => 'セキュリティコードが正しくありません。',
            'incorrect_number'        => 'カード番号が正しくありません。',
            'stolen_card'             => 'このカードは使用できません。',
            'lost_card'               => 'このカードは使用できません。',
            'fraudulent'              => 'このカードは使用できません。',
            'do_not_honor'            => 'カードが拒否されました。カード会社にお問い合わせください。',
        ];

        return $messages[$declineCode] ?? 'カードが拒否されました。別のカードをお試しください。';
    }

    public function threeDsCallback(Request $request, CouponCheckoutService $checkout)
    {
        $code = $request->cid;
        $paymentId = $request->payment_intent;
        abort_unless(is_string($code) && $code !== '' && is_string($paymentId) && $paymentId !== '', 404);
        $userId = Auth::guard('web')->id();
        $log = StripeLogs::where('payment_intent_id', $paymentId)->where('user_id', $userId)
            ->where('coupon_code', $code)->whereNotNull('checkout_coupon_id')->first();
        $complete = route('checkout.complete', ['cid' => $code, 'payment_id' => $paymentId]);
        if (!$log) {
            // 購入確定済みの戻り操作では再度カードを確定しない。
            $paid = PurchaseCoupos::where('payment_id', $paymentId)->where('purchase_user_id', $userId)
                ->where('coupon_code', $code)->exists();
            return $paid ? redirect($complete) : redirect()->route('purchaseHistory')->withErrors(self::PAYMENT_UNKNOWN);
        }

        // 認証中に決済設定が外れた場合も、未確定の支払いを新たに確定しない。
        if (!CouponCheckoutService::cardKey()) {
            return redirect()->route('purchaseHistory')->withErrors(self::PAYMENT_UNKNOWN);
        }
        try {
            $intent = $checkout->resume($log, $request->boolean('aborted'));
            if ($intent->status === PaymentIntent::STATUS_SUCCEEDED) {
                return redirect($complete);
            }
            $cancelled = $intent->status === PaymentIntent::STATUS_CANCELED;
        } catch (\Stripe\Exception\CardException $e) {
            $cancelled = true;
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::warning('本人認証後の決済結果を確認できませんでした', ['request_id' => $e->getRequestId()]);
            $cancelled = false;
        }

        if ($cancelled) {
            // 認証中に販売が終了した枠は、既に開けない購入画面へ戻さない。
            return $this->checkoutCoupon($code)
                ? redirect()->route('checkout', ['cid' => $code, '3ds_error' => 1])
                : redirect()->route('purchaseHistory')->withErrors('販売が終了したため決済を取り消しました。');
        }
        return redirect()->route('purchaseHistory')->withErrors(self::PAYMENT_UNKNOWN);
    }

    /** 購入は決済成功時に登録済み。完了画面の再読み込みでは決済も登録も行わない。 */
    public function checkoutComplete(Request $request)
    {
        $code = $request->cid;
        $paymentId = $request->payment_id;
        abort_unless(is_string($code) && $code !== '' && is_string($paymentId) && $paymentId !== '', 404);

        $order = $this->purchaseQuery(Auth::guard('web')->id())
            ->addSelect('stores.url', 'stores.line_2', 'stores.station_2', 'stores.transportation_2', 'stores.time_2')
            ->where('purchase_coupons.payment_id', $paymentId)
            ->where('purchase_coupons.coupon_code', $code)->firstOrFail();
        if ($order->cancel_flg) {
            return redirect()->route('purchaseHistory');
        }
        return view('site.checkout_complete', compact('order'));
    }

    public function couponlist(Request $request)
    {
        $filters = $this->couponFilters($request);
        $area = ($filters['search'] ?? '') === 'area';
        if ($area && !Auth::guard('web')->check()) {
            return redirect()->guest(route('login'));
        }

        $special_futures = $this->selectedFeature($filters);
        $categories = config('commons.genre');
        $areaPrefecture = null;
        $query = Coupons::forListing(now())->addSelect('stores.genre');

        // 検索範囲を先に確定し、画面で選べる条件と検索対象を一致させる。
        if ($area) {
            $postal = Auth::guard('web')->user()->postal_code;
            $address = $postal ? Zipcodes::where('zipcode', $postal)->first(['prefecture', 'city']) : null;
            $query->inMunicipality($address->prefecture ?? null, $address->city ?? null);
            $areaPrefecture = array_search($address->prefecture ?? null, config('commons.prefectures'), true);
        } elseif ($special_futures) {
            // 99は全カテゴリ。旧データの複数指定と、美容院の番号 0 も扱う。
            $genres = array_diff((array) json_decode($special_futures->genre ?? '[]', true), ['', 99]);
            if ($genres) {
                $categories = array_intersect_key($categories, array_flip($genres));
                $query->whereIn('stores.genre', array_keys($categories));
                if (count($categories) < 2 || !isset($categories[$filters['gid'] ?? ''])) {
                    unset($filters['gid']);
                }
            }
        }

        $list_coupons = $this->applyCouponFilters($query, $filters, $special_futures)->paginate(10)->appends($filters);
        // 販売終了で件数が減っても、開いていたページから最後の有効なページに戻す。
        if ($list_coupons->currentPage() > $list_coupons->lastPage()) {
            return redirect()->to($list_coupons->url($list_coupons->lastPage()));
        }

        return view('site.couponlist', compact('list_coupons', 'special_futures', 'filters', 'categories', 'area', 'areaPrefecture'));
    }

    /** 一覧と詳細のリンクに引き継ぐ検索条件。ジャンル番号の 0 も有効な値。 */
    private function couponFilters(Request $request, bool $keepPage = false)
    {
        $filters = [];
        foreach ($request->only('search', 'id', 'gid', 'prefecture', 'station_line', 'station', 'keyword', 'sort') as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            abort_unless(is_scalar($value) && mb_strlen((string) $value) <= 100, 422);
            $filters[$key] = (string) $value;
        }
        // カテゴリは追加条件。特集とマイエリアだけが検索範囲を切り替える。
        $search = $filters['search'] ?? '';
        if ($search === 'category' && isset($filters['gid'])) {
            unset($filters['search']);
        }
        if ($search !== 'special_futures') {
            unset($filters['id']);
        }
        if ($search === 'area') {
            unset($filters['prefecture']);
        }
        if (isset($filters['gid'])) {
            abort_unless(array_key_exists($filters['gid'], config('commons.genre')), 404);
        }
        if (isset($filters['prefecture'])) {
            abort_unless(array_key_exists($filters['prefecture'], config('commons.prefectures')), 404);
        }
        // 絞り込み変更時は先頭から、詳細と購入確認の間では同じページを維持する。
        if ($keepPage && ($page = Paginator::resolveCurrentPage()) > 1) {
            $filters['page'] = $page;
        }
        return $filters;
    }

    private function selectedFeature(array $filters)
    {
        return ($filters['search'] ?? '') === 'special_futures'
            ? SpecialFutures::publishedAt(now())->findOrFail($filters['id'] ?? 0, [
                'name', 'outline', 'detail', 'image',
                'day_of_the_weeks', 'genre', 'discount_rate', 'coupon_date_start', 'coupon_date_end',
            ])
            : null;
    }

    /** 販売中のクーポンを一覧の検索条件と並び順で絞り込む。 */
    private function applyCouponFilters($query, array $filters, $feature)
    {
        if (!in_array($filters['search'] ?? '', ['', 'area', 'special_futures'], true)) {
            $query->whereRaw('1 = 0');
        }

        if (isset($filters['gid'])) {
            $query->where('stores.genre', $filters['gid']);
        }

        if (isset($filters['prefecture'])) {
            $query->where('stores.address1', $filters['prefecture']);
        }

        // 第1・第2最寄り駅を別々に照合し、別の路線と駅が組み合わさらないようにする。
        if (isset($filters['station_line']) || isset($filters['station'])) {
            $query->addSelect('stores.line', 'stores.line_2', 'stores.station_2', 'stores.transportation_2', 'stores.time_2');
            $first = $second = [];
            if (isset($filters['station_line'])) {
                $first['stores.line'] = $second['stores.line_2'] = $filters['station_line'];
            }
            if (isset($filters['station'])) {
                $first['stores.station'] = $second['stores.station_2'] = $filters['station'];
            }
            $query->where(function ($q) use ($first, $second) {
                $q->where($first)->orWhere(function ($q) use ($second) {
                    $q->where($second);
                });
            });
        }
        if (isset($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('coupons.coupon_name', 'LIKE', $keyword)->orWhere('stores.store_name', 'LIKE', $keyword);
            });
        }

        if ($feature) {
            $weekdays = json_decode($feature->day_of_the_weeks ?? '[]', true);
            if ($weekdays) {
                $query->whereIn('coupons.day_of_the_week', $weekdays);
            }
            if ($feature->discount_rate > 0) {
                $query->where('coupons.discount_rate', '>=', $feature->discount_rate);
            }
            if ($feature->coupon_date_start) {
                $query->where('coupons.cource_start', '>=', $feature->coupon_date_start);
            }
            if ($feature->coupon_date_end) {
                $query->where('coupons.cource_start', '<=', $feature->coupon_date_end);
            }
        }

        return $query->inDisplayOrder(($filters['sort'] ?? '') === 'soon');
    }

    public function coupondetail(Request $request)
    {
        $date = now();
        $coupon_code = $request->query('cid');
        abort_unless(is_string($coupon_code) && $coupon_code !== '', 404);

        $coupon = Coupons::select(Coupons::SUMMARY_COLUMNS)->addSelect(
            'coupons.id', 'coupons.expire_end_date', 'coupons.detail',
            'coupons.img_url', 'coupons.img_url_2', 'coupons.img_url_3', 'coupons.img_url_4', 'coupons.img_url_5',
            'stores.image as store_image',
            'stores.genre',
            'stores.postal_code',
            'stores.address1',
            'stores.address2',
            'stores.address3',
            'stores.phone_number',
            'stores.url',
            'stores.line',
            'stores.station',
            'stores.transportation',
            'stores.time',
            'stores.line_2',
            'stores.station_2',
            'stores.transportation_2',
            'stores.time_2',
            'stores.google_map_embed_url',
            'zipcodes.prefecture',
            'zipcodes.city'
        )
            ->withStoreByCode($coupon_code)
            ->leftJoin('zipcodes', 'stores.postal_code', '=', 'zipcodes.zipcode')
            ->purchasableAt($date)
            ->firstOrFail();

        // 同じエリアから、表示中のクーポンを除いた販売中の枠を最大4件まで表示する。
        $same_area_coupons = Coupons::forListing($date)->addSelect('stores.genre')
            ->inMunicipality($coupon->prefecture, $coupon->city)
            ->where('coupons.id', '!=', $coupon->id)
            ->inRandomOrder()
            ->limit(4)->get();

        $filters = $this->couponFilters($request, true);
        return view('site.coupondetail', compact('coupon', 'same_area_coupons', 'filters'));
    }

    /** 購入履歴と各完了画面で、再販・削除後も元の注文と店舗を参照する。 */
    private function purchaseQuery(int $userId)
    {
        return Coupons::from('purchase_coupons')->select(
                'coupons.img_url', 'coupons.coupon_name', 'coupons.cource_start', 'coupons.cource_time',
                'coupons.price', 'coupons.store_pay_price', 'coupons.discount_rate',
                'stores.store_name',
                'stores.phone_number',
                'stores.genre',
                'stores.line',
                'stores.google_map_embed_url',
                'stores.station',
                'stores.transportation',
                'stores.time',
                'stores.address1',
                'stores.address2',
                'stores.address3',
                'purchase_coupons.id as purchase_id',
                'purchase_coupons.purchase_code',
                'purchase_coupons.purchase_date',
                'purchase_coupons.cancel_flg',
                'purchase_coupons.cancel_date',
                'purchase_coupons.payment_id',
                'purchase_coupons.payment_amount',
            )
            ->selectSub(fn ($log) => Coupons::selectPaidTotal($log), 'paid_total')
            ->leftJoin('coupons', 'coupons.id', '=', 'purchase_coupons.coupon_id')
            ->leftJoin('stores', 'stores.id', '=', 'purchase_coupons.store_id')
            ->where('purchase_coupons.purchase_user_id', $userId)
            ->where(function ($query) {
                $query->where('coupons.status', 1)->orWhere('purchase_coupons.cancel_flg', 1);
            });
    }

    public function purchaseHistory()
    {
        $now = now();
        $userId = Auth::guard('web')->id();
        $history = $this->purchaseQuery($userId);

        // 返金通知の反映をまたいで同じ購入が両タブに出ないよう、同一時点で読み取る。
        [$periods, $refunds] = DB::transaction(function () use ($history, $now, $userId) {
            // タブごとに表示中の4件だけを取得し、古い注文も最後まで確認できるようにする。
            $upcoming = (clone $history)->where('purchase_coupons.cancel_flg', 0)
                ->where('coupons.cource_start', '>', $now)
                ->orderBy('coupons.cource_start')->orderBy('purchase_coupons.id')->paginate(4, ['*'], 'upcoming');
            $past = $history->where(function ($query) use ($now) {
                $query->where('purchase_coupons.cancel_flg', 1)
                    ->orWhere('coupons.cource_start', '<=', $now)->orWhereNull('coupons.cource_start');
            })
                ->orderByRaw('COALESCE(purchase_coupons.cancel_date, purchase_coupons.purchase_date) DESC')
                ->orderByDesc('purchase_coupons.id')->paginate(4, ['*'], 'past');

            $orders = $upcoming->getCollection()->concat($past->getCollection());
            return [compact('upcoming', 'past'), $this->historyRefunds($orders, $userId)];
        });

        $states = [];
        foreach ($periods as $key => $items) {
            // キャンセルなどで最終ページが空になった場合は残っているページへ戻す。
            $other = $key === 'past' ? 'upcoming' : 'past';
            $items->appends(['tab' => $key, $other => $periods[$other]->currentPage()]);
            if ($items->currentPage() > $items->lastPage()) {
                return redirect()->to($items->url($items->lastPage()));
            }
            foreach ($items as $order) {
                $id = $order->purchase_id;
                $states[$id] = ReservationRefundService::historyStatus($order, $refunds[$id] ?? null, $now);
            }
        }
        return view('site.purchase_history', compact('periods', 'now', 'states'));
    }

    /** 表示する購入分の返金ログをまとめて取得し、決済IDと購入IDが一致する最新の依頼を使う。 */
    private function historyRefunds($purchases, $userId): array
    {
        $refunds = [];
        $orders = $purchases->keyBy('purchase_id');
        $paymentIds = $orders->pluck('payment_id')->filter();
        if ($paymentIds->isEmpty()) {
            return $refunds;
        }
        $logs = StripeLogs::where('user_id', $userId)
            ->whereIn('payment_intent_id', $paymentIds)
            ->where('status', 'like', 'refund:%')
            ->latest('id')
            ->get(['payment_intent_id', 'stripe_response', 'status', 'amount', 'currency']);
        foreach ($logs as $log) {
            $context = json_decode($log->stripe_response, true);
            $id = $context['purchase_id'] ?? null;
            $purchase = $orders->get($id);
            if (!$purchase || isset($refunds[$id]) || $purchase->payment_id !== $log->payment_intent_id) {
                continue;
            }
            $status = substr($log->status, strlen('refund:'));
            if ($log->currency !== 'jpy' || (int) $log->amount !== (int) $purchase->payment_amount || $log->amount <= 0) {
                $status = 'unknown';
            }
            // 再販売時に店舗が変更した日時やメニューを、元の予約として表示しない。
            if ($purchase->cancel_flg && isset($context['slot'])) {
                $purchase->coupon_name = $context['slot']['coupon_name'];
                $purchase->cource_start = $context['slot']['cource_start'];
                $purchase->cource_time = $context['slot']['cource_time'];
            }
            $refunds[$id] = $status;
        }
        return $refunds;
    }

    public function purchaseCancel(Request $request, ReservationRefundService $refunds)
    {
        $data = $request->validate([
            'purchase_id' => ['required', 'integer', 'min:1'],
            'purchase_code' => ['required', 'string'],
            'cancel_reason' => ['required', 'integer', 'in:'.implode(',', array_keys(config('commons.cancel_reasons')))],
        ]);

        // 表示用の注文番号が重なっても、本人が選んだ購入の主キーで一件に絞る。
        $purchase = PurchaseCoupos::select('purchase_coupons.id', 'purchase_coupons.coupon_id',
                'purchase_coupons.payment_id', 'purchase_coupons.payment_amount', 'purchase_coupons.purchase_user_id',
                'coupons.coupon_code', 'coupons.coupon_name', 'coupons.cource_start', 'coupons.cource_time')
            ->join('coupons', 'coupons.id', '=', 'purchase_coupons.coupon_id')
            ->whereKey($data['purchase_id'])
            ->where('purchase_coupons.purchase_user_id', Auth::guard('web')->id())
            ->where('purchase_coupons.purchase_code', $data['purchase_code'])
            ->where('purchase_coupons.cancel_flg', 0)
            ->where('coupons.status', 1)
            ->firstOrFail();

        $deadline = ReservationRefundService::cancellationDeadline($purchase->cource_start);
        if (!$deadline || $deadline <= now()) {
            return redirect()->route('purchaseHistory')->withErrors('キャンセルの受付時間を過ぎています。');
        }

        $status = $refunds->request($purchase, (int) $data['cancel_reason']);
        if ($status !== Refund::STATUS_SUCCEEDED) {
            return redirect()->route('purchaseHistory')->withErrors([
                'refund_'.$status => ReservationRefundService::message($status),
            ]);
        }

        return redirect()->route('purchase.cancel_complete')->with('cancelled_purchase_id', $purchase->id);
    }

    /** 署名を確認したStripeの決済・返金通知だけを処理する。 */
    public function stripeWebhook(Request $request, ReservationRefundService $refunds, CouponCheckoutService $checkout)
    {
        $mode = CouponCheckoutService::webhookMode();
        if (!$mode) {
            return response('', 503);
        }

        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'),
                config('services.stripe.webhook_secret'));
        } catch (\Stripe\Exception\SignatureVerificationException | \UnexpectedValueException $e) {
            return response('', 400);
        }

        // テスト用と本番用の通知を混在させず、関係のない通知には再送を求めない。
        if (($event->livemode ?? null) !== ($mode === 'live')) {
            return response()->noContent();
        }

        $object = $event->data->object ?? null;
        if ($event->type === 'payment_intent.succeeded' && $object instanceof PaymentIntent) {
            $checkout->complete($object);
        } elseif (in_array($event->type, ['refund.created', 'refund.updated', 'refund.failed'], true)
            && $object instanceof Refund) {
            $refunds->record($object, null, $event->created ?? 0);
        }

        return response()->noContent();
    }

    public function purchaseCancelComplete(Request $request)
    {
        // 完了画面の直接表示や、別会員のキャンセル情報の表示を防ぐ。
        $id = $request->session()->get('cancelled_purchase_id');
        $userId = Auth::guard('web')->id();
        $order = $id ? $this->purchaseQuery($userId)->where('purchase_coupons.id', $id)
            ->where('purchase_coupons.cancel_flg', 1)->first() : null;
        // 返金確定時点のコースと日時を履歴と同じ方法で復元する。
        if (!$order || ($this->historyRefunds(collect([$order]), $userId)[$id] ?? null) !== Refund::STATUS_SUCCEEDED) {
            return redirect()->route('purchaseHistory');
        }
        return view('site.checkout_complete', compact('order'));
    }

    public function terms()
    {
        return view('site.terms');
    }

    public function privacypolicy()
    {
        return view('site.privacypolicy');
    }
}
