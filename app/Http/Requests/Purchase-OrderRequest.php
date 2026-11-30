<?php

namespace App\Http\Requests;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;

class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // الحماية الفعلية في الراوت (permission:create-purchase-order)
        return true;
    }

    private const NOTES_MAX = 500;

    public function rules(): array
    {
        // تاريخ الطلب: اليوم أو بعده. وفي التعديل لو التاريخ ما اتغيّرش نسيبه (أمر مسودة قديم)
        $orderDate = 'required|date|after_or_equal:today';

        if ($this->routeIs('admin.purchaseOrder.update')) {
            $current = PurchaseOrder::find($this->input('id'));

            if ($current && $current->order_date?->format('Y-m-d') === $this->input('order_date')) {
                $orderDate = 'required|date';
            }
        }

        $rules = [
            'supplier_id'     => 'required|exists:suppliers,id',
            'warehouse_id'    => 'required|exists:warehouses,id',
            'order_date'      => $orderDate,
            'expected_date'   => 'nullable|date|after_or_equal:order_date',
            'currency'        => 'nullable|string|max:5',
            'tax_percent'      => 'nullable|numeric|min:0|max:100',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'notes'           => 'nullable|string|max:' . self::NOTES_MAX,

            'items'                    => 'required|array|min:1',
            'items.*.material_id'      => 'required|distinct|exists:materials,id',
            'items.*.ordered_quantity' => 'required|numeric|gt:0',
            'items.*.unit_cost'        => 'required|numeric|min:0',
            'items.*.notes'            => 'nullable|string|max:' . self::NOTES_MAX,
        ];

        // في التعديل الـ id بييجي من hidden input (زي باقي الصفحات)
        if ($this->routeIs('admin.purchaseOrder.update')) {
            $rules['id'] = 'required|exists:purchase_orders,id';
        }

        return $rules;
    }

    /**
     * رسائل الأخطاء: بتستخدم مفاتيح messages.php الموجودة عندك،
     * والناقص منها في admin/purchase_order.php.
     * (من غيرها لارافل بيرجع لـ lang/ar/validation.php وهو عندك بالإنجليزي)
     */
    public function messages(): array
    {
        $required = __('messages.required');
        $notFound = __('messages.not value');
        $number   = __('messages.numeric');
        $date     = __('messages.insert true value');
        $percent  = __('messages.percent_range');


        return [
            'supplier_id.required'  => $required,
            'supplier_id.exists'    => $notFound,
            'warehouse_id.required' => $required,
            'warehouse_id.exists'   => $notFound,

            'order_date.required'          => $required,
            'order_date.date'              => $date,
            'expected_date.date'           => $date,
            'order_date.date.after_or_equal' => __('messages.expected_after'),
            'expected_date.after_or_equal' => __('messages.expected_after'),

            'currency.string' => __('messages.string'),
            'currency.max' => __('messages.max'),
            'notes.max'    => __('messages.max'),

            'discount_percent.numeric' => $number,
            'discount_percent.min'     => $percent,
            'discount_percent.max'     => $percent,
            'tax_percent.numeric'      => $number,
            'tax_percent.min'          => $percent,
            'tax_percent.max'          => $percent,

            'items.required' => __('messages.items_required'),
            'items.array'    => __('messages.items_required'),
            'items.min'      => __('messages.items_required'),

            'items.*.material_id.required' => __('messages.item_required'),
            'items.*.material_id.exists'   => $notFound,
            'items.*.material_id.distinct' => __('messages.duplicate_material'),

            'items.*.ordered_quantity.required' => $required,
            'items.*.ordered_quantity.numeric'  => $number,
            'items.*.ordered_quantity.gt'       => __('messages.quantity_gt'),

            'items.*.unit_cost.required' => $required,
            'items.*.unit_cost.numeric'  => $number,
            'items.*.unit_cost.min'      => __('messages.cost_min'),
            'items.*.notes.max'          => __('messages.max'),
        ];
    }

    public function attributes(): array
    {
        return [
            'supplier_id'              => __('admin/sidebar.suppliers'),
            'warehouse_id'             => __('admin/sidebar.warehouse'),
            'order_date'               => __('admin/body.order_date'),
            'expected_date'            => __('admin/body.expected_date'),
            'currency'                 => __('admin/body.currency'),
            'tax_percent'              => __('admin/body.tax_percent'),
            'discount_percent'         => __('admin/body.discount'),
            'notes'                    => __('admin/body.notes'),
            'items'                    => __('admin/sidebar.items'),
            'items.*.material_id'      => __('admin/sidebar.materials'),
            'items.*.ordered_quantity' => __('admin/body.Quantity'),
            'items.*.unit_cost'        => __('admin/body.cost_unit'),
        ];
    }
}
