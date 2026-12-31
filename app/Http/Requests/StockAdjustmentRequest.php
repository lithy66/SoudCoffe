<?php

namespace App\Http\Requests;

use App\Models\StockAdjustment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'warehouse_id' => 'required|numeric|exists:warehouses,id',
            'type'         => ['required', Rule::in(StockAdjustment::TYPES)],
            'notes'        => 'required|string|max:500',

            'items'                => 'required|array|min:1',
            'items.*.material_id'  => 'required|numeric|exists:materials,id',
            'items.*.direction'    => 'required|in:increase,decrease',
            'items.*.batch_id'     => 'nullable|numeric|exists:stock_batches,id',
            'items.*.quantity'     => 'required|numeric|gt:0',
        ];

        if ($this->routeIs('admin.stockAdjustment.update')) {
            $rules['id'] = 'required|exists:stock_adjustments,id';
        }

        return $rules;
    }

    public function messages(): array
    {
        $required = __('messages.required');
        $notFound = __('messages.not value');
        $number   = __('messages.numeric');

        return [
            'warehouse_id.required' => $required,
            'warehouse_id.numeric'  => $number,
            'warehouse_id.exists'   => $notFound,
            'type.required'         => $required,
            'type.in'               => $notFound,
            'notes.required'        => $required,
            'notes.string'          => __('messages.string'),
            'notes.max'             => __('messages.max'),

            'items.required' => __('messages.items_required'),
            'items.array'    => __('messages.items_required'),
            'items.min'      => __('messages.items_required'),

            'items.*.material_id.required' => $required,
            'items.*.material_id.numeric'  => $number,
            'items.*.material_id.exists'   => $notFound,
            'items.*.direction.required'   => $required,
            'items.*.direction.in'         => $notFound,
            'items.*.batch_id.numeric'     => $number,
            'items.*.batch_id.exists'      => $notFound,
            'items.*.quantity.required'    => $required,
            'items.*.quantity.numeric'     => $number,
            'items.*.quantity.gt'          => __('messages.quantity_gt'),
        ];
    }
}
