<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\ReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function export(ReportRequest $request, ReportService $reports, string $report): StreamedResponse
    {
        $query = $reports->query($report, $request->validated());

        return response()->streamDownload(function () use ($reports, $query, $report): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, $reports->columns($report), ',', '"', '');
            foreach ($query->lazy(500) as $record) {
                $values = $reports->values($record);
                foreach ($values as &$value) {
                    if (is_string($value) && preg_match('/^[\p{Z}\p{C}\s]*[=+\-@]/u', $value)) {
                        $value = "'".$value;
                    }
                }
                unset($value);
                fputcsv($output, $values, ',', '"', '');
            }
            fclose($output);
        }, 'stockflow-'.$report.'-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function index(ReportRequest $request, ReportService $reports, string $report = 'sales'): View
    {
        $query = $reports->query($report, $request->validated());
        $options = [
            'product_id' => Product::withTrashed()->orderBy('name')->pluck('name', 'id'),
            'category_id' => Category::withTrashed()->orderBy('name')->pluck('name', 'id'),
        ];
        if ($report === 'sales') {
            $options['customer_id'] = Customer::withTrashed()->orderBy('name')->pluck('name', 'id');
        } elseif ($report === 'purchases') {
            $options['supplier_id'] = Supplier::withTrashed()->orderBy('name')->pluck('name', 'id');
        } elseif ($report === 'movements') {
            $options['type'] = ['purchase' => 'Purchase', 'sale' => 'Sale'];
        } else {
            $options['stock_status'] = ['available' => 'In stock', 'out' => 'Out of stock'];
            if ($report === 'inventory') {
                $options['stock_status']['low'] = 'Low stock';
            }
        }

        return view('reports.index', [
            'report' => $report, 'tabs' => ReportService::REPORTS, 'options' => $options,
            'daily' => in_array($report, ['sales', 'purchases'], true) ? $reports->daily($query) : null,
            'summary' => $reports->summary($query, $report), 'columns' => $reports->columns($report),
            'rows' => $query->paginate(25)->withQueryString()->through($reports->values(...)),
        ]);
    }
}
