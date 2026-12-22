<?php

namespace App\Models;

use App\Services\CouponCheckoutService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Stripe\PaymentIntent;

class Coupons extends Authenticatable
{

    protected $table = 'coupons';

    protected $guarded = ['id'];

    public const IMAGE_FIELDS = ['img_url', 'img_url_2', 'img_url_3', 'img_url_4', 'img_url_5'];
    public const RESERVATION_PERCENT = 15;
    public const MIN_RESERVATION_FEE = 50;

    /** 予約料を四捨五入するので、下限が50円なら49.5円以上になる最小の店舗支払金額を求める。 */
    public static function minimumStorePrice(): int
    {
        return (int) ceil((self::MIN_RESERVATION_FEE - 0.5) * 100 / self::RESERVATION_PERCENT);
    }

    /** 先頭の画像だけ番号が付かない既存の入力名を、表示・検証・保存で共有する。 */
    public static function imageInputs(): array
    {
        $inputs = [];
        foreach (self::IMAGE_FIELDS as $index => $field) {
            $inputs[$index === 0 ? 'images' : 'images_'.($index + 1)] = $field;
        }
        return $inputs;
    }

    /** 登録と編集の料金を同じ条件で算出する。割引率は表示と特集の絞り込みにだけ使う。 */
    public static function pricing(int $price, int $storePayPrice): array
    {
        return [
            'price' => $price,
            'store_pay_price' => $storePayPrice,
            'original_service_price' => self::reservationFeeFor($price),
            'service_price' => self::reservationFeeFor($storePayPrice),
            // 有料のクーポンで四捨五入の結果が「100%OFF」になるのを防ぐ。
            'discount_rate' => min(99, (int) round(($price - $storePayPrice) * 100 / $price)),
        ];
    }

    private static function reservationFeeFor(int $price): int
    {
        return intdiv($price * self::RESERVATION_PERCENT + 50, 100);
    }

    /** 購入履歴と店舗・運営画面で同じ決済の総額を参照する。返金や別会員のログは対象外。 */
    public static function selectPaidTotal($query)
    {
        return $query->from('stripe_logs')->select('stripe_response->total')
            ->whereColumn('payment_intent_id', 'purchase_coupons.payment_id')
            ->whereColumn('user_id', 'purchase_coupons.purchase_user_id')
            ->whereColumn('amount', 'purchase_coupons.payment_amount')
            ->where('currency', 'jpy')->where('status', PaymentIntent::STATUS_SUCCEEDED)
            ->whereNotNull('stripe_response->total')->latest('id')->limit(1);
    }

    /** 店舗・運営の一覧では、購入済みやキャンセル済みを掲載期間の検索結果に混ぜない。 */
    public function scopeForManagement($query, $status = null)
    {
        $query->select('coupons.*', 'stores.store_name')
            ->join('stores', 'coupons.store_id', '=', 'stores.id');

        // 旧決済は割引率が0%に丸められると定価で販売していた。差額がある販売済みの枠だけ当時の予約料を照合する。
        $query->addSelect(['payment_amount' => PurchaseCoupos::select('payment_amount')
            ->whereColumn('coupon_id', 'coupons.id')->where('cancel_flg', 0)
            ->where('coupons.status', 1)->where('coupons.discount_rate', 0)
            ->whereColumn('coupons.store_pay_price', '<', 'coupons.price')
            ->whereNotExists(fn ($log) => self::selectPaidTotal($log))
            ->latest('id')->limit(1)]);

        if ($status === 'active') {
            return $query->onSaleAt(now());
        }
        if ($status === 'prepare' || $status === 'expired') {
            $query->where('coupons.delete_flg', 0)->where('coupons.status', 0);
            return $status === 'prepare'
                ? $query->where('coupons.expire_start_date', '>', now())
                : $query->where('coupons.expire_end_date', '<', now());
        }
        if ($status === 'selled' || $status === 'cancelled') {
            $query->where('coupons.delete_flg', 0)->where('coupons.status', $status === 'selled' ? 1 : 2);
        }
        return $query;
    }

    /** 退会後も予約履歴を残し、再販時は現在の購入者を先頭に表示する。 */
    public function purchaseRecords()
    {
        return $this->hasMany(PurchaseCoupos::class, 'coupon_id')
            ->select('purchase_coupons.coupon_id', 'purchase_coupons.purchase_user_id',
                'purchase_coupons.purchase_date', 'purchase_coupons.cancel_flg', 'purchase_coupons.cancel_date',
                'users.name', 'users.email', 'users.phone_number')
            ->leftJoin('users', 'purchase_coupons.purchase_user_id', '=', 'users.id')
            ->orderBy('purchase_coupons.cancel_flg')->orderByDesc('purchase_coupons.id');
    }

    /** 期限切れの仮確保も、決済結果を照会するまでは変更させない。画面表示では外部に接続しない。 */
    public function changeOptions(): array
    {
        $sold = $this->status == 1 || PurchaseCoupos::where('coupon_id', $this->id)->where('cancel_flg', 0)->exists();
        $hold = $sold ? null : StripeLogs::where('checkout_coupon_id', $this->id)->first(['created_at']);
        return [
            'canChange' => !$sold && !$hold,
            'canRecheck' => $hold && CouponCheckoutService::holdExpired($hold),
        ];
    }

    /** 画面を開いた後の購入も検出する。必ず更新・削除のトランザクション内で呼ぶ。 */
    public function lockForChange(): ?self
    {
        $coupon = self::whereKey($this->id)->where('company_id', $this->company_id)
            ->lockForUpdate()->firstOrFail();

        return $coupon->changeOptions()['canChange'] ? $coupon : null;
    }

    public function deleteIfAvailable(): bool
    {
        // 決済状況の照会中は行ロックを保持しない。
        app(CouponCheckoutService::class)->releaseExpired($this->id);
        $images = DB::transaction(function () {
            $coupon = $this->lockForChange();
            if (!$coupon || !$coupon->delete()) {
                return null;
            }
            return $coupon->only(self::IMAGE_FIELDS);
        });
        if ($images === null) {
            return false;
        }
        self::deleteUnusedImages($images);
        return true;
    }

    /** 再利用で別のクーポンと画像を共有するため、更新・削除の確定後に参照のない画像だけを消す。 */
    public static function deleteUnusedImages(array $paths): void
    {
        $paths = array_unique(array_filter($paths));
        if (!$paths) {
            return;
        }
        $references = self::where(function ($query) use ($paths) {
            foreach (self::IMAGE_FIELDS as $field) {
                $query->orWhereIn($field, $paths);
            }
        })->get(self::IMAGE_FIELDS);
        foreach ($references as $coupon) {
            $paths = array_diff($paths, $coupon->only(self::IMAGE_FIELDS));
        }
        foreach ($paths as $path) {
            foreach (['pub_images', 's3'] as $disk) {
                try {
                    $storage = Storage::disk($disk);
                    if ($storage->exists($path)) {
                        $storage->delete($path);
                    }
                } catch (\Exception $e) {
                    Log::warning('不要なクーポン画像を削除できませんでした。', ['disk' => $disk, 'path' => $path]);
                }
            }
        }
    }

    /** 一覧・詳細・購入確認で使う店舗名、利用枠と料金計算の項目。 */
    public const SUMMARY_COLUMNS = [
        'coupons.coupon_code', 'coupons.coupon_name', 'coupons.cource_start', 'coupons.cource_time',
        'coupons.price', 'coupons.original_service_price', 'coupons.discount_rate',
        'coupons.store_pay_price', 'coupons.service_price', 'stores.store_name',
    ];

    /** 通常価格の利用総額（来店時の支払額と購入時の予約料）。 */
    public function getRegularTotalAttribute()
    {
        return $this->price + $this->original_service_price;
    }

    /** 購入済みの場合は決済額を優先し、店舗支払金額が未設定の旧データでは定価の予約料を使う。 */
    public function getReservationFeeAttribute()
    {
        if ($this->payment_amount !== null) {
            return (int) $this->payment_amount;
        }
        return (int) ($this->store_pay_price > 0 ? $this->service_price : $this->original_service_price);
    }

    /** 来店時に店舗で支払う金額は従来どおり円単位に丸める。 */
    public function getOnSitePriceAttribute()
    {
        if ($this->paid_total !== null) {
            return (int) $this->paid_total - (int) $this->payment_amount;
        }
        if ($this->payment_amount !== null && !$this->discount_rate) {
            return (int) $this->price;
        }
        return $this->store_pay_price > 0 ? (int) round($this->store_pay_price) : (int) $this->price;
    }

    /** クーポン利用時にお客様が支払う合計。 */
    public function getCustomerTotalAttribute()
    {
        return $this->on_site_price + $this->reservation_fee;
    }

    /** メニュー名に所要時間が書かれていれば、同じ分数を繰り返さない。 */
    public function getDurationLabelAttribute()
    {
        $minutes = (int) $this->cource_time;
        $name = mb_convert_kana((string) $this->coupon_name, 'n');
        return $minutes > 0 && !preg_match('/(?<![0-9])' . $minutes . '\s*分/u', $name)
            ? $minutes . '分'
            : '';
    }

    /** 駅名の末尾と所要時間の表記を、第1・第2最寄り駅で揃える。 */
    private function formatStationAccess($station, $transportation, $minutes)
    {
        if (!$station) {
            return '';
        }
        $access = Str::finish($station, '駅');
        $methods = config('commons.transportation');
        if (isset($methods[$transportation]) && $minutes !== null) {
            $access .= ' '.$methods[$transportation].$minutes.'分';
        }
        return $access;
    }

    public function getStationAccessAttribute()
    {
        return $this->formatStationAccess($this->station, $this->transportation, $this->time);
    }

    public function getSecondStationAccessAttribute()
    {
        return $this->formatStationAccess($this->station_2, $this->transportation_2, $this->time_2);
    }

    /** 第2最寄り駅だけが検索に一致した場合はその駅からの所要時間を表示する。 */
    public function stationAccessFor($line, $station)
    {
        if ($line === null && $station === null) {
            return $this->station_access;
        }

        // 詳細は検索を経由せずに開けるため、どちらにも一致しないときは第1駅を表示する。
        $matches = function ($storeLine, $storeStation) use ($line, $station) {
            return ($line === null || $storeLine === $line)
                && ($station === null || $storeStation === $station);
        };
        if (!$matches($this->line, $this->station) && $this->station_2 && $matches($this->line_2, $this->station_2)) {
            return $this->second_station_access;
        }
        return $this->station_access;
    }

    /** 店舗公式サイトは詳細と購入完了の両画面で http・https のみリンクにする。 */
    public function getStoreWebsiteAttribute()
    {
        $url = $this->url;
        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)
            ? $url : null;
    }

    public function getUseAtAttribute()
    {
        return $this->cource_start ? Carbon::parse($this->cource_start) : null;
    }

    public function getSalesEndAttribute()
    {
        return Carbon::parse($this->expire_end_date);
    }

    public function getPhotoAttribute()
    {
        return publicImageUrl($this->img_url);
    }

    public function getStorePhotoAttribute()
    {
        return publicImageUrl($this->store_image);
    }

    /** 詳細だけで追加写真を確認し、欠番がある場合もサムネイル順を揃える。 */
    public function getGalleryPhotosAttribute()
    {
        return collect($this->only(self::IMAGE_FIELDS))
            ->map('publicImageUrl')->filter()->values();
    }

    /**
     * クーポン期限までの残り時間を「残り〇日〇時間〇分」形式にする。
     */
    public function getRemainingMinuteAttribute()
    {
        $remainingSeconds = now()->diffInSeconds($this->sales_end, false);

        if ($remainingSeconds < 0) {
            return '終了しました';
        }
        if ($remainingSeconds < 60) {
            return '残り1分未満';
        }

        $remainingMinutes = intdiv($remainingSeconds, 60);
        $remainingDays = floor($remainingMinutes / 1440);
        $remainingHours = floor(($remainingMinutes % 1440) / 60);
        $minutes = $remainingMinutes % 60;

        if ($remainingDays > 0) {
            return '残り'.$remainingDays.'日'.$remainingHours.'時間'.$minutes.'分';
        }

        if ($remainingHours > 0) {
            return '残り'.$remainingHours.'時間'.$minutes.'分';
        }

        return '残り'.$minutes.'分';
    }

    /** 購入完了時にも確認する掲載期間と削除状態。 */
    public function scopeInSalesPeriod($query, $now)
    {
        return $query->where('coupons.delete_flg', 0)
            ->where('coupons.expire_start_date', '<=', $now)
            ->where('coupons.expire_end_date', '>=', $now);
    }

    /** 掲載期間内かつ未購入のクーポンのみ受け付ける。 */
    public function scopeOnSaleAt($query, $now)
    {
        return $query->inSalesPeriod($now)->where('coupons.status', 0);
    }

    /** 決済下限に届かない旧クーポンは、店舗管理には残し、お客様には販売しない。 */
    public function scopePurchasableAt($query, $now)
    {
        return $query->onSaleAt($now)->where(function ($prices) {
            $prices->where(function ($q) {
                $q->where('coupons.store_pay_price', '>', 0)
                    ->whereColumn('coupons.store_pay_price', '<=', 'coupons.price')
                    ->where('coupons.service_price', '>=', self::MIN_RESERVATION_FEE);
            })->orWhere(function ($q) {
                $q->where('coupons.store_pay_price', 0)
                    ->where('coupons.original_service_price', '>=', self::MIN_RESERVATION_FEE);
            });
        });
    }

    /** 詳細から購入完了まで同じ店舗とクーポンを参照する。取得項目は画面ごとに指定する。 */
    public function scopeWithStoreByCode($query, $code)
    {
        return $query->join('stores', 'coupons.store_id', '=', 'stores.id')
            ->where('coupons.coupon_code', $code);
    }

    /** トップ・検索結果・関連クーポンに共通する店舗情報と販売条件。 */
    public function scopeForListing($query, $now)
    {
        return $query->select(self::SUMMARY_COLUMNS)
            ->addSelect('coupons.img_url', 'coupons.expire_end_date', 'stores.station', 'stores.transportation', 'stores.time')
            ->join('stores', 'coupons.store_id', '=', 'stores.id')
            // 並び順にかかわらず開始済みの枠を除き、日時未指定のクーポンは残す。
            ->where(function ($slots) use ($now) {
                $slots->whereNull('coupons.cource_start')->orWhere('coupons.cource_start', '>=', $now);
            })
            ->purchasableAt($now);
    }

    /** 同名の市区町村を区別し、同じ郵便番号に複数の町域があっても重複させない。 */
    public function scopeInMunicipality($query, $prefecture, $city)
    {
        if (!$prefecture || !$city) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('stores.postal_code', Zipcodes::select('zipcode')
            ->where('prefecture', $prefecture)->where('city', $city));
    }

    /** 同じ掲載日時のクーポンも、トップと一覧で同じ順番に表示する。 */
    public function scopeInDisplayOrder($query, bool $soon = false)
    {
        if ($soon) {
            // 日時未指定は利用日時の決まっている枠の後にまとめる。
            $query->orderByRaw('coupons.cource_start IS NULL')->orderBy('coupons.cource_start');
        }
        return $query->orderByDesc('coupons.created_at')->orderBy('coupons.coupon_code');
    }

}
