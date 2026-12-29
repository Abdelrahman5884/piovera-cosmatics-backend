<?php

namespace App\Services\Settings;

use App\Domain\Enums\ActivityEntity;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Settings\PaymentSettingsDTO;
use App\DTOs\Settings\ShippingSettingsDTO;
use App\Repositories\Contracts\BundleRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\FaqRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\Contracts\SettingRepositoryInterface;
use App\Repositories\Contracts\ShippingZoneRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StoreSettingsService
{
    public function __construct(
        private readonly SettingRepositoryInterface $settings,
        private readonly ShippingZoneRepositoryInterface $shippingZones,
        private readonly CategoryRepositoryInterface $categories,
        private readonly ProductRepositoryInterface $products,
        private readonly BundleRepositoryInterface $bundles,
        private readonly ReviewRepositoryInterface $reviews,
        private readonly FaqRepositoryInterface $faqs,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getGiftBoxSettings(): array
    {
        $min = max(1, min(90, (int) $this->settings->getValue('gift_box_min_percent', 10)));
        $max = max($min, min(90, (int) $this->settings->getValue('gift_box_max_percent', 25)));
        $fixed = max(1, min(90, (int) $this->settings->getValue('gift_box_fixed_percent', 15)));
        $mode = (string) $this->settings->getValue('gift_box_mode', 'range');

        return [
            'enabled' => (bool) $this->settings->getValue('gift_box_enabled', true),
            'mode' => in_array($mode, ['range', 'fixed'], true) ? $mode : 'range',
            'minPercent' => $min,
            'maxPercent' => $max,
            'fixedPercent' => $fixed,
            'offerDurationMinutes' => max(1, (int) $this->settings->getValue('gift_box_offer_duration_minutes', 20)),
            'couponValidityMinutes' => max(1, (int) $this->settings->getValue('gift_box_coupon_validity_minutes', 30)),
            'minOrder' => max(0.0, (float) $this->settings->getValue('gift_box_min_order', 0)),
            'updatedAt' => (string) $this->settings->getValue('gift_box_updated_at', ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(bool $onlyActiveZones = false): array
    {
        $zones = $this->shippingZones->allOrdered($onlyActiveZones);

        $legacyHandle = 'piovera.cosmatics@instapay';
        $legacyLink = 'https://ipn.eg/S/piovera.cosmatics/instapay';
        $legacyNumber = '01028491560';

        $rawHandle = (string) $this->settings->getValue('instapay_handle', '');
        $rawNumber = (string) $this->settings->getValue('instapay_number', '');
        $rawLink = (string) $this->settings->getValue('instapay_link', '');

        $isLegacyInstaPay = $rawHandle === '' || $rawHandle === $legacyHandle;
        $instaPayHandle = $isLegacyInstaPay ? 'mon33em2025@instapay' : $rawHandle;
        $instaPayLink = ($rawLink === $legacyLink || ($isLegacyInstaPay && $rawLink === ''))
            ? 'https://ipn.eg/S/mon33em2025/instapay/5gD3sZ'
            : $rawLink;
        $instaPayNumber = ($isLegacyInstaPay && $rawNumber === $legacyNumber) ? '' : $rawNumber;

        return [
            'freeShippingThreshold' => (float) $this->settings->getValue('free_shipping_threshold', 1200),
            'payment' => [
                'vodafoneCashNumber' => (string) $this->settings->getValue('vodafone_cash_number', ''),
                'vodafoneCashName' => (string) $this->settings->getValue('vodafone_cash_name', ''),
                'instaPayHandle' => $instaPayHandle,
                'instaPayNumber' => $instaPayNumber,
                'instaPayName' => (string) $this->settings->getValue('instapay_name', ''),
                'instaPayLink' => $instaPayLink,
            ],
            'giftBox' => $this->getGiftBoxSettings(),
            'shippingZones' => $zones->map(static fn ($zone): array => [
                'id' => $zone->code,
                'numericId' => $zone->id,
                'code' => $zone->code,
                'name' => $zone->name,
                'fee' => (float) $zone->fee,
                'isActive' => (bool) $zone->is_active,
            ])->values()->all(),
        ];
    }

    /**
     * Aggregate payload for bootstrapping the public storefront in a single HTTP round-trip.
     *
     * @return array<string, mixed>
     */
    public function getStorefrontBootstrap(): array
    {
        return [
            'categories' => $this->categories->allOrdered(onlyVisible: true, withCounts: true),
            'products' => $this->products->filter([], onlyApproved: true),
            'bundles' => $this->bundles->allOrdered(onlyActive: true),
            'reviews' => $this->reviews->list(onlyApproved: true),
            'faqs' => $this->faqs->allOrdered(onlyActive: true),
            'settings' => $this->getSettings(onlyActiveZones: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function updatePaymentSettings(PaymentSettingsDTO $dto): array
    {
        return DB::transaction(function () use ($dto): array {
            $oldVf = (string) $this->settings->getValue('vodafone_cash_number', '');
            $oldIp = (string) $this->settings->getValue('instapay_handle', '');

            $this->settings->setValue('payment', 'vodafone_cash_number', $dto->vodafoneCashNumber);
            $this->settings->setValue('payment', 'vodafone_cash_name', $dto->vodafoneCashName);
            $this->settings->setValue('payment', 'instapay_handle', $dto->instaPayHandle);
            $this->settings->setValue('payment', 'instapay_number', $dto->instaPayNumber);
            $this->settings->setValue('payment', 'instapay_name', $dto->instaPayName);
            $this->settings->setValue('payment', 'instapay_link', $dto->instaPayLink);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::PAYMENT,
                action: 'تحديث بيانات الدفع',
                summary: 'تم تعديل أرقام أو بيانات التحويل (Vodafone Cash / InstaPay)',
                oldValue: sprintf('VF: %s | IP: %s', $oldVf, $oldIp),
                newValue: sprintf('VF: %s | IP: %s', $dto->vodafoneCashNumber, $dto->instaPayHandle),
            ));

            return $this->getSettings();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function updateShippingSettings(ShippingSettingsDTO $dto): array
    {
        return DB::transaction(function () use ($dto): array {
            $oldThreshold = (float) $this->settings->getValue('free_shipping_threshold', 1200);

            $this->settings->setValue('shipping', 'free_shipping_threshold', $dto->freeShippingThreshold, 'float');

            foreach ($dto->zones as $index => $zoneInput) {
                $identifier = $zoneInput['id'] ?? $zoneInput['code'] ?? $zoneInput['name'] ?? null;
                $existing = $identifier !== null ? $this->shippingZones->findByIdentifierOrName($identifier) : null;

                if ($existing) {
                    $this->shippingZones->update($existing, [
                        'name' => $zoneInput['name'] ?: $existing->name,
                        'fee' => $zoneInput['fee'],
                        'is_active' => $zoneInput['is_active'] ?? $existing->is_active,
                    ]);
                } elseif (! empty($zoneInput['name'])) {
                    $this->shippingZones->create([
                        'code' => $zoneInput['code'] ?: 'gov-'.Str::lower(Str::random(6)),
                        'name' => $zoneInput['name'],
                        'fee' => $zoneInput['fee'],
                        'is_active' => $zoneInput['is_active'] ?? true,
                        'sort_order' => $index + 1,
                    ]);
                }
            }

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::SHIPPING,
                action: 'تحديث أسعار الشحن',
                summary: 'تم تحديث تعريفة الشحن والحد الأدنى للشحن المجاني',
                oldValue: sprintf('شحن مجاني فوق %s ج.م', $oldThreshold),
                newValue: sprintf('شحن مجاني فوق %s ج.م', $dto->freeShippingThreshold),
            ));

            return $this->getSettings();
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateGiftBoxSettings(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $old = $this->getGiftBoxSettings();

            $enabled = (bool) ($data['enabled'] ?? true);
            $mode = ($data['mode'] ?? 'range') === 'fixed' ? 'fixed' : 'range';
            $minPercent = max(1, min(90, (int) ($data['min_percent'] ?? 10)));
            $maxPercent = max($minPercent, min(90, (int) ($data['max_percent'] ?? 25)));
            $fixedPercent = max(1, min(90, (int) ($data['fixed_percent'] ?? 15)));
            $offerDurationMinutes = max(1, min(10080, (int) ($data['offer_duration_minutes'] ?? 20)));
            $couponValidityMinutes = max(1, min(10080, (int) ($data['coupon_validity_minutes'] ?? 30)));
            $minOrder = max(0.0, (float) ($data['min_order'] ?? 0));

            $this->settings->setValue('gift_box', 'gift_box_enabled', $enabled ? '1' : '0', 'boolean');
            $this->settings->setValue('gift_box', 'gift_box_mode', $mode, 'string');
            $this->settings->setValue('gift_box', 'gift_box_min_percent', (string) $minPercent, 'integer');
            $this->settings->setValue('gift_box', 'gift_box_max_percent', (string) $maxPercent, 'integer');
            $this->settings->setValue('gift_box', 'gift_box_fixed_percent', (string) $fixedPercent, 'integer');
            $this->settings->setValue('gift_box', 'gift_box_offer_duration_minutes', (string) $offerDurationMinutes, 'integer');
            $this->settings->setValue('gift_box', 'gift_box_coupon_validity_minutes', (string) $couponValidityMinutes, 'integer');
            $this->settings->setValue('gift_box', 'gift_box_min_order', (string) $minOrder, 'float');
            $this->settings->setValue('gift_box', 'gift_box_updated_at', now()->toISOString(), 'string');

            $oldLabel = $old['mode'] === 'fixed'
                ? "{$old['fixedPercent']}%"
                : "{$old['minPercent']}% – {$old['maxPercent']}%";
            $newLabel = $mode === 'fixed'
                ? "{$fixedPercent}%"
                : "{$minPercent}% – {$maxPercent}%";

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::COUPON,
                action: 'تحديث صندوق الهدايا',
                summary: sprintf(
                    'تعديل إعدادات صندوق الهدايا (%s — العرض %d د / الصلاحية %d د)',
                    $enabled ? 'مفعّل' : 'موقوف',
                    $offerDurationMinutes,
                    $couponValidityMinutes
                ),
                oldValue: $oldLabel,
                newValue: $newLabel,
            ));

            return $this->getSettings();
        });
    }
}
