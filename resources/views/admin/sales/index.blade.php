{{-- Sales — admin landing page. Sales = shipped orders, counted in the month they shipped (PH time). --}}
@php
    use App\Support\Money;

    $peso = fn ($v) => Money::peso(round($v));
    $compact = fn ($v) => $v >= 1000 ? '₱'.rtrim(rtrim(number_format($v / 1000, 1), '0'), '.').'K' : '₱'.number_format($v);

    // Clean y-axis: round the top up to 1, 2, 2.5 or 5 × 10ⁿ, four steps.
    $max = max(array_column($monthly, 'sales') ?: [0]);
    $niceMax = 1000;
    if ($max > 0) {
        $pow = 10 ** floor(log10($max));
        foreach ([1, 2, 2.5, 5, 10] as $step) {
            if ($step * $pow >= $max) { $niceMax = $step * $pow; break; }
        }
    }
    $ticks = array_map(fn ($i) => $niceMax / 4 * $i, range(4, 0));
    $bestMonth = $max > 0 ? array_search($max, array_column($monthly, 'sales'), true) : null;
    $nowMonth = $summary['month'];
    $isThisYear = $year === $nowMonth->year;
    $yearChange = App\Services\SalesReport::change($yearTotal, $lastYearTotal);
    $maxShare = max(array_map(fn ($r) => $r['share'] ?? 0, $monthly)) ?: 100; // data bars are relative to the best month
@endphp
<x-app-layout>
    <x-slot:title>Sales</x-slot:title>

    <!-- Title row -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-[40px] font-bold leading-none text-ink">Sales</h1>
            <p class="mt-2 text-sm text-muted">A sale counts when its order is marked <strong class="font-semibold text-ink">Shipped</strong>.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.sales') }}">
                <label for="year" class="sr-only">Year</label>
                <select id="year" name="year" onchange="this.form.submit()"
                        class="h-11 rounded-full border-line bg-white pl-4 pr-9 text-sm font-semibold text-ink focus:border-forest focus:ring-forest">
                    @foreach ($years as $option)
                        <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="ml-1 text-sm font-semibold text-forest">Show</button></noscript>
            </form>
            <a href="{{ route('admin.sales.export', ['year' => $year]) }}"
               class="inline-flex h-11 items-center gap-2 rounded-full border-[1.5px] border-forest px-4 text-sm font-semibold text-forest transition hover:bg-forest hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-forest">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4M4 20h16" /></svg>
                Download tally (CSV)
            </a>
        </div>
    </div>

    <!-- KPI row (always this month) -->
    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-line bg-white px-5 py-[18px]">
            <p class="text-sm text-muted">Sales in {{ $nowMonth->format('F') }} so far</p>
            <p class="mt-1 text-[32px] font-semibold leading-tight text-ink">{{ $peso($summary['sales']) }}</p>
            <x-sales-change :change="$summary['change']" :label="'vs all of '.$nowMonth->subMonthNoOverflow()->format('F')" :empty="$summary['last_sales'] > 0 ? null : 'No sales in '.$nowMonth->subMonthNoOverflow()->format('F').' to compare'" />
        </div>
        <div class="rounded-2xl border border-line bg-white px-5 py-[18px]">
            <p class="text-sm text-muted">Completed orders in {{ $nowMonth->format('F') }} so far</p>
            <p class="mt-1 text-[32px] font-semibold leading-tight text-ink">{{ $summary['orders'] }}</p>
            <p class="mt-1 text-[13px] text-muted">{{ $summary['last_orders'] }} in {{ $nowMonth->subMonthNoOverflow()->format('F') }}</p>
        </div>
        <div class="rounded-2xl border border-line bg-white px-5 py-[18px]">
            <p class="text-sm text-muted">Average order</p>
            <p class="mt-1 text-[32px] font-semibold leading-tight text-ink">{{ $summary['orders'] ? $peso($summary['average']) : '—' }}</p>
            <p class="mt-1 text-[13px] text-muted">This month’s completed orders</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="rounded-2xl border border-line bg-white px-5 py-[18px] transition hover:border-sage focus:outline-none focus-visible:ring-2 focus-visible:ring-forest">
            <p class="text-sm text-muted">In progress</p>
            <p class="mt-1 text-[32px] font-semibold leading-tight text-ink">
                {{ $summary['in_progress_count'] }} <span class="text-base font-medium text-muted">{{ Str::plural('order', $summary['in_progress_count']) }} · {{ $peso($summary['in_progress_value']) }}</span>
            </p>
            <p class="mt-1 text-[13px] text-muted">{{ $peso($summary['down_payments']) }} down payments in · {{ $peso($summary['to_collect']) }} to collect</p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 2xl:grid-cols-[1fr_380px]">
        <!-- Monthly sales chart -->
        <section class="rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="chart-title">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <h2 id="chart-title" class="font-heading text-xl font-bold text-ink">Monthly sales, {{ $year }}</h2>
                <p class="text-sm text-muted">
                    <span class="font-semibold text-ink">{{ $peso($yearTotal) }}</span> total
                    @if ($yearChange !== null)
                        · <x-sales-change :change="$yearChange" :label="'vs '.($year - 1)" inline />
                    @endif
                </p>
            </div>

            @if ($yearTotal <= 0)
                <div class="mt-6 rounded-xl border border-dashed border-line px-6 py-14 text-center">
                    <p class="font-semibold text-ink">No sales in {{ $year }} yet</p>
                    <p class="mt-1 text-sm text-muted">Mark an order as <em>Shipped</em> and it shows up here.</p>
                </div>
            @else
                <div class="mt-6 flex gap-3" role="img" aria-label="Column chart of sales per month in {{ $year }}. The table below has the same numbers.">
                    <!-- Y axis -->
                    <div class="relative h-[240px] w-11 shrink-0 text-right text-xs text-muted" aria-hidden="true">
                        @foreach ($ticks as $i => $tick)
                            <span class="absolute right-0 -translate-y-1/2" style="top: {{ $i * 25 }}%">{{ $compact($tick) }}</span>
                        @endforeach
                    </div>

                    <div class="min-w-0 flex-1">
                        <!-- Plot -->
                        <div class="relative h-[240px]">
                            @foreach ($ticks as $i => $tick)
                                <div class="absolute inset-x-0 border-t {{ $i === 4 ? 'border-[#C9C2B3]' : 'border-[#EEEAE1]' }}" style="top: {{ $i * 25 }}%" aria-hidden="true"></div>
                            @endforeach

                            <div class="absolute inset-0 grid grid-cols-12">
                                @foreach ($monthly as $i => $row)
                                    @php
                                        $height = $niceMax > 0 ? $row['sales'] / $niceMax * 100 : 0;
                                        $isNow = $isThisYear && $row['month']->month === $nowMonth->month;
                                        $showLabel = $row['sales'] > 0 && ($i === $bestMonth || $isNow);
                                    @endphp
                                    <div class="group relative flex h-full items-end justify-center outline-none" tabindex="{{ $row['future'] ? -1 : 0 }}"
                                         aria-label="{{ $row['month']->format('F') }}: {{ $peso($row['sales']) }}, {{ $row['orders'] }} {{ Str::plural('order', $row['orders']) }}">
                                        @if ($row['sales'] > 0)
                                            <div class="relative w-[60%] max-w-6 rounded-t bg-forest transition group-hover:bg-ink group-focus-visible:bg-ink" style="height: {{ max($height, 0.8) }}%">
                                                @if ($showLabel)
                                                    <span class="absolute -top-5 left-1/2 -translate-x-1/2 whitespace-nowrap text-[11px] font-semibold text-ink">{{ $compact($row['sales']) }}</span>
                                                @endif
                                            </div>
                                        @endif

                                        <!-- Tooltip -->
                                        @unless ($row['future'])
                                            <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden w-max -translate-x-1/2 rounded-lg bg-ink px-3 py-2 text-xs leading-relaxed text-white shadow-lg group-hover:block group-focus-visible:block
                                                        {{ $i < 2 ? '!left-0 !translate-x-0' : '' }} {{ $i > 9 ? '!left-auto !right-0 !translate-x-0' : '' }}"
                                                 style="bottom: {{ min(max($height, 0) , 70) }}%" role="tooltip">
                                                <p class="font-semibold">{{ $row['month']->format('F Y') }}</p>
                                                <p>{{ $peso($row['sales']) }} · {{ $row['orders'] }} {{ Str::plural('order', $row['orders']) }}</p>
                                                @if ($row['share'] !== null && $row['sales'] > 0)
                                                    <p class="text-sage-light">{{ number_format($row['share'], 1) }}% of the year</p>
                                                @endif
                                            </div>
                                        @endunless
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- X axis -->
                        <div class="mt-2 grid grid-cols-12 text-center text-xs" aria-hidden="true">
                            @foreach ($monthly as $row)
                                @php $isNow = $isThisYear && $row['month']->month === $nowMonth->month; @endphp
                                <span class="{{ $isNow ? 'font-semibold text-ink' : ($row['future'] ? 'text-muted/40' : 'text-muted') }}"><span class="sm:hidden">{{ mb_substr($row['month']->format('M'), 0, 1) }}</span><span class="hidden sm:inline">{{ $row['month']->format('M') }}</span></span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </section>

        <!-- Right column -->
        <div class="grid gap-6 sm:grid-cols-2 2xl:grid-cols-1">
            <!-- By category -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="cat-title">
                <h2 id="cat-title" class="font-heading text-xl font-bold text-ink">Sales by category</h2>
                <p class="text-sm text-muted">Share of {{ $year }} sales</p>
                @if ($categories === [])
                    <p class="mt-6 text-sm text-muted">No sales yet.</p>
                @else
                    <ul class="mt-5 space-y-4">
                        @foreach ($categories as $category)
                            <li>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="font-semibold text-ink">{{ $category['label'] }}</span>
                                    <span class="text-muted"><span class="font-semibold text-ink">{{ number_format($category['share'], 1) }}%</span> · {{ $peso($category['sales']) }}</span>
                                </div>
                                <div class="mt-1.5 h-2.5 rounded-full bg-[#EEEAE1]" aria-hidden="true">
                                    <div class="h-full rounded-full bg-forest" style="width: {{ max($category['share'], 1) }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <!-- Top products -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="top-title">
                <h2 id="top-title" class="font-heading text-xl font-bold text-ink">Best sellers</h2>
                <p class="text-sm text-muted">{{ $year }}, by sales</p>
                @if ($topProducts === [])
                    <p class="mt-6 text-sm text-muted">No sales yet.</p>
                @else
                    <ol class="mt-4 divide-y divide-line text-sm">
                        @foreach ($topProducts as $i => $product)
                            <li class="flex items-center gap-3 py-2.5">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sage-light text-xs font-semibold text-forest">{{ $i + 1 }}</span>
                                <span class="min-w-0 flex-1 truncate font-medium text-ink">{{ $product['name'] }}</span>
                                <span class="text-muted">{{ $product['pieces'] }} pcs</span>
                                <span class="w-16 text-right font-semibold text-ink">{{ $peso($product['sales']) }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>

    <!-- Accounting tally -->
    <section class="mt-6 overflow-hidden rounded-2xl border border-line bg-white" aria-labelledby="tally-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2 px-5 pt-5 sm:px-6">
            <h2 id="tally-title" class="font-heading text-xl font-bold text-ink">Monthly tally, {{ $year }}</h2>
            <p class="text-sm text-muted">Completed orders only · amounts in pesos · bars compare each month with the best month</p>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[820px] text-right text-sm tabular-nums">
                <thead class="border-y border-line bg-[#F7F4EE] text-[13px] font-semibold text-muted">
                    <tr>
                        <th scope="col" class="py-3 pl-5 text-left sm:pl-6">Month</th>
                        <th scope="col" class="py-3 pl-4">Orders</th>
                        <th scope="col" class="py-3 pl-4">Pieces</th>
                        <th scope="col" class="py-3 pl-4">GCash</th>
                        <th scope="col" class="py-3 pl-4">Cash</th>
                        <th scope="col" class="py-3 pl-4">Sales</th>
                        <th scope="col" class="w-[180px] py-3 pl-4">Share of year</th>
                        <th scope="col" class="py-3 pl-4 pr-5 sm:pr-6">vs last month</th>
                    </tr>
                </thead>
                <tbody class="text-ink">
                    @foreach ($monthly as $row)
                        @php $isNow = $isThisYear && $row['month']->month === $nowMonth->month; @endphp
                        <tr class="border-b border-line {{ $isNow ? 'bg-sage-light/40' : '' }} {{ $row['future'] ? 'text-muted/50' : '' }}">
                            <th scope="row" class="py-2.5 pl-5 text-left font-medium sm:pl-6">
                                {{ $row['month']->format('F') }}
                                @if ($isNow) <span class="ml-1 rounded-full bg-sage-light px-2 py-0.5 text-[11px] font-semibold text-forest">This month</span> @endif
                            </th>
                            @if ($row['future'])
                                <td class="py-2.5 pl-4" colspan="7"><span class="sr-only">Not yet</span>—</td>
                            @else
                                <td class="py-2.5 pl-4">{{ $row['orders'] }}</td>
                                <td class="py-2.5 pl-4">{{ $row['pieces'] }}</td>
                                <td class="py-2.5 pl-4">{{ number_format($row['gcash'], 2) }}</td>
                                <td class="py-2.5 pl-4">{{ number_format($row['cash'], 2) }}</td>
                                <td class="py-2.5 pl-4 font-semibold">{{ number_format($row['sales'], 2) }}</td>
                                <td class="py-2.5 pl-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <div class="h-1.5 w-16 rounded-full bg-[#EEEAE1]" aria-hidden="true">
                                            <div class="h-full rounded-full bg-forest" style="width: {{ ($row['share'] ?? 0) / $maxShare * 100 }}%"></div>
                                        </div>
                                        <span class="w-12">{{ $row['share'] === null ? '—' : number_format($row['share'], 1).'%' }}</span>
                                    </div>
                                </td>
                                <td class="py-2.5 pl-4 pr-5 sm:pr-6"><x-sales-change :change="$row['change']" :label="$isNow ? 'so far' : null" inline /></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-[#F7F4EE] font-semibold text-ink">
                    <tr>
                        <th scope="row" class="py-3 pl-5 text-left sm:pl-6">Total {{ $year }}</th>
                        <td class="py-3 pl-4">{{ $yearOrders }}</td>
                        <td class="py-3 pl-4">{{ $yearPieces }}</td>
                        <td class="py-3 pl-4">{{ number_format($yearGcash, 2) }}</td>
                        <td class="py-3 pl-4">{{ number_format($yearCash, 2) }}</td>
                        <td class="py-3 pl-4">{{ number_format($yearTotal, 2) }}</td>
                        <td class="py-3 pl-4">{{ $yearTotal > 0 ? '100%' : '—' }}</td>
                        <td class="py-3 pl-4 pr-5 sm:pr-6">@if ($yearChange !== null) <x-sales-change :change="$yearChange" :label="'vs '.($year - 1)" inline /> @else — @endif</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</x-app-layout>
