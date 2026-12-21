<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const REPORTS = ['sales' => 'Sales', 'purchases' => 'Purchases', 'inventory' => 'Current inventory', 'low-stock' => 'Low stock', 'movements' => 'Stock movements'];

    public function columns(string $report): array
    {
        return match ($report) {
            'inventory','low-stock' => ['SKU', 'Product', 'Category', 'Units', 'Threshold', 'Price (INR)', 'Estimated retail value (INR)'],
            'movements' => ['Reference', 'Date', 'Type', 'SKU', 'Product', 'Before', 'Change', 'After', 'Created by'],
            default => ['Reference', 'Date', $report === 'sales' ? 'Customer' : 'Supplier', 'Units', 'Amount (INR)'],
        };
    }

    public function query(string $report, array $filters): Builder
    {
        $inventory = in_array($report, ['inventory', 'low-stock'], true);
        $query = DB::table('products as p')->join('categories as c', 'c.id', '=', 'p.category_id');
        if (isset($filters['product_id'])) {
            $query->where('p.id', $filters['product_id']);
        }
        if (isset($filters['category_id'])) {
            $query->where('p.category_id', $filters['category_id']);
        }
        if ($inventory) {
            $query->whereNull('p.archived_at');
            if ($report === 'low-stock' || ($filters['stock_status'] ?? null) === 'low') {
                $query->whereColumn('p.stock', '<=', 'p.reorder_point');
            }
            match ($filters['stock_status'] ?? null) {
                'out' => $query->where('p.stock', 0),
                'available' => $query->where('p.stock', '>', 0),
                default => null,
            };
            if (isset($filters['search'])) {
                $query->whereAny(['p.name', 'p.sku', 'c.name'], 'like', '%'.$filters['search'].'%');
            }

            return $query->selectRaw('p.sku,p.name,c.name AS category,p.stock AS units,p.reorder_point,p.sale_price,p.stock*p.sale_price AS amount')
                ->orderBy('p.name')->orderBy('p.id');
        }

        $query->join('stock_movements as m', 'm.product_id', '=', 'p.id')
            ->join('inventory_transactions as t', 't.id', '=', 'm.inventory_transaction_id');
        if (isset($filters['from'])) {
            $query->where('t.document_date', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where('t.document_date', '<=', $filters['to']);
        }
        $movement = $report === 'movements';
        $searchFields = ['m.sku', 'm.product_name'];
        if ($movement) {
            $query->join('users as u', 'u.id', '=', 't.user_id');
            if (isset($filters['type'])) {
                $query->where('t.type', $filters['type']);
            }
        } else {
            $party = $report === 'sales' ? 'customer' : 'supplier';
            $query->where('t.type', $report === 'sales' ? 'sale' : 'purchase')
                ->leftJoin($party.'s as party', 'party.id', '=', 't.'.$party.'_id');
            $searchFields[] = 'party.name';
            if (isset($filters[$party.'_id'])) {
                $query->where('t.'.$party.'_id', $filters[$party.'_id']);
            }
        }
        if (isset($filters['search'])) {
            $term = $filters['search'];
            $query->where(function (Builder $search) use ($term, $searchFields): void {
                $search->whereAny($searchFields, 'like', '%'.$term.'%');
                if ($id = InventoryTransaction::referenceId($term)) {
                    $search->orWhere('t.id', $id);
                }
            });
        }
        $query->select(['t.id as reference', 't.document_date']);
        if ($movement) {
            return $query->addSelect(['t.type', 'm.sku', 'm.product_name', 'm.balance_before', 'm.quantity_delta as units', 'm.balance_after', 'u.name'])
                ->orderByDesc('m.id');
        }

        return $query->selectRaw("COALESCE(party.name,'Walk-in') AS contact, SUM(ABS(m.quantity_delta)) AS units, SUM(ABS(m.quantity_delta)*m.unit_price) AS amount")
            ->groupBy('t.id', 't.document_date', 'party.name')->orderByDesc('t.document_date')->orderByDesc('t.id');
    }

    public function daily(Builder $query): LengthAwarePaginator
    {
        return DB::query()->fromSub((clone $query)->reorder(), 'documents')
            ->selectRaw('document_date, COUNT(*) AS documents, SUM(units) AS units, SUM(amount) AS amount')
            ->groupBy('document_date')->orderByDesc('document_date')
            ->paginate(7, ['*'], 'day_page')->withQueryString();
    }

    public function summary(Builder $query, string $report): array
    {
        $totals = DB::query()->fromSub((clone $query)->reorder(), 'results')
            ->selectRaw('COUNT(*) AS records, COALESCE(SUM(units),0) AS units');
        if ($report === 'movements') {
            $row = $totals->first();

            return ['Movements' => $row->records, 'Net units' => $row->units];
        }
        $row = $totals->selectRaw('COALESCE(SUM(amount),0.00) AS amount')->first();
        $inventory = in_array($report, ['inventory', 'low-stock'], true);

        return [$inventory ? 'Products' : 'Documents' => $row->records, 'Units' => $row->units, $inventory ? 'Estimated retail value' : 'Total' => '₹'.$row->amount];
    }

    public function values(object $row): array
    {
        $values = (array) $row;
        if (isset($values['reference'])) {
            $values['reference'] = sprintf('INV-%08d', $values['reference']);
        }

        return array_values($values);
    }
}
