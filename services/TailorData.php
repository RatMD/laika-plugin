<?php declare(strict_types=1);

namespace RatMD\Laika\Services;

use BackendAuth;
use Closure;
use Cms\Classes\ComponentBase;
use Illuminate\Database\Eloquent\Builder;
use RatMD\Laika\Laika;
use RatMD\Laika\Support\TailorFields;
use Tailor\Classes\Scopes\DraftableScope;
use Tailor\Components\CollectionComponent;
use Tailor\Components\SectionComponent;
use Tailor\Models\EntryRecord;
use Tailor\Models\PreviewToken;

/** 
 * Resolve Tailor once per request for page hooks, HTML and Laika navigation. 
 */
class TailorData
{
    /**
     * Preserve native token previews. Extend the public query only for authorized publishers. 
     * @param ComponentBase $component 
     * @return Builder 
     */
    static public function query(ComponentBase $component): Builder
    {
        $scheduled = filter_var($component->property('previewScheduled'), FILTER_VALIDATE_BOOLEAN);
        $hidden = filter_var($component->property('previewHidden'), FILTER_VALIDATE_BOOLEAN);
        $public = $component->getPrimaryRecordQuery();
        if (PreviewToken::isTokenEnabled()) {
            Laika::noCache();
            return $public;
        }

        $model = $public->getModel();
        $defaults = filter_var($component->property('useBlueprintDefault'), FILTER_VALIDATE_BOOLEAN)
            && $model->isEntryEnabledByDefault();
        if ($scheduled || $hidden) {
            $blueprint = $model->getBlueprintDefinition();
            $canPreview = BackendAuth::getUser()?->hasAccess([
                $blueprint->getPermissionCodeName(),
                $blueprint->getPermissionCodeName('publish'),
            ], true);
            if ($canPreview) {
                Laika::noCache();
            } else {
                $scheduled = $hidden = false;
            }
        }

        if (!$defaults && !$scheduled && !$hidden) {
            return $public;
        }

        return $model->newQuery()
            ->where('draft_mode', DraftableScope::MODE_PUBLISHED)
            ->where(static function (Builder $query) use ($scheduled, $hidden, $defaults): void {
                $query->where(fn (Builder $q): Builder => $q->applyPublishedStatus());
                if ($defaults) {
                    $query->orWhere(static function (Builder $q): void {
                        $q->whereNull('is_enabled')->where(
                            fn (Builder $date): Builder => $date->whereNull('published_at')->orWhere('published_at', '<', now())
                        );
                    });
                }
                if ($scheduled) {
                    $query->orWhere(fn (Builder $q): Builder => $q->applyScheduledStatus());
                }
                if ($hidden) {
                    $query->orWhere(fn (Builder $q): Builder => $q->applyHiddenStatus());
                }
            })
            ->where(fn (Builder $q): Builder => $q->whereNull('expired_at')->orWhere('expired_at', '>', now()));
    }

    /**
     * Fetch the same detail record for required checks, SEO and serialization.
     * @param SectionComponent $component 
     * @return null|EntryRecord 
     */
    static public function section(SectionComponent $component): ?EntryRecord
    {
        $key = 'laika.section.'.spl_object_id($component);
        $cache = request()->attributes;
        if (!$cache->has($key)) {
            $record = $component->getPrimaryRecord();
            if (PreviewToken::isTokenEnabled()) {
                Laika::noCache();
            }
            if (!$record && !PreviewToken::isTokenEnabled() && (
                $component->property('previewScheduled') || $component->property('previewHidden') ||
                $component->property('useBlueprintDefault')
            )) {
                $query = self::query($component);
                $column = $component->property('identifier');
                $column = in_array($column, ['slug', 'fullslug', 'id'], true) ? $column : 'slug';
                $value = $component->property('value') ?: $component->param($column);
                if ($query->getModel()->isEntrySingle()) {
                    $record = $query->first();
                } elseif ($value !== null && $value !== '') {
                    $record = $query->where($column, $value)->first();
                }
            }
            $cache->set($key, $record);
        }

        $record = $cache->get($key);
        abort_if(!$record && filter_var($component->property('required'), FILTER_VALIDATE_BOOLEAN), 404);

        return $record;
    }

    /**
     * Apply declarative filters. A page may refine its query before the first read.
     * @param CollectionComponent $component 
     * @param null|Closure $configure 
     * @return array 
     */
    static public function collection(CollectionComponent $component, ?Closure $configure = null): array
    {
        $key = 'laika.collection.'.spl_object_id($component);
        $cache = request()->attributes;
        if ($cache->has($key)) {
            return $cache->get($key);
        }

        $query = self::query($component);
        $params = (array) $component->property('whereParams', []);
        foreach ((array) $component->property('where', []) as $clause) {
            $parts = str_getcsv($clause, ',', '"', '');
            $method = trim(array_shift($parts));
            $args = [];
            $list = null;
            foreach ($parts as $part) {
                $part = trim($part);
                if (str_starts_with($part, '[')) {
                    $part = substr($part, 1);
                    $list = [];
                }
                $end = $list !== null && str_ends_with($part, ']');
                if ($end) {
                    $part = substr($part, 0, -1);
                }
                if (str_starts_with($part, '$')) {
                    $name = substr($part, 1);
                    $value = array_key_exists($name, $params) ? $params[$name] : request()->query($name, '');
                    $part = $params[$name] = is_scalar($value) ? $value : '';
                }
                if ($list === null) {
                    $args[] = $part;
                } else {
                    $list[] = $part;
                    if ($end) {
                        $args[] = $list;
                        $list = null;
                    }
                }
            }
            if ($method === 'searchWhere' && trim((string) ($args[0] ?? '')) === '') {
                continue;
            }
            $query->{$method}(...$args);
        }

        if ($configure) {
            $configure($query);
        }
        if ($column = $component->property('sortColumn')) {
            $query->orderBy($column, $component->property('sortDirection') ?: 'desc');
        }
        $paginate = $component->property('paginate', $component->property('recordsPerPage'));
        $items = match (true) {
            $paginate === 'first' => $query->first(),
            $paginate === 'last' => self::last($query),
            $paginate === 'nested' => $query->getNested(),
            is_numeric($paginate) && $paginate > 0 => $query->paginateAtPage((int) $paginate, $component->property('pageNumber')),
            default => $query->get(),
        };

        if ($items instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
            && filter_var($component->property('strictPagination'), FILTER_VALIDATE_BOOLEAN)) {
            abort_if($items->currentPage() > $items->lastPage(), 404);
        }

        $relations = TailorFields::relations($component);
        if ($items && $relations) {
            $items->loadMissing($relations);
        }
        $result = [$items, $params];
        $cache->set($key, $result);

        return $result;
    }

    /**
     * Reverse simple ordered lists. Keep SQL windows, expressions and grouped results intact. 
     * @param Builder $query 
     * @return null|EntryRecord 
     */
    static private function last(Builder $query): ?EntryRecord
    {
        $base = $query->toBase();
        if ($base->limit !== null || $base->offset || $base->groups || $base->unions ||
            $base->distinct || $base->columns || $base->joins ||
            collect($base->orders)->contains(fn (array $order): bool => !isset($order['column'], $order['direction']))) {
            return $query->get()->last();
        }

        $key = $query->getModel()->getQualifiedKeyName();
        $reverse = (clone $query)->reorder();
        foreach ($base->orders ?? [] as $order) {
            $reverse->orderBy($order['column'], $order['direction'] === 'asc' ? 'desc' : 'asc');
        }
        return $reverse->orderByDesc($key)->first();
    }
}
