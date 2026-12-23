<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockTransferReceiveRequest extends FormRequest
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
            'id'                            => 'required|exists:stock_transfers,id',
            'items'                         => 'required|array',
            'items.*.received_quantity'     => 'required|numeric|min:0',
            'items.*.variance_reason'       => 'nullable|string|max:30',
            'items.*.variance_notes'        => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'id.required'                        => __('messages.required'),
            'id.exists'                          => __('messages.not value'),
            'items.required'                     => __('messages.required'),
            'items.array'                        => __('messages.required'),
            'items.*.received_quantity.required' => __('messages.required'),
            'items.*.received_quantity.numeric'  => __('messages.numeric'),
            'items.*.received_quantity.min'      => __('messages.numeric'),
            'items.*.variance_reason.string'     => __('messages.string'),
            'items.*.variance_reason.max'        => __('messages.max'),
            'items.*.variance_notes.string'      => __('messages.string'),
            'items.*.variance_notes.max'         => __('messages.max'),
        ];
    }
}
