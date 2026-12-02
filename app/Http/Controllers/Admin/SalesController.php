<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SalesReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Sales" — the admin landing page: monthly sales, graph and accounting tally. */
class SalesController extends Controller
{
    public function index(Request $request, SalesReport $report): View
    {
        Gate::authorize('viewAny', Order::class);

        $year = $this->year($request, $report);
        $monthly = $report->monthly($year);
        $total = array_sum(array_column($monthly, 'sales'));

        return view('admin.sales.index', [
            'year' => $year,
            'years' => $report->years(),
            'summary' => $report->summary(),
            'monthly' => $monthly,
            'yearTotal' => $total,
            'yearOrders' => array_sum(array_column($monthly, 'orders')),
            'yearPieces' => array_sum(array_column($monthly, 'pieces')),
            'yearGcash' => array_sum(array_column($monthly, 'gcash')),
            'yearCash' => array_sum(array_column($monthly, 'cash')),
            'lastYearTotal' => (float) $report->ordersInYear($year - 1)->sum('total'),
            'categories' => $report->byCategory($year),
            'topProducts' => $report->topProducts($year),
        ]);
    }

    /** The accounting tally as a spreadsheet (opens in Excel / Google Sheets). */
    public function export(Request $request, SalesReport $report): StreamedResponse
    {
        Gate::authorize('viewAny', Order::class);

        $year = $this->year($request, $report);
        $rows = $report->monthly($year);

        return response()->streamDownload(function () use ($rows, $year) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads ₱ and – correctly
            fputcsv($out, ['Month', 'Orders', 'Pieces', 'Sales (PHP)', 'GCash (PHP)', 'Cash (PHP)', 'Share of year (%)', 'vs last month (%)']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['month']->format('F Y'),
                    $row['orders'],
                    $row['pieces'],
                    number_format($row['sales'], 2, '.', ''),
                    number_format($row['gcash'], 2, '.', ''),
                    number_format($row['cash'], 2, '.', ''),
                    $row['share'] === null ? '' : number_format($row['share'], 1, '.', ''),
                    $row['change'] === null ? '' : number_format($row['change'], 1, '.', ''),
                ]);
            }

            fputcsv($out, [
                "Total {$year}",
                array_sum(array_column($rows, 'orders')),
                array_sum(array_column($rows, 'pieces')),
                number_format(array_sum(array_column($rows, 'sales')), 2, '.', ''),
                number_format(array_sum(array_column($rows, 'gcash')), 2, '.', ''),
                number_format(array_sum(array_column($rows, 'cash')), 2, '.', ''),
                '100',
                '',
            ]);
            fclose($out);
        }, "five-stitches-sales-{$year}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function year(Request $request, SalesReport $report): int
    {
        $year = (int) $request->query('year', $report->now()->year);

        return in_array($year, $report->years(), true) ? $year : $report->now()->year;
    }
}
