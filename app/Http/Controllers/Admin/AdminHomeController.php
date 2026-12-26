<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupons;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AdminHomeController extends Controller
{
    /**
     * 管理者ダッシュボード
     */
    public function index(Request $request): View
    {
        $user = Auth::guard('admin_user')->user();

        $period = $request->query('period', 'today');
        if (!in_array($period, ['today', '7days', '30days', 'custom'], true)) {
            $period = 'today';
        }
        [$rangeStart, $rangeEnd] = $this->resolvePeriodRange($period, $request);

        $now = Carbon::now();
        $todayRange = [Carbon::today(), Carbon::today()->endOfDay()];
        $yesterdayRange = [Carbon::yesterday(), Carbon::yesterday()->endOfDay()];
        $monthRange = [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];

        //本日・昨日・今月の売上
        $todaySalesAmount = $this->salesBetween($todayRange);
        $yesterdaySalesAmount = $this->salesBetween($yesterdayRange);
        $monthSalesAmount = $this->salesBetween($monthRange);

        //累計売上(全期間の集計は重いので10分キャッシュ)
        $allSalesAmount = Cache::remember('admin.dashboard.all_sales', now()->addMinutes(10), function () {
            return Coupons::where('status', 1)->sum('store_pay_price');
        });

        //前日比(%)
        if ($yesterdaySalesAmount > 0) {
            $salesChangeRate = round(($todaySalesAmount - $yesterdaySalesAmount) / $yesterdaySalesAmount * 100, 1);
        } else {
            $salesChangeRate = $todaySalesAmount > 0 ? null : 0;
        }

        //本日登録分の件数と、そのうち利用済み件数
        $todayCounts = Coupons::whereBetween('created_at', $todayRange)
            ->selectRaw('COUNT(*) as created_count, SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as used_count')
            ->toBase()
            ->first();
        $todayCreatedCount = (int) $todayCounts->created_count;
        $todayPurchasedCount = (int) $todayCounts->used_count;
        $digestionRate = $todayCreatedCount > 0
            ? round($todayPurchasedCount / $todayCreatedCount * 100, 1)
            : 0;

        //グラフ
        [$chartLabels, $chartSales, $chartUsage] = $this->buildChartData($period, $rangeStart, $rangeEnd);
        $chartType = $period === 'today' ? 'bar' : 'line';

        //クーポン別実績
        $categoryStats = $this->buildCategoryStats($rangeStart, $rangeEnd, $now);

        return view('admin.home', compact(
            'user',
            'period',
            'rangeStart',
            'rangeEnd',
            'todaySalesAmount',
            'salesChangeRate',
            'allSalesAmount',
            'monthSalesAmount',
            'todayCreatedCount',
            'todayPurchasedCount',
            'digestionRate',
            'chartLabels',
            'chartSales',
            'chartUsage',
            'chartType',
            'categoryStats'
        ));
    }

    //期間内の売上合計
    private function salesBetween(array $range)
    {
        return Coupons::where('status', 1)
            ->whereBetween('purchase_date', $range)
            ->sum('store_pay_price');
    }

    //分類別実績(全件を読み込まずSQLで集計)
    private function buildCategoryStats(Carbon $start, Carbon $end, Carbon $now): array
    {
        return Coupons::query()
            ->leftJoin('coupon_categories', 'coupons.category_id', '=', 'coupon_categories.id')
            ->whereBetween('coupons.created_at', [$start, $end])
            ->selectRaw("
                COALESCE(coupon_categories.category_name, '未分類') as category_name,
                COUNT(*) as total_count,
                SUM(CASE WHEN coupons.status = 1 THEN 1 ELSE 0 END) as use_count,
                SUM(CASE WHEN coupons.status = 1 THEN coupons.store_pay_price ELSE 0 END) as sales_amount,
                SUM(CASE WHEN coupons.status = 0 AND coupons.expire_end_date < ? THEN 1 ELSE 0 END) as expired_count,
                SUM(CASE WHEN coupons.status = 0 AND (coupons.expire_end_date IS NULL OR coupons.expire_end_date >= ?) THEN 1 ELSE 0 END) as remaining_count
            ", [$now, $now])
            ->groupByRaw("COALESCE(coupon_categories.category_name, '未分類')")
            ->orderBy('category_name')
            ->toBase()
            ->get()
            ->map(function ($row) {
                $total = (int) $row->total_count;

                return [
                    'category_name'   => $row->category_name,
                    'total_count'     => $total,
                    'use_count'       => (int) $row->use_count,
                    'expired_count'   => (int) $row->expired_count,
                    'remaining_count' => (int) $row->remaining_count,
                    'sales_amount'    => (int) $row->sales_amount,
                    'digestion_rate'  => $total > 0 ? round($row->use_count / $total * 100, 1) : 0,
                ];
            })
            ->all();
    }

    //グラフ計測期間(customは最大31日間)
    private function resolvePeriodRange(string $period, Request $request): array
    {
        $end = Carbon::today()->endOfDay();

        switch ($period) {
            case '7days':
                return [Carbon::today()->subDays(6), $end];

            case '30days':
                return [Carbon::today()->subDays(29), $end];

            case 'custom':
                $start = $this->parseDate($request->query('start'), Carbon::today()->subDays(6));
                $end = $this->parseDate($request->query('end'), Carbon::today());

                if ($start->gt($end)) {
                    [$start, $end] = [$end, $start];
                }
                if ($end->gt($start->copy()->addDays(30))) {
                    $end = $start->copy()->addDays(30);
                }

                return [$start->startOfDay(), $end->endOfDay()];

            default:
                return [Carbon::today(), $end];
        }
    }

    //不正な日付が指定された場合は初期値を使う
    private function parseDate($value, Carbon $default): Carbon
    {
        $valid = Validator::make(['date' => $value], ['date' => 'required|date_format:Y-m-d'])->passes();

        return $valid ? Carbon::parse($value) : $default;
    }

    //グラフ用の配列作成
    private function buildChartData(string $period, Carbon $start, Carbon $end): array
    {
        $rows = Coupons::where('status', 1)
            ->whereBetween('purchase_date', [$start, $end])
            ->selectRaw('DATE(purchase_date) as ymd, SUM(store_pay_price) as sales, COUNT(*) as usage_count')
            ->groupBy('ymd')
            ->toBase()
            ->get()
            ->keyBy('ymd');

        $labels = [];
        $sales = [];
        $usage = [];

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $row = $rows->get($day->format('Y-m-d'));
            $labels[] = $period === 'today' ? '本日' : $day->format('n/j');
            $sales[] = (int) ($row->sales ?? 0);
            $usage[] = (int) ($row->usage_count ?? 0);
        }

        return [$labels, $sales, $usage];
    }
}
