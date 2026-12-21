<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class Coupons extends Authenticatable
{

    protected $table = 'coupons';

    protected $guarded = ['id'];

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

    /** 購入時に決済する予約料。 */
    public function getReservationFeeAttribute()
    {
        return $this->discount_rate > 0 ? $this->service_price : $this->original_service_price;
    }

    /** 来店時に店舗で支払う金額は従来どおり円単位に丸める。 */
    public function getOnSitePriceAttribute()
    {
        return $this->discount_rate > 0 ? round($this->store_pay_price) : $this->price;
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
        return collect([$this->img_url, $this->img_url_2, $this->img_url_3, $this->img_url_4, $this->img_url_5])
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
            ->onSaleAt($now);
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
    public function scopeInDisplayOrder($query, $now, $soon = false)
    {
        if ($soon) {
            $query->where('coupons.cource_start', '>=', $now)->orderBy('coupons.cource_start');
        }
        return $query->orderByDesc('coupons.created_at')->orderBy('coupons.coupon_code');
    }

}
