<?php

namespace App\Services\Catalog;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Catalog\BundleDTO;
use App\Models\Bundle;
use App\Repositories\Contracts\BundleRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use App\Services\Media\MediaStorageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BundleService
{
    public function __construct(
        private readonly BundleRepositoryInterface $bundles,
        private readonly ProductRepositoryInterface $products,
        private readonly MediaStorageService $mediaStorage,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @return Collection<int, Bundle>
     */
    public function list(bool $onlyActive = false): Collection
    {
        return $this->bundles->allOrdered($onlyActive);
    }

    public function findOrFail(int|string $identifier, bool $onlyActive = false): Bundle
    {
        $bundle = $this->bundles->findByIdentifier($identifier);
        if (! $bundle || ($onlyActive && ! $bundle->is_active)) {
            throw new ResourceNotFoundException('الباقة المطلوبة غير موجودة');
        }

        return $bundle;
    }

    public function create(BundleDTO $dto): Bundle
    {
        return DB::transaction(function () use ($dto): Bundle {
            $imagePath = '/images/gosmooth-collection.jpg';
            if ($dto->imageFile || ($dto->image !== null && $dto->image !== '')) {
                $stored = $this->mediaStorage->storeImage($dto->imageFile, $dto->image, 'bundles');
                $imagePath = $stored['path'];
            }

            $slug = $this->uniqueSlug(Str::slug((string) $dto->name) ?: 'bundle-'.Str::lower(Str::random(6)));

            $bundle = $this->bundles->create([
                'code' => 'bundle-'.Str::lower(Str::random(8)),
                'name' => (string) $dto->name,
                'slug' => $slug,
                'subtitle' => $dto->subtitle ?? '',
                'description' => $dto->description ?? '',
                'price' => $dto->price ?? 0,
                'old_price' => $dto->oldPrice,
                'badge' => $dto->badge ?? '',
                'highlight' => $dto->highlight ?? false,
                'is_active' => $dto->isActive ?? true,
                'sort_order' => $dto->sortOrder ?? 1,
                'image' => $imagePath,
            ]);

            if ($dto->productIdentifiers !== null) {
                $syncData = $this->resolveProductPivot($dto->productIdentifiers);
                $bundle = $this->bundles->syncProducts($bundle, $syncData);
            }

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::BUNDLE,
                action: 'إضافة باقة',
                summary: sprintf('تمت إضافة الباقة "%s"', $bundle->name),
                entityId: $bundle->code,
                newValue: sprintf('%s ج.م', $bundle->price),
            ));

            return $bundle->load('products');
        });
    }

    public function update(int|string $identifier, BundleDTO $dto): Bundle
    {
        return DB::transaction(function () use ($identifier, $dto): Bundle {
            $bundle = $this->findOrFail($identifier);
            $attributes = [];

            if ($dto->name !== null) {
                $attributes['name'] = $dto->name;
            }
            if ($dto->subtitle !== null) {
                $attributes['subtitle'] = $dto->subtitle;
            }
            if ($dto->description !== null) {
                $attributes['description'] = $dto->description;
            }
            if ($dto->price !== null) {
                $attributes['price'] = $dto->price;
            }
            if ($dto->hasOldPrice) {
                $attributes['old_price'] = $dto->oldPrice;
            }
            if ($dto->badge !== null) {
                $attributes['badge'] = $dto->badge;
            }
            if ($dto->highlight !== null) {
                $attributes['highlight'] = $dto->highlight;
            }
            if ($dto->isActive !== null) {
                $attributes['is_active'] = $dto->isActive;
            }
            if ($dto->sortOrder !== null) {
                $attributes['sort_order'] = $dto->sortOrder;
            }
            if ($dto->imageFile || ($dto->image !== null && $dto->image !== '' && $dto->image !== $bundle->image)) {
                $stored = $this->mediaStorage->storeImage($dto->imageFile, $dto->image, 'bundles');
                $this->mediaStorage->deleteIfManaged($bundle->image);
                $attributes['image'] = $stored['path'];
            }

            $updated = $this->bundles->update($bundle, $attributes);

            if ($dto->productIdentifiers !== null) {
                $syncData = $this->resolveProductPivot($dto->productIdentifiers);
                $updated = $this->bundles->syncProducts($updated, $syncData);
            }

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::BUNDLE,
                action: 'تحديث باقة',
                summary: sprintf('تم تحديث الباقة "%s"', $updated->name),
                entityId: $updated->code,
                newValue: sprintf('%s ج.م', $updated->price),
            ));

            return $updated->load('products');
        });
    }

    public function delete(int|string $identifier): void
    {
        DB::transaction(function () use ($identifier): void {
            $bundle = $this->findOrFail($identifier);
            $name = $bundle->name;
            $code = $bundle->code;

            $this->bundles->delete($bundle);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::BUNDLE,
                action: 'حذف باقة',
                summary: sprintf('تم حذف الباقة "%s"', $name),
                entityId: $code,
                oldValue: $name,
            ));
        });
    }

    /**
     * @param list<int|string|array<string, mixed>> $identifiers
     * @return array<int, array{quantity: int}>
     */
    private function resolveProductPivot(array $identifiers): array
    {
        $pivot = [];
        foreach ($identifiers as $entry) {
            if (is_array($entry)) {
                $id = $entry['id'] ?? $entry['product_id'] ?? $entry['code'] ?? null;
                $qty = max(1, (int) ($entry['quantity'] ?? 1));
            } else {
                $id = $entry;
                $qty = 1;
            }

            if ($id === null || $id === '') {
                continue;
            }

            $product = $this->products->findByIdentifier($id);
            if (! $product) {
                throw new ResourceNotFoundException(sprintf('المنتج (%s) المرتبط بالباقة غير موجود', (string) $id));
            }

            $existingQty = $pivot[$product->id]['quantity'] ?? 0;
            $pivot[$product->id] = ['quantity' => $existingQty + $qty];
        }

        return $pivot;
    }

    private function uniqueSlug(string $baseSlug): string
    {
        $candidate = $baseSlug;
        $counter = 1;
        while (Bundle::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }
}
