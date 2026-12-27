<?php

namespace App\Services\Catalog;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Enums\ProductStatus;
use App\Domain\Exceptions\InsufficientStockException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Catalog\ProductDTO;
use App\Models\OrderItem;
use App\Models\Product;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use App\Services\Media\MediaStorageService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories,
        private readonly MediaStorageService $mediaStorage,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, Product>|LengthAwarePaginator<int, Product>
     */
    public function list(array $filters = [], bool $onlyApproved = false): Collection|LengthAwarePaginator
    {
        return $this->products->filter($filters, $onlyApproved);
    }

    public function findOrFail(int|string $identifier, bool $onlyApproved = false): Product
    {
        $product = $this->products->findByIdentifier($identifier);
        if (! $product || ($onlyApproved && $product->status !== ProductStatus::APPROVED)) {
            throw new ResourceNotFoundException('المنتج المطلوب غير موجود');
        }

        return $product;
    }

    public function create(ProductDTO $dto): Product
    {
        return DB::transaction(function () use ($dto): Product {
            $categoryId = $this->resolveCategoryId($dto->categoryIdentifier);

            $imagePath = '/images/gosmooth-serum.jpg';
            if ($dto->imageFile || ($dto->image !== null && $dto->image !== '')) {
                $stored = $this->mediaStorage->storeImage($dto->imageFile, $dto->image, 'products');
                $imagePath = $stored['path'];
            }

            $gallery = $dto->gallery && count($dto->gallery) > 0 ? $dto->gallery : [$imagePath];
            $status = $dto->status ?? ProductStatus::PENDING;
            $baseSlug = Str::slug((string) ($dto->englishName ?: $dto->name));
            $slug = $this->uniqueSlug($baseSlug !== '' ? $baseSlug : 'product-'.Str::lower(Str::random(6)));

            $product = $this->products->create([
                'code' => 'prod-'.Str::lower(Str::random(8)),
                'category_id' => $categoryId,
                'name' => (string) $dto->name,
                'english_name' => $dto->englishName ?? '',
                'slug' => $slug,
                'short_description' => $dto->shortDescription ?? '',
                'full_description' => $dto->fullDescription ?? '',
                'price' => $dto->price ?? 0,
                'old_price' => $dto->oldPrice,
                'cost_price' => $dto->costPrice ?? 0,
                'stock' => max(0, $dto->stock ?? 0),
                'size' => $dto->size ?: '150 مل',
                'hair_type' => $dto->hairType ?: 'جميع أنواع الشعر',
                'ingredients' => $dto->ingredients ?? [],
                'usage_steps' => $dto->usageSteps ?? [],
                'image' => $imagePath,
                'gallery' => $gallery,
                'badge' => $dto->badge ?? '',
                'status' => $status,
                'featured' => $dto->featured ?? false,
                'rating' => 5.0,
                'reviews_count' => 0,
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::PRODUCT,
                action: 'إضافة منتج',
                summary: sprintf('تم إنشاء منتج "%s" بحالة (%s)', $product->name, $status->labelAr()),
                entityId: $product->code,
                newValue: sprintf('%s ج.م', $product->price),
            ));

            return $product->load('category');
        });
    }

    public function update(int|string $identifier, ProductDTO $dto): Product
    {
        return DB::transaction(function () use ($identifier, $dto): Product {
            $product = $this->findOrFail($identifier);
            $oldPrice = $product->price;
            $oldCostPrice = (float) ($product->cost_price ?? 0);
            $oldStatus = $product->status;
            $oldName = $product->name;

            $attributes = [];

            if ($dto->name !== null) {
                $attributes['name'] = $dto->name;
            }
            if ($dto->englishName !== null) {
                $attributes['english_name'] = $dto->englishName;
            }
            if ($dto->categoryIdentifier !== null) {
                $attributes['category_id'] = $this->resolveCategoryId($dto->categoryIdentifier);
            }
            if ($dto->shortDescription !== null) {
                $attributes['short_description'] = $dto->shortDescription;
            }
            if ($dto->fullDescription !== null) {
                $attributes['full_description'] = $dto->fullDescription;
            }
            if ($dto->price !== null) {
                $attributes['price'] = $dto->price;
            }
            if ($dto->hasOldPrice) {
                $attributes['old_price'] = $dto->oldPrice;
            }
            if ($dto->hasCostPrice) {
                $attributes['cost_price'] = max(0, (float) ($dto->costPrice ?? 0));
            }
            if ($dto->stock !== null) {
                $attributes['stock'] = max(0, $dto->stock);
            }
            if ($dto->size !== null) {
                $attributes['size'] = $dto->size;
            }
            if ($dto->hairType !== null) {
                $attributes['hair_type'] = $dto->hairType;
            }
            if ($dto->ingredients !== null) {
                $attributes['ingredients'] = $dto->ingredients;
            }
            if ($dto->usageSteps !== null) {
                $attributes['usage_steps'] = $dto->usageSteps;
            }
            if ($dto->badge !== null) {
                $attributes['badge'] = $dto->badge;
            }
            if ($dto->status !== null) {
                $attributes['status'] = $dto->status;
            }
            if ($dto->featured !== null) {
                $attributes['featured'] = $dto->featured;
            }

            if ($dto->imageFile || ($dto->image !== null && $dto->image !== '' && $dto->image !== $product->image)) {
                $stored = $this->mediaStorage->storeImage($dto->imageFile, $dto->image, 'products');
                $this->mediaStorage->deleteIfManaged($product->image);
                $attributes['image'] = $stored['path'];
                if ($dto->gallery === null) {
                    $attributes['gallery'] = [$stored['path']];
                }
            }

            if ($dto->gallery !== null) {
                $attributes['gallery'] = $dto->gallery;
            }

            $updated = $this->products->update($product, $attributes);

            if ($dto->price !== null && (float) $dto->price !== (float) $oldPrice) {
                $this->activityLog->record(new ActivityLogDTO(
                    entity: ActivityEntity::PRODUCT,
                    action: 'تحديث سعر',
                    summary: sprintf('تم تعديل سعر "%s"', $oldName),
                    entityId: $updated->code,
                    oldValue: sprintf('%s ج.م', $oldPrice),
                    newValue: sprintf('%s ج.م', $updated->price),
                ));
            } elseif ($dto->hasCostPrice && (float) $updated->cost_price !== $oldCostPrice) {
                $this->activityLog->record(new ActivityLogDTO(
                    entity: ActivityEntity::FINANCE,
                    action: 'تحديث تكلفة منتج',
                    summary: sprintf('تم تعديل تكلفة القطعة لمنتج "%s"', $oldName),
                    entityId: $updated->code,
                    oldValue: sprintf('%s ج.م', $oldCostPrice),
                    newValue: sprintf('%s ج.م', $updated->cost_price),
                ));
            } elseif ($dto->status !== null && $dto->status !== $oldStatus) {
                $this->activityLog->record(new ActivityLogDTO(
                    entity: ActivityEntity::PRODUCT,
                    action: 'تغيير حالة منتج',
                    summary: sprintf('تغيير حالة عرض "%s"', $oldName),
                    entityId: $updated->code,
                    oldValue: $oldStatus->labelAr(),
                    newValue: $updated->status->labelAr(),
                ));
            } else {
                $this->activityLog->record(new ActivityLogDTO(
                    entity: ActivityEntity::PRODUCT,
                    action: 'تعديل منتج',
                    summary: sprintf('تم تحديث بيانات "%s"', $oldName),
                    entityId: $updated->code,
                ));
            }

            return $updated->load('category');
        });
    }

    public function updatePrice(
        int|string $identifier,
        float $price,
        ?float $oldPrice = null,
        bool $updateOldPrice = false,
        ?float $costPrice = null,
        bool $updateCostPrice = false
    ): Product {
        return $this->update($identifier, new ProductDTO(
            price: $price,
            oldPrice: $oldPrice,
            hasOldPrice: $updateOldPrice,
            costPrice: $costPrice,
            hasCostPrice: $updateCostPrice,
        ));
    }

    public function updateStatus(int|string $identifier, ProductStatus $status): Product
    {
        return $this->update($identifier, new ProductDTO(status: $status));
    }

    public function delete(int|string $identifier): void
    {
        DB::transaction(function () use ($identifier): void {
            $product = $this->findOrFail($identifier);
            $name = $product->name;
            $code = $product->code;
            $price = $product->price;

            $this->products->delete($product);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::PRODUCT,
                action: 'حذف منتج',
                summary: sprintf('تم حذف المنتج "%s"', $name),
                entityId: $code,
                oldValue: sprintf('%s ج.م', $price),
            ));
        });
    }

    /**
     * Atomically deduct inventory for a list of order items (single products & bundles).
     *
     * @param iterable<int, OrderItem> $items
     */
    public function deductStockForOrderItems(iterable $items, bool $strict = false): void
    {
        $quantitiesByProductId = $this->aggregateProductQuantities($items);
        if ($quantitiesByProductId === []) {
            return;
        }

        $lockedProducts = $this->products->findManyForUpdate(array_keys($quantitiesByProductId))->keyBy('id');

        foreach ($quantitiesByProductId as $productId => $qty) {
            /** @var Product|null $product */
            $product = $lockedProducts->get($productId);
            if (! $product) {
                continue;
            }

            if ($strict && $product->stock < $qty) {
                throw new InsufficientStockException(
                    sprintf('الكمية المطلوبة من "%s" غير متوفرة حالياً (المتاح: %d)', $product->name, $product->stock),
                    ['product_id' => $product->id, 'available' => $product->stock, 'requested' => $qty]
                );
            }

            $product->stock = max(0, $product->stock - $qty);
            $product->save();
        }
    }

    /**
     * Restore inventory if a previously stock-deducted order is later rejected.
     *
     * @param iterable<int, OrderItem> $items
     */
    public function restoreStockForOrderItems(iterable $items): void
    {
        $quantitiesByProductId = $this->aggregateProductQuantities($items);
        if ($quantitiesByProductId === []) {
            return;
        }

        $lockedProducts = $this->products->findManyForUpdate(array_keys($quantitiesByProductId))->keyBy('id');

        foreach ($quantitiesByProductId as $productId => $qty) {
            /** @var Product|null $product */
            $product = $lockedProducts->get($productId);
            if (! $product) {
                continue;
            }

            $product->stock += $qty;
            $product->save();
        }
    }

    /**
     * @param iterable<int, OrderItem> $items
     * @return array<int, int>
     */
    private function aggregateProductQuantities(iterable $items): array
    {
        $map = [];
        foreach ($items as $item) {
            $qty = max(1, (int) $item->quantity);

            if ($item->is_bundle && is_array($item->bundle_product_ids) && $item->bundle_product_ids !== []) {
                foreach ($item->bundle_product_ids as $pid) {
                    $resolvedId = is_numeric($pid) ? (int) $pid : $this->products->findByIdentifier((string) $pid)?->id;
                    if ($resolvedId) {
                        $map[$resolvedId] = ($map[$resolvedId] ?? 0) + $qty;
                    }
                }
            } elseif ($item->product_id) {
                $map[$item->product_id] = ($map[$item->product_id] ?? 0) + $qty;
            }
        }

        return $map;
    }

    private function resolveCategoryId(int|string|null $identifier): ?int
    {
        if ($identifier === null || $identifier === '') {
            return null;
        }

        $category = $this->categories->findByIdentifier($identifier);
        if (! $category) {
            throw new ResourceNotFoundException('التصنيف المحدد غير موجود');
        }

        return $category->id;
    }

    private function uniqueSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = Str::slug($baseSlug) ?: 'product-'.Str::lower(Str::random(6));
        $candidate = $slug;
        $counter = 1;

        while (Product::withTrashed()
            ->where('slug', $candidate)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $candidate = $slug.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }
}
