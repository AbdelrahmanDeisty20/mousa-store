<?php

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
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
            'order_id' => ['required_without:order_number', 'nullable', 'integer', 'exists:orders,id'],
            'order_number' => ['required_without:order_id', 'nullable', 'string', 'exists:orders,order_number'],
            'phone' => ['nullable', 'string', 'max:50'],
            'user_phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required_without' => 'Order id is required',
            'order_id.exists'   => 'Order not found',
            'order_number.exists' => 'Order not found',
        ];
    }
}