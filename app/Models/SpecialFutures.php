<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class SpecialFutures extends Authenticatable
{

    protected $table = 'special_futures';

    protected $guarded = ['id'];

    /** トップから開く場合も特集のURLから開く場合も公開期間を確認する。 */
    public function scopePublishedAt($query, $date)
    {
        return $query->where('delete_flg', 0)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date);
    }
}
