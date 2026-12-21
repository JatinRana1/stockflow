<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $request->validate(['days' => 'sometimes|integer|in:7,30,90']);
        $days = $request->integer('days', 7);
        $today = today(config('app.timezone'));
        $end = $today->toDateString();
        $start = $today->copy()->subDays($days - 1);
        $admin = $request->user()->isAdmin();
        $types = $admin ? ['sale', 'purchase'] : ['sale'];
        $stats = Product::selectRaw('COUNT(*) AS active, COALESCE(SUM(stock),0) AS units, COUNT(IF(stock <= reorder_point,1,NULL)) AS low_count, COUNT(IF(stock=0,1,NULL)) AS empty_count')
            ->when($admin, fn ($query) => $query->selectRaw('COALESCE(SUM(stock * sale_price),0.00) AS estimate'))->first();

        $series = [];
        foreach ($types as $type) {
            $totals = InventoryTransaction::where('type', $type)->whereBetween('document_date', [$start->toDateString(), $end])
                ->groupBy('document_date')->selectRaw('document_date, SUM(total) AS amount')->toBase()->pluck('amount', 'document_date');
            for ($i = 0; $i < $days; $i++) {
                $date = $start->copy()->addDays($i)->toDateString();
                $series[$type][$date] = $totals[$date] ?? '0.00';
            }
        }
        $range = ['from' => $end, 'to' => $end];
        $cards = [
            ['Active products', $stats->active, 'package', route('products.index')],
            ["Today's sales", '₹'.$series['sale'][$end], 'receipt', route('sales.index', $range)],
            ['Low-stock products', $stats->low_count, 'triangle-alert', route('products.index', ['stock_status' => 'low'])],
            ['Out of stock', $stats->empty_count, 'tags', route('products.index', ['stock_status' => 'out'])],
            ['Active customers', Customer::count(), 'users', route('customers.index')],
        ];
        if ($admin) {
            $cards[] = ["Today's purchases", '₹'.$series['purchase'][$end], 'shopping-cart', route('purchases.index', $range)];
            $cards[] = ['Active suppliers', Supplier::count(), 'truck', route('suppliers.index')];
            $cards[] = ['Estimated retail value', '₹'.$stats->estimate, 'indian-rupee', route('products.index')];
        }
        $top = StockMovement::join('inventory_transactions as t', 't.id', '=', 'inventory_transaction_id')
            ->where('t.type', 'sale')->whereBetween('t.document_date', [$start->toDateString(), $end])
            ->groupBy('product_id', 'sku')->selectRaw('sku, MAX(product_name) AS name, -SUM(quantity_delta) AS units')
            ->orderByDesc('units')->orderBy('sku')->limit(8)->get();
        $distribution = Product::join('categories', 'categories.id', '=', 'products.category_id')
            ->where('stock', '>', 0)->groupBy('categories.name')->selectRaw('categories.name, SUM(stock) AS units')
            ->orderByDesc('units')->orderBy('categories.name')->limit(8)->toBase()->pluck('units', 'name');
        $remaining = $stats->units - $distribution->sum();
        if ($remaining > 0) {
            $label = 'Other categories';
            while ($distribution->has($label)) {
                $label .= ' (grouped)';
            }
            $distribution->put($label, $remaining);
        }

        $charts = [
            ['Sales trend · INR', 'line', ['Sales' => $series['sale']]],
        ];
        if ($admin) {
            $charts[] = ['Purchases vs sales · INR', 'bar', ['Purchases' => $series['purchase'], 'Sales' => $series['sale']]];
        }
        $charts[] = ['Inventory by category · units now', 'doughnut', ['Units' => $distribution->all()]];
        $charts[] = ['Top sellers · units sold', 'horizontal', ['Units' => $top->mapWithKeys(fn ($item) => [$item->sku.' · '.$item->name => $item->units])->all()]];

        return view('dashboard', [
            'cards' => $cards, 'days' => $days, 'charts' => $charts,
            'alerts' => Product::whereColumn('stock', '<=', 'reorder_point')->orderBy('stock')->orderBy('id')->limit(5)->get(),
            'recent' => InventoryTransaction::whereIn('type', $types)->latest('id')->limit(5)->get(['id', 'type', 'document_date', 'total']),
            'movements' => StockMovement::history()->limit(5)->get(),
        ]);
    }
}
