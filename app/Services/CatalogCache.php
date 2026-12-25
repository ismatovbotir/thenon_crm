<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Item;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Caches each company's orderable product list (with its prices) so opening the Telegram web app
 * does not query the catalog every time. Entries live for six hours and are dropped as soon as
 * any product or any company's product assignment changes.
 */
class CatalogCache
{
    private const TTL_HOURS = 6;

    private const VERSION_KEY = 'catalog.version';

    /**
     * Active items the company may order, in the current locale's order.
     *
     * @return Collection<int, Item>
     */
    public function forCompany(Company $company): Collection
    {
        $locale = app()->getLocale();
        $key = sprintf('catalog.rows.%s.%d.%s', $this->version(), $company->id, $locale);

        $rows = Cache::remember($key, now()->addHours(self::TTL_HOURS), fn (): array => $company->items()
            ->where('items.is_active', true)
            ->orderBy('name_'.$locale)
            ->get()
            ->map(fn (Item $item): array => [
                'item' => $item->getAttributes(),
                'pivot' => $item->pivot->getAttributes(),
            ])
            ->all());

        return $this->toItems($company, $rows);
    }

    /**
     * Rebuild the models from cached rows. Only plain arrays are cached, because
     * `cache.serializable_classes` forbids restoring objects from the cache.
     *
     * @param  array<int, array{item: array<string, mixed>, pivot: array<string, mixed>}>  $rows
     * @return Collection<int, Item>
     */
    private function toItems(Company $company, array $rows): Collection
    {
        $relation = $company->items();

        return Item::hydrate(array_column($rows, 'item'))
            ->each(fn (Item $item, int $index) => $item->setRelation('pivot', $relation->newExistingPivot($rows[$index]['pivot'])));
    }

    /**
     * Invalidate every cached catalog; the next request rebuilds it.
     */
    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::uuid());
    }

    private function version(): string
    {
        return (string) Cache::get(self::VERSION_KEY, '0');
    }
}
