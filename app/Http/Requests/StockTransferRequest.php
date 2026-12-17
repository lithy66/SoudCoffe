<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockTransferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'from_warehouse_id' => 'required|numeric|exists:warehouses,id',
            'destination'       => ['required', 'string', 'regex:/^[wb]:\d+$/'],
            'notes'             => 'nullable|string|max:500',

            'items'                      => 'required|array|min:1',
            'items.*.material_id'        => 'required|numeric|distinct|exists:materials,id',
            'items.*.requested_quantity' => 'required|numeric|gt:0',
            'items.*.notes'              => 'nullable|string|max:500',
        ];

        if ($this->routeIs('admin.stockTransfer.update')) {
            $rules['id'] = 'required|exists:stock_transfers,id';
        }

        return $rules;
    }

    public function messages(): array
    {
        $required = __('messages.required');
        $notFound = __('messages.not value');
        $number   = __('messages.numeric');

        return [
            'from_warehouse_id.required' => $required,
            'from_warehouse_id.numeric'  => $number,
            'from_warehouse_id.exists'   => $notFound,
            'destination.required'       => $required,
            'destination.regex'          => $notFound,
            'notes.max'                  => __('messages.max'),

            'items.required' => __('messages.items_required'),
            'items.array'    => __('messages.items_required'),
            'items.min'      => __('messages.items_required'),

            'items.*.material_id.required' => $required,
            'items.*.material_id.numeric'  => $number,
            'items.*.material_id.exists'   => $notFound,
            'items.*.material_id.distinct' => __('messages.duplicate_material'),

            'items.*.requested_quantity.required' => $required,
            'items.*.requested_quantity.numeric'  => $number,
            'items.*.requested_quantity.gt'       => __('messages.quantity_gt'),
            'items.*.notes.max'                   => __('messages.max'),
        ];
    }
}
