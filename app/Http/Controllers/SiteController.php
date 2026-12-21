<?php

namespace App\Http\Controllers;

use App\Models\Coupons;
use App\Models\PurchaseCoupos;
use App\Models\SpecialFutures;
use App\Models\StripeLogs;
use App\Models\Zipcodes;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\Stripe;

class SiteController extends Controller
{
    public function list()
    {
        return view('site.list');
    }

    public function cart()
    {
        return view('site.cart');
    }

    public function checkout(Request $request)
    {
        $coupon_code = $request->query('cid');
        abort_unless(is_string($coupon_code) && $coupon_code !== '', 404);
        // 決済処理と同じ販売状態・割引率を参照して、請求される金額を表示する。
        $coupon = Coupons::select(Coupons::SUMMARY_COLUMNS)
            ->withStoreByCode($coupon_code)
            ->onSaleAt(now())
            ->firstOrFail();

        $filters = $this->couponFilters($request, true);
        return view('site.checkout', compact('coupon', 'filters'));
    }

    public function charge(Request $request)
    {
        $user = Auth::guard('web')->user();
        $coupon_code = $request->cid;

        if (!is_string($coupon_code) || $coupon_code === '') {
            return response()->json(['success' => false, 'message' => 'クーポンが見つかりません'], 422);
        }

        $coupon = Coupons::select('coupons.discount_rate', 'coupons.service_price', 'coupons.original_service_price')
            ->withStoreByCode($coupon_code)
            ->onSaleAt(now())
            ->first();

        if (!$coupon) {
            return response()->json(['success' => false, 'message' => 'このクーポンは購入することができません'], 422);
        }

        $amount = $coupon->reservation_fee;

        Stripe::setApiKey(config('services.stripe.secret'));

        //決済ログ初期値
        $log_data = [
            'coupon_code'       => $coupon_code,
            'user_id'           => $user->id,
            'payment_method_id' => $request->payment_method_id,
            'amount'            => $amount,
            'currency'          => 'jpy',
            'status'            => 'failed', //一旦failed
            'error_code'        => null,
            'error_message'     => null,
            'decline_code'      => null,
            'stripe_response'   => null,
        ];

        try {
            if ($request->payment_intent_id) {
                // 3DS認証済み
                $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);
            } else {
                //新規PaymentIntentを作成
                $paymentIntent = PaymentIntent::create([
                    'amount'              => $amount,
                    'currency'            => 'jpy',
                    'payment_method'      => $request->payment_method_id,
                    'confirmation_method' => 'manual',
                    'confirm'             => true,
                    'return_url'          => route('checkout.3ds_callback', ['cid' => $coupon_code]),
                ]);
            }

            //レスポンスログ
            $log_data['payment_intent_id'] = $paymentIntent->id;
            $log_data['status']            = $paymentIntent->status;

            $intentArray = $paymentIntent->toArray();
            $log_data['stripe_response']   = json_encode([
                'card_brand' => $intentArray['charges']['data'][0]['payment_method_details']['card']['brand'] ?? null,
                'card_last4' => $intentArray['charges']['data'][0]['payment_method_details']['card']['last4'] ?? null,
            ]);

            //3Dセキュア認証
            if ($paymentIntent->status === 'requires_action') {
                StripeLogs::create($log_data);
                return response()->json([
                    'success'        => false,
                    'requires_action' => true,
                    'payment_intent_id'         => $paymentIntent->id,
                    'client_secret'  => $paymentIntent->client_secret,
                ]);
            }

            //成功
            if ($paymentIntent->status === 'succeeded') {
                StripeLogs::create($log_data);
                return response()->json([
                    'success'    => true,
                    'payment_id' => $paymentIntent->id,
                    'redirect'   => route('checkout.complete', [
                        'cid' => $coupon_code,
                        'payment_id' => $paymentIntent->id,
                    ]),
                ]);
            }

            $log_data['error_message'] = 'exeption error: ' . $paymentIntent->status;
            StripeLogs::create($log_data);
            return response()->json(['success' => false, 'message' => '決済処理に失敗しました'], 500);

        } catch (\Stripe\Exception\CardException $e) {
            //カードエラー
            $log_data['error_code']    = $e->getStripeCode();
            $log_data['error_message'] = $e->getMessage();
            $log_data['decline_code']  = $e->getDeclineCode();

            $log_data['stripe_response'] = null;
            StripeLogs::create($log_data);

            return response()->json([
                'success' => false,
                'message' => $this->getCardErrorMessage($e->getDeclineCode()), //エラーメッセージ変換
            ], 422);

        } catch (\Exception $e) {
            // その他エラー
            $log_data['error_message'] = $e->getMessage();
            StripeLogs::create($log_data);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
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

    public function threeDsCallback(Request $request)
    {
        $coupon_code       = $request->cid;
        $payment_intent_id = $request->payment_intent;

        Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $paymentIntent = PaymentIntent::retrieve($payment_intent_id);

            //requires_confirmationの場合は確定させる
            if ($paymentIntent->status === 'requires_confirmation') {
                $paymentIntent->confirm([
                    'return_url' => route('checkout.3ds_callback', ['cid' => $coupon_code]),
                ]);
                $paymentIntent = PaymentIntent::retrieve($payment_intent_id);
            }

            if ($paymentIntent->status === 'succeeded') {
                return redirect()->route('checkout.complete', [
                    'cid'        => $coupon_code,
                    'payment_id' => $payment_intent_id,
                ]);
            } else {
                return redirect()->route('checkout', [
                    'cid'       => $coupon_code,
                    '3ds_error' => 1,
                ]);
            }

        } catch (\Exception $e) {
            Log::error($coupon_code. ': 3ds_callback error');
            Log::error($e->getMessage());

            return redirect()->route('checkout', [
                'cid'       => $coupon_code,
                '3ds_error' => 1,
            ]);
        }
    }

    public function checkoutComplete(Request $request)
    {
        $date = now();
        //ユーザー情報
        $user = Auth::guard('web')->user();

        //payment_idチェック
        if (!$request->payment_id) {
            Log::error($user->id.' : credit complete not paymentid error');
            abort(500);
        }
        Stripe::setApiKey(config('services.stripe.secret'));
        try {
            $paymentIntent = PaymentIntent::retrieve($request->payment_id);
            if ($paymentIntent->status !== 'succeeded') {
                Log::error($user->id.' : credit complete not success error');
                abort(500);
            }
        } catch (\Exception $e) {
            Log::error('credit complete stripe error:'.$user->id);
            Log::error($e->getMessage());
            abort(500);
        }

        //クーポン情報
        $coupon_code = !empty($request->input('cid')) ? $request->input('cid') : "";

        if (!$coupon_code) {
            Log::error($user->id. ':credit complete not coupon code error');
            abort(500);
        } else {
            $coupon = Coupons::select(
                    'coupons.id', 'coupons.coupon_code', 'coupons.company_id', 'coupons.store_id', 'coupons.status',
                    'coupons.coupon_name', 'coupons.cource_start',
                    'coupons.discount_rate', 'coupons.service_price', 'coupons.original_service_price',
                    'stores.store_name', 'stores.phone_number', 'stores.url',
                    'stores.line', 'stores.station', 'stores.transportation', 'stores.time',
                    'stores.line_2', 'stores.station_2', 'stores.transportation_2', 'stores.time_2', 'stores.google_map_embed_url')
                ->withStoreByCode($coupon_code)
                ->inSalesPeriod($date)
                ->first();

            if (!$coupon) {
                Log::error($user->id. ':credit complete not coupon data error');
                abort(500);
            }

            // 決済中に売り切れた場合は掲載終了と区別して記録する。
            if ($coupon->status != 0) {
                Log::error($user->id. ':credit complete coupon status error');
                abort(500);
            }

            //購入
            DB::beginTransaction();
            try {
                //購入コード生成
                $purchase_code = 'PU'.rand(1000000, 9999999);

                $purchase_coupon_array = array();
                $purchase_coupon_array['purchase_code'] = $purchase_code;
                $purchase_coupon_array['coupon_id'] = $coupon->id;
                $purchase_coupon_array['coupon_code'] = $coupon->coupon_code;
                $purchase_coupon_array['company_id'] = $coupon->company_id;
                $purchase_coupon_array['store_id'] = $coupon->store_id;
                $purchase_coupon_array['purchase_user_id'] = $user->id;
                $purchase_coupon_array['purchase_date'] = now();
                $purchase_coupon_array['status'] = 0;
                $purchase_coupon_array['payment_id'] = $request->payment_id ?? '';
                $purchase_coupon_array['payment_amount'] = $coupon->reservation_fee;
                $purchase_coupon_array['cancel_flg'] = 0;
                $purchase_coupon_array['created_by'] = $user->id;
                $purchase_coupon_array['updated_by'] = $user->id;

                PurchaseCoupos::create($purchase_coupon_array);

                Coupons::where('id', $coupon->id)->update([
                    'status' => 1 //購入済み
                ]);

                DB::commit();
            } catch (\Exception $e) {
                Log::error($user->id. ':credit complete registation error');
                DB::rollback();
                abort(500);
            }
        }
        return view('site.checkout_complete', compact('coupon'));
    }

    public function couponlist(Request $request)
    {
        $filters = $this->couponFilters($request);
        if (($filters['search'] ?? '') === 'area' && !Auth::guard('web')->check()) {
            return redirect()->guest(route('login'));
        }

        $special_futures = $this->selectedFeature($filters);
        $list_coupons = $this->availableCouponList($filters, $special_futures)->paginate(10)->appends($filters);
        // 販売終了で件数が減っても、開いていたページから最後の有効なページに戻す。
        if ($list_coupons->currentPage() > $list_coupons->lastPage()) {
            return redirect()->to($list_coupons->url($list_coupons->lastPage()));
        }

        return view('site.couponlist', compact('list_coupons', 'special_futures', 'filters'));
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
    private function availableCouponList(array $filters, $feature)
    {
        $now = now();
        $query = Coupons::forListing($now)->addSelect('stores.genre');

        $search = $filters['search'] ?? '';
        if ($search === 'area') {
            $postal = Auth::guard('web')->user()->postal_code;
            $area = $postal ? Zipcodes::where('zipcode', $postal)->first(['prefecture', 'city']) : null;
            $query->inMunicipality($area->prefecture ?? null, $area->city ?? null);
        } elseif (!in_array($search, ['', 'category', 'special_futures'], true) || ($search === 'category' && !isset($filters['gid']))) {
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
            $genres = json_decode($feature->genre ?? '[]', true);
            $genres = is_array($genres) ? $genres : [$feature->genre];
            $genres = array_filter($genres, function ($genre) { return $genre !== null && $genre !== '' && $genre != 99; });
            if ($genres) {
                $query->whereIn('stores.genre', $genres);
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

        return $query->inDisplayOrder($now, ($filters['sort'] ?? '') === 'soon');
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
            ->onSaleAt($date)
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

    public function purchaseHistory()
    {
        $user = Auth::guard('web')->user(); //ユーザー情報

        $purchase_coupons = Coupons::select(
                'coupons.img_url', 'coupons.cource_start',
                'coupons.discount_rate', 'coupons.price', 'coupons.store_pay_price',
                'stores.store_name',
                'stores.phone_number',
                'stores.genre',
                'stores.station',
                'stores.transportation',
                'stores.time',
                'stores.address1',
                'stores.address2',
                'stores.address3',
                'purchase_coupons.purchase_code',
                'purchase_coupons.purchase_date',
                'purchase_coupons.payment_amount',
            )
            ->join('stores', 'coupons.store_id', '=', 'stores.id')
            ->join('purchase_coupons', 'coupons.id', '=', 'purchase_coupons.coupon_id')
            ->where('coupons.status', 1)
            ->where('purchase_coupons.cancel_flg', 0)
            ->where('purchase_coupons.purchase_user_id', '=', $user->id)
            ->orderBy('purchase_coupons.purchase_date', 'DESC')
            ->limit(20)
            ->get();

        return view('site.purchase_history', compact('purchase_coupons'));
    }

    public function purchaseCancel(Request $request)
    {
        if (!isset($request['purchase_code']) || !isset($request['cancel_reason'])) {
            abort(404);
        }

        $date = date('Y-m-d H:i:s');
        $user = Auth::guard('web')->user(); //ユーザー情報

        //payment_intent_id取得
        $purchase = PurchaseCoupos::where('purchase_code', $request['purchase_code'])->first();

        try {
            Stripe::setApiKey(config('services.stripe.secret'));

            //全額返金
            Refund::create([
                'payment_intent' => $purchase->payment_id,
            ]);

            //キャンセル済みに更新
            $purchase->update([
                'status'        => 2,
                'cancel_flg' => 1,
                'cancell_reason'  => $request['cancel_reason'],
                'cancelled_date'  => $date,
            ]);

            Coupons::where('id', $purchase->coupon_id)->update([
                'status' => 0 //キャンセルされた場合はステータス元に戻す
            ]);

        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error($user->id. ':credit cancel error'.$e->getMessage());
            DB::rollback();
            abort(500);
        }

        return redirect()->route('purchase.cancel_complete');
    }

    public function purchaseCancelComplete()
    {
        return view('site.cancel_complete');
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
