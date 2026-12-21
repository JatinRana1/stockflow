<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $report = $this->route('report', 'sales');
        $rules = [
            'search' => 'nullable|string|max:160',
            'product_id' => 'nullable|integer|min:1',
            'category_id' => 'nullable|integer|min:1',
        ];
        if (in_array($report, ['inventory', 'low-stock'], true)) {
            $rules['stock_status'] = 'nullable|in:available,low,out';
        } else {
            $rules['from'] = 'nullable|date_format:Y-m-d';
            $rules['to'] = ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])];
            if ($report === 'movements') {
                $rules['type'] = 'nullable|in:sale,purchase';
            } else {
                $rules[$report === 'sales' ? 'customer_id' : 'supplier_id'] = 'nullable|integer|min:1';
            }
        }

        return $rules;
    }
}
