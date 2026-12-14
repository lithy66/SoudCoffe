<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseOrderReceiveRequest extends FormRequest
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
        return [
            'id'                   => 'required|exists:purchase_orders,id',
            'received_date'        => 'required|date|before_or_equal:today',
            'items'                => 'required|array',
            'items.*.quantity'     => 'nullable|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:50',
            'items.*.expiry_date'  => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        $number = __('messages.numeric');
        $date   = __('messages.insert true value');

        return [
            'id.required'                  => __('messages.required'),
            'id.exists'                    => __('messages.not value'),
            'received_date.required'       => __('messages.required'),
            'received_date.date'           => $date,
            'received_date.before_or_equal' => __('admin/receive.received_future'),
            'items.required'               => __('admin/receive.nothing_to_receive'),
            'items.array'                  => __('admin/receive.nothing_to_receive'),
            'items.*.quantity.numeric'     => $number,
            'items.*.quantity.min'         => $number,
            'items.*.batch_number.string'  => __('messages.string'),
            'items.*.batch_number.max'     => __('messages.max'),
            'items.*.expiry_date.date'     => $date,
        ];
    }
}
