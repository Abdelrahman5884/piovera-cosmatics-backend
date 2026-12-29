<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Domain\Enums\PaymentMethod;
use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class AddOrderItemsRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'min:10', 'max:32'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.is_bundle' => ['nullable', 'boolean'],

            'payment' => ['required', 'array'],
            'payment.method' => ['required', Rule::in(PaymentMethod::values())],
            'payment.sender_identifier' => ['required', 'string', 'min:4', 'max:180'],
            'payment.receipt_image' => ['required_without_all:receipt_file,payment.receipt_file', 'nullable', 'string'],
            'payment.receipt_name' => ['nullable', 'string', 'max:255'],
            'payment.receipt_file' => ['nullable', 'image', 'max:5120'],
            'receipt_file' => ['nullable', 'image', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'يرجى التحقق برقم الموبايل المسجّل في الطلب',
            'items.required' => 'يرجى اختيار منتج واحد على الأقل لإضافته للطلب',
            'items.min' => 'يرجى اختيار منتج واحد على الأقل لإضافته للطلب',
            'payment.method.required' => 'يرجى اختيار طريقة الدفع',
            'payment.sender_identifier.required' => 'يرجى كتابة حساب InstaPay أو رقم المحفظة المحوّل منها',
            'payment.receipt_image.required_without_all' => 'إرفاق صورة إيصال التحويل الجديد مطلوب لتأكيد الإضافة',
        ];
    }
}
