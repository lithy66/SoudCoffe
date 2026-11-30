<?php

namespace App\Http\Requests;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;

class PurchaseOrderRequest extends FormRequest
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
        $data['order_date'] = 'required|date|after_or_equal:today';
        if ($this->routeIs('admin.purchaseOrder.update')) {
            $current = PurchaseOrder::find($this->input('id'));

            if ($current && $current->order_date->format('Y-m-d') === $this->input('order_date')) {
                $data['order_date'] = 'required|date';
            }
        }
        $data = [
            'supplier_id'    => 'required|numeric',
            'warehouse_id'      => 'required|numeric',
//            'order_date'     => 'required|date|after_or_equal:today',
            'expected_date'  => 'nullable|date|after_or_equal:order_date',
            'currency'       => 'nullable|alpha|max:5',
            'tax_percent'    => 'nullable|numeric|min:0|max:100',
            'discount_percent' => 'nullable|numeric|min:0|max:100',

            'items'                    => 'required|array|min:1',
            'items.*.material_id'            => 'required|numeric|distinct',
            'items.*.notes'            => 'nullable|string|max:500',
            'items.*.ordered_quantity'            => 'required|numeric|gt:0',
            'items.*.unit_cost'        => 'required|numeric|min:0',
        ];

//        if ($this->routeIs('admin.purchaseOrder.update')) {
//            $rules['id'] = 'required|exists:purchase_orders,id';
//        }

        return $data;
    }

    public function messages()
    {
        $required = __('messages.required');
        $number   = __('messages.numeric');
        $date     = __('messages.insert true value');
        $percent  = __('messages.percent_range');
        $max      = __('messages.max');

        return [
           'supplier_id.required' => $required,
           'supplier_id.numeric' => $number,
           'warehouse_id.required' => $required,
           'warehouse_id.numeric' => $number,
           'items.*.material_id.required' => $required,
           'items.*.material_id.numeric' => $number,
            'items.*.material_id.distinct' => __('messages.duplicate_material'),
           'order_date.required'  => $required,
           'order_date.date'  => $date,
           'order_date.after_or_equal'  => __('messages.expected_after'),
           'expected_date.date'  => $date,
           'expected_date.after_or_equal'  => __('messages.expected_after'),
           'currency.alpha'  => __('messages.string'),
           'currency.max'  => $max,
           'tax_percent.numeric'  => $number,
           'tax_percent.min'  => $percent,
           'tax_percent.max'  => $percent,
           'discount_percent.numeric'  => $number,
           'discount_percent.min'  => $percent,
           'discount_percent.max'  => $percent,
           'items.required' => $required,
           'items.array' => $required,
           'items.min' => __('messages.items_required'),
           'items.*.notes.string'  => __('messages.string'),
           'items.*.notes.max'  => $max,
           'items.*.ordered_quantity.numeric'  => $number,
           'items.*.ordered_quantity.required'  => $required,
           'items.*.ordered_quantity.gt'  => __('messages.quantity_gt'),
           'items.*.unit_cost.required'   => $required,
           'items.*.unit_cost.numeric'   => $number,
           'items.*.unit_cost.min'   => __('messages.cost_min'),
        ];
    }
}
