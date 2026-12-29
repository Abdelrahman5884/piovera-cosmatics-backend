<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Domain\Enums\PaymentMethod;
use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends BaseApiRequest
{
    private const EGYPT_PHONE_REGEX = '/^01[0125]\d{8}$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer' => ['required', 'array'],
            'customer.full_name' => ['required', 'string', 'min:3', 'max:180'],
            'customer.phone' => ['required', 'string', 'regex:'.self::EGYPT_PHONE_REGEX],
            'customer.backup_phone' => ['nullable', 'string', 'regex:'.self::EGYPT_PHONE_REGEX],
            'customer.governorate' => ['required', 'string', 'min:2', 'max:120'],
            'customer.city' => ['required', 'string', 'min:2', 'max:150'],
            'customer.address' => ['required', 'string', 'min:8', 'max:1000'],
            'customer.notes' => ['nullable', 'string', 'max:1000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.is_bundle' => ['nullable', 'boolean'],

            'coupon_code' => ['nullable', 'string', 'max:64'],

            'payment' => ['required', 'array'],
            'payment.method' => ['required', Rule::in(PaymentMethod::values())],
            'payment.sender_identifier' => ['required', 'string', 'min:4', 'max:180'],
            'payment.receipt_image' => ['required_without_all:receipt_file,payment.receipt_file', 'nullable', 'string'],
            'payment.receipt_name' => ['nullable', 'string', 'max:255'],
            'payment.receipt_file' => ['nullable', 'image', 'max:5120'],
            'receipt_file' => ['nullable', 'image', 'max:5120'],

            'review' => ['nullable', 'array'],
            'review.text' => ['nullable', 'string', 'max:2000'],
            'review.comment' => ['nullable', 'string', 'max:2000'],
            'review.rating' => ['nullable', 'integer', 'min:1', 'max:5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer.full_name.required' => 'يرجى كتابة الاسم الثلاثي بشكل صحيح',
            'customer.full_name.min' => 'يرجى كتابة الاسم الثلاثي بشكل صحيح',
            'customer.phone.required' => 'رقم الموبايل الأساسي مطلوب',
            'customer.phone.regex' => 'أدخلي رقم موبايل مصري صحيح (11 رقم يبدأ بـ 01)',
            'customer.backup_phone.regex' => 'رقم الهاتف الاحتياطي يجب أن يكون 11 رقم يبدأ بـ 01',
            'customer.governorate.required' => 'يرجى اختيار المحافظة',
            'customer.city.required' => 'يرجى كتابة المدينة أو المنطقة',
            'customer.address.required' => 'يرجى كتابة العنوان التفصيلي لتسهيل التوصيل',
            'customer.address.min' => 'يرجى كتابة العنوان التفصيلي لتسهيل التوصيل',
            'items.required' => 'سلة الطلب فارغة، يرجى إضافة منتج واحد على الأقل',
            'items.min' => 'سلة الطلب فارغة، يرجى إضافة منتج واحد على الأقل',
            'payment.method.required' => 'يرجى اختيار طريقة الدفع',
            'payment.sender_identifier.required' => 'يرجى كتابة حساب InstaPay أو رقم المحفظة المحوّل منها',
            'payment.receipt_image.required_without_all' => 'إرفاق صورة إيصال التحويل مطلوب لتأكيد الطلب',
        ];
    }
}
