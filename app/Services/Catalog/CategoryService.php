<?php

namespace App\Services\Catalog;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Catalog\CategoryDTO;
use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @return Collection<int, Category>
     */
    public function list(bool $onlyVisible = false, bool $withCounts = false): Collection
    {
        return $this->categories->allOrdered($onlyVisible, $withCounts);
    }

    public function findOrFail(int|string $identifier): Category
    {
        $category = $this->categories->findByIdentifier($identifier);
        if (! $category) {
            throw new ResourceNotFoundException('التصنيف المطلوب غير موجود');
        }

        return $category;
    }

    public function create(CategoryDTO $dto): Category
    {
        return DB::transaction(function () use ($dto): Category {
            $baseSlug = $dto->slug ?: Str::slug((string) $dto->name, '-');
            if ($baseSlug === '') {
                $baseSlug = 'cat-'.Str::lower(Str::random(6));
            }

            $slug = $this->uniqueSlug($baseSlug);
            $code = 'cat-'.Str::lower(Str::random(8));

            $category = $this->categories->create([
                'code' => $code,
                'name' => (string) $dto->name,
                'slug' => $slug,
                'description' => $dto->description ?? '',
                'sort_order' => $dto->sortOrder ?? $this->categories->getNextSortOrder(),
                'visible' => $dto->visible ?? true,
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::CATEGORY,
                action: 'إضافة تصنيف',
                summary: sprintf('تمت إضافة تصنيف "%s"', $category->name),
                entityId: $category->code,
                newValue: $category->name,
            ));

            return $category->loadCount('products');
        });
    }

    public function update(int|string $identifier, CategoryDTO $dto): Category
    {
        return DB::transaction(function () use ($identifier, $dto): Category {
            $category = $this->findOrFail($identifier);
            $oldName = $category->name;
            $oldVisible = $category->visible;

            $attributes = [];
            if ($dto->name !== null) {
                $attributes['name'] = $dto->name;
            }
            if ($dto->slug !== null && $dto->slug !== '' && $dto->slug !== $category->slug) {
                $attributes['slug'] = $this->uniqueSlug($dto->slug, $category->id);
            }
            if ($dto->description !== null) {
                $attributes['description'] = $dto->description;
            }
            if ($dto->sortOrder !== null) {
                $attributes['sort_order'] = $dto->sortOrder;
            }
            if ($dto->visible !== null) {
                $attributes['visible'] = $dto->visible;
            }

            $updated = $this->categories->update($category, $attributes);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::CATEGORY,
                action: 'تعديل تصنيف',
                summary: sprintf('تم تحديث تصنيف "%s"', $oldName),
                entityId: $updated->code,
                oldValue: sprintf('%s (%s)', $oldName, $oldVisible ? 'ظاهر' : 'مخفي'),
                newValue: sprintf('%s (%s)', $updated->name, $updated->visible ? 'ظاهر' : 'مخفي'),
            ));

            return $updated->loadCount('products');
        });
    }

    /**
     * @param list<int|string> $orderedIdentifiers
     * @return Collection<int, Category>
     */
    public function reorder(array $orderedIdentifiers): Collection
    {
        return DB::transaction(function () use ($orderedIdentifiers): Collection {
            $reordered = $this->categories->reorder($orderedIdentifiers);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::CATEGORY,
                action: 'إعادة ترتيب التصنيفات',
                summary: 'تم تعديل ترتيب ظهور التصنيفات في المتجر',
            ));

            return $reordered;
        });
    }

    public function delete(int|string $identifier): void
    {
        DB::transaction(function () use ($identifier): void {
            $category = $this->findOrFail($identifier);
            $name = $category->name;
            $code = $category->code;

            $this->categories->delete($category);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::CATEGORY,
                action: 'حذف تصنيف',
                summary: sprintf('تم حذف تصنيف "%s"', $name),
                entityId: $code,
                oldValue: $name,
            ));
        });
    }

    private function uniqueSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = Str::slug($baseSlug) ?: 'category-'.Str::lower(Str::random(6));
        $candidate = $slug;
        $counter = 1;

        while (Category::withTrashed()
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
