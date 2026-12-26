@extends('layouts.admin.app', ['authgroup'=>'admin_user'])

@section('title')
ナウポン管理
@endsection

@section('content')

    <div class="container-fluid dashboard-wrap">

        <div class="dashboard-header mb-4">
            <h1 class="dashboard-title">管理者ダッシュボード</h1>
        </div>

        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="kpi-card">
                    <div class="kpi-icon kpi-icon--blue"><i class="fas fa-yen-sign"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">本日の売上</div>
                        <div class="kpi-value">¥{{ number_format($todaySalesAmount) }}</div>
                        @if (is_null($salesChangeRate))
                            <div class="kpi-sub">前日実績なし</div>
                        @elseif ($salesChangeRate > 0)
                            <div class="kpi-sub kpi-sub--up">前日比 +{{ $salesChangeRate }}%</div>
                        @elseif ($salesChangeRate < 0)
                            <div class="kpi-sub kpi-sub--down">前日比 {{ $salesChangeRate }}%</div>
                        @else
                            <div class="kpi-sub">前日比 ±0%</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="kpi-card">
                    <div class="kpi-icon kpi-icon--green"><i class="fas fa-chart-bar"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">累計売上</div>
                        <div class="kpi-value">¥{{ number_format($allSalesAmount) }}</div>
                        <div class="kpi-sub">今月 ¥{{ number_format($monthSalesAmount) }}</div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="kpi-card">
                    <div class="kpi-icon kpi-icon--teal"><i class="fas fa-ticket-alt"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">本日の販売数</div>
                        <div class="kpi-value">{{ number_format($todayCreatedCount) }}枚</div>
                        <div class="kpi-sub">利用済み {{ number_format($todayPurchasedCount) }}枚</div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="kpi-card">
                    <div class="kpi-icon kpi-icon--orange"><i class="fas fa-percentage"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">消化率</div>
                        <div class="kpi-value">{{ number_format($digestionRate, 1) }}%</div>
                        <div class="kpi-sub">未利用 {{ number_format($todayCreatedCount - $todayPurchasedCount) }}枚</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-period-tabs mb-2">
            <div class="btn-group period-switch" role="group">
                @foreach (['today' => '今日', '7days' => '7日間', '30days' => '30日間'] as $key => $label)
                    <a href="{{ url()->current() }}?period={{ $key }}"
                        class="btn btn-period {{ $period === $key ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
                <button type="button" class="btn btn-period {{ $period === 'custom' ? 'active' : '' }}"
                    data-toggle="modal" data-target="#customPeriodModal">
                    期間指定 <i class="fas fa-calendar-alt ml-1"></i>
                </button>
            </div>
        </div>

        @if ($period === 'custom')
            <div class="text-muted mb-4">
                表示期間: {{ $rangeStart->format('Y/m/d') }} 〜 {{ $rangeEnd->format('Y/m/d') }}
            </div>
        @endif

        <!-- 期間モーダル -->
        <div class="modal fade" id="customPeriodModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <form action="{{ url()->current() }}" method="GET">
                        <div class="modal-header">
                            <h5 class="modal-title">期間を指定</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="period" value="custom">
                            <div class="form-group">
                                <label for="custom_start">開始日</label>
                                <input type="date" class="form-control" id="custom_start" name="start"
                                    value="{{ $period === 'custom' ? $rangeStart->format('Y-m-d') : now()->subDays(6)->format('Y-m-d') }}" required>
                            </div>
                            <div class="form-group">
                                <label for="custom_end">終了日</label>
                                <input type="date" class="form-control" id="custom_end" name="end"
                                    value="{{ $period === 'custom' ? $rangeEnd->format('Y-m-d') : now()->format('Y-m-d') }}" required>
                            </div>
                            <small class="text-muted">最大31日間まで選択できます(超える場合は開始日から31日間に調整されます)。</small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">キャンセル</button>
                            <button type="submit" class="btn btn-primary">表示</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- グラフ -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="dashboard-panel h-100">
                    <div class="dashboard-panel-header">売上・利用数の推移</div>
                    <div class="dashboard-panel-body">
                        <canvas id="salesTrendChart" height="90"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- クーポン別実績 -->
        <div class="dashboard-panel mb-4">
            <div class="dashboard-panel-header">クーポン別実績</div>
            <div class="dashboard-panel-body p-0">
                <div class="table-responsive">
                    <table class="table dashboard-table mb-0">
                        <thead>
                            <tr>
                                <th>分類名</th>
                                <th>発行数</th>
                                <th>利用数</th>
                                <th>売上</th>
                                <th>消化率</th>
                                <th>期限切れ</th>
                                <th>残り枚数</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categoryStats as $stat)
                                <tr>
                                    <td>{{ $stat['category_name'] }}</td>
                                    <td>{{ number_format($stat['total_count']) }}枚</td>
                                    <td>{{ number_format($stat['use_count']) }}枚</td>
                                    <td>¥{{ number_format($stat['sales_amount']) }}</td>
                                    <td>{{ $stat['digestion_rate'] }}%</td>
                                    <td>{{ number_format($stat['expired_count']) }}枚</td>
                                    <td>{{ number_format($stat['remaining_count']) }}枚</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">この期間に登録されたクーポンはありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chartType = @json($chartType);
            const dataset = (label, data, rgb, axis) => ({
                label: label,
                data: data,
                yAxisID: axis,
                borderColor: `rgb(${rgb})`,
                backgroundColor: `rgba(${rgb},${chartType === 'bar' ? 0.6 : 0.05})`,
                tension: 0.3,
                pointRadius: 3,
            });

            new Chart(document.getElementById('salesTrendChart'), {
                type: chartType,
                data: {
                    labels: @json($chartLabels),
                    datasets: [
                        dataset('売上', @json($chartSales), '78,115,223', 'y'),
                        dataset('利用数', @json($chartUsage), '28,200,138', 'y1'),
                    ],
                },
                options: {
                    responsive: true,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'top', align: 'end' } },
                    scales: {
                        y: {
                            position: 'left',
                            min: 0,
                            title: { display: true, text: '円' },
                            ticks: { precision: 0, callback: value => value.toLocaleString() },
                        },
                        y1: {
                            position: 'right',
                            min: 0,
                            title: { display: true, text: '枚' },
                            ticks: { precision: 0 },
                            grid: { drawOnChartArea: false },
                        },
                    },
                },
            });
        });
    </script>
@endsection
