<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Sales numbers for the admin "Sales" page.
 *
 * A sale is a shipped (completed) order, counted in the month it was shipped,
 * Philippine time. Done in PHP instead of SQL date functions, so it works the
 * same on SQLite (laptop) and MySQL (live server).
 */
class SalesReport
{
    public const TZ = 'Asia/Manila';

    /** @var array<int, Collection<int, Order>> completed orders per year */
    private array $cache = [];

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    /** @return Collection<int, Order> shipped between two Manila times */
    private function shippedBetween(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Order::query()
            ->completed()
            ->whereBetween('shipped_at', [$from->utc(), $to->utc()])
            ->with('items')
            ->get();
    }

    /** @return Collection<int, Order> */
    public function ordersInYear(int $year): Collection
    {
        return $this->cache[$year] ??= $this->shippedBetween(
            CarbonImmutable::create($year, 1, 1, 0, 0, 0, self::TZ),
            CarbonImmutable::create($year, 12, 31, 23, 59, 59, self::TZ),
        );
    }

    private function monthOf(Order $order): int
    {
        return (int) $order->shipped_at->timezone(self::TZ)->month;
    }

    /** Years that have sales, plus this year, newest first. @return list<int> */
    public function years(): array
    {
        $first = Order::query()->completed()->whereNotNull('shipped_at')->min('shipped_at');
        $start = $first ? CarbonImmutable::parse($first)->timezone(self::TZ)->year : $this->now()->year;

        return range($this->now()->year, min($start, $this->now()->year));
    }

    /**
     * One row per month: orders, pieces, sales, GCash / cash split,
     * share of the year and change from the month before.
     *
     * @return list<array{month: CarbonImmutable, orders: int, pieces: int, sales: float, gcash: float, cash: float, share: ?float, change: ?float, future: bool}>
     */
    public function monthly(int $year): array
    {
        $orders = $this->ordersInYear($year);
        $yearTotal = (float) $orders->sum('total');
        $now = $this->now();

        // December of last year, so January has a "vs last month" too.
        $previous = (float) $this->ordersInYear($year - 1)
            ->filter(fn (Order $o) => $this->monthOf($o) === 12)
            ->sum('total');

        $rows = [];

        foreach (range(1, 12) as $m) {
            $month = CarbonImmutable::create($year, $m, 1, 0, 0, 0, self::TZ);
            $inMonth = $orders->filter(fn (Order $o) => $this->monthOf($o) === $m);
            $sales = (float) $inMonth->sum('total');

            $rows[] = [
                'month' => $month,
                'orders' => $inMonth->count(),
                'pieces' => (int) $inMonth->sum(fn (Order $o) => $o->totalQuantity()),
                'sales' => $sales,
                'gcash' => (float) $inMonth->where('payment_method', PaymentMethod::GCash)->sum('total'),
                'cash' => (float) $inMonth->where('payment_method', PaymentMethod::Cash)->sum('total'),
                'share' => $yearTotal > 0 ? $sales / $yearTotal * 100 : null,
                'change' => self::change($sales, $previous),
                'future' => $month->greaterThan($now),
            ];

            $previous = $sales;
        }

        return $rows;
    }

    /** % change, or null when there is nothing to compare with. */
    public static function change(float $now, float $before): ?float
    {
        return $before > 0 ? ($now - $before) / $before * 100 : null;
    }

    /**
     * Headline numbers for this month vs last month, plus work in progress.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $now = $this->now();
        $thisMonth = $this->shippedBetween($now->startOfMonth(), $now->endOfMonth());
        $lastMonth = $this->shippedBetween($now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth());

        $sales = (float) $thisMonth->sum('total');
        $lastSales = (float) $lastMonth->sum('total');

        $active = Order::query()->active()->get(['id', 'total', 'down_payment_paid', 'status']);
        $paidActive = $active->where('down_payment_paid', true);

        return [
            'month' => $now,
            'sales' => $sales,
            'last_sales' => $lastSales,
            'change' => self::change($sales, $lastSales),
            'orders' => $thisMonth->count(),
            'last_orders' => $lastMonth->count(),
            'average' => $thisMonth->count() ? $sales / $thisMonth->count() : 0.0,
            'in_progress_count' => $active->count(),
            'in_progress_value' => (float) $active->sum('total'),
            'new_count' => $active->where('status', OrderStatus::New)->count(),
            'down_payments' => (float) $paidActive->sum(fn (Order $o) => (float) $o->downPayment()),
            'to_collect' => (float) $active->sum('total') - (float) $paidActive->sum(fn (Order $o) => (float) $o->downPayment()),
        ];
    }

    /**
     * Share of the year's sales per category, biggest first.
     *
     * @return list<array{label: string, sales: float, share: float}>
     */
    public function byCategory(int $year): array
    {
        $items = $this->ordersInYear($year)->flatMap->items;
        $total = (float) $items->sum(fn (OrderItem $i) => $i->lineTotal());

        if ($total <= 0) {
            return [];
        }

        return $items
            ->groupBy(fn (OrderItem $i) => $i->category?->label() ?? 'Other')
            ->map(fn (Collection $group, string $label) => [
                'label' => $label,
                'sales' => (float) $group->sum(fn (OrderItem $i) => $i->lineTotal()),
            ])
            ->map(fn (array $row) => $row + ['share' => $row['sales'] / $total * 100])
            ->sortByDesc('sales')
            ->values()
            ->all();
    }

    /** @return list<array{name: string, pieces: int, sales: float}> */
    public function topProducts(int $year, int $limit = 5): array
    {
        return $this->ordersInYear($year)
            ->flatMap->items
            ->groupBy('product_name')
            ->map(fn (Collection $group, string $name) => [
                'name' => $name,
                'pieces' => (int) $group->sum('quantity'),
                'sales' => (float) $group->sum(fn (OrderItem $i) => $i->lineTotal()),
            ])
            ->sortByDesc('sales')
            ->take($limit)
            ->values()
            ->all();
    }
}
