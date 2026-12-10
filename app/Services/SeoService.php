<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use App\Models\SeoMeta;

class SeoService
{
    public static function formatTitle(string $pageTitle, bool $withBrand = true): string
    {
        $pageTitle = trim($pageTitle);
        // Strip existing brand prefixes or suffixes if present
        $pageTitle = preg_replace('/^(Hello Alibaug\s*[—–|-]\s*)/iu', '', $pageTitle);
        $pageTitle = preg_replace('/(\s*[—–|-]\s*Hello Alibaug)$/iu', '', $pageTitle);

        $brand = ' | Hello Alibaug';
        if (!$withBrand || mb_strlen($pageTitle) > 40) {
            return self::truncateAtWord($pageTitle, 60);
        }

        return self::truncateAtWord($pageTitle . $brand, 60);
    }

    /**
     * Canonical address for the current page: $url (or the current address
     * without its query string), plus "?page=N" on page 2 onwards, so each
     * page of a paginated list is indexed as itself rather than as page 1.
     */
    public static function canonicalUrl(?string $url = null): string
    {
        $url = $url ?: url()->current();
        $page = request()->query('page');

        if (is_scalar($page) && ctype_digit((string) $page) && (int) $page > 1) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'page=' . (int) $page;
        }

        return $url;
    }

    /**
     * Shorten to at most $limit characters without cutting a word in half or
     * ending on a dangling connector ("… Villa with", "… Lawn &", "… |").
     */
    public static function truncateAtWord(string $text, int $limit): string
    {
        $text = trim($text);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit + 1);
        $lastSpace = mb_strrpos($cut, ' ');
        $cut = $lastSpace !== false ? mb_substr($cut, 0, $lastSpace) : mb_substr($text, 0, $limit);

        // Drop trailing separators/connectors left behind by the cut, repeatedly
        // ("… Pool Villa with &" → "… Pool Villa").
        $dangling = '/(\s+(with|and|or|for|in|at|of|the|a|an|to|near|by|&|\||—|–|-|,|:))+\s*$/iu';
        do {
            $before = $cut;
            $cut = preg_replace($dangling, '', $cut);
            // Multibyte-safe: rtrim() works on bytes and would split "—"/"–".
            $cut = preg_replace('/[\s,;:|—–\-&]+$/u', '', $cut);
        } while ($cut !== $before && $cut !== '');

        return $cut !== '' ? $cut : mb_substr($text, 0, $limit);
    }

    public function getForModel(Model $model): array
    {
        $meta = $model->seoMeta ?? null;

        $defaults = $this->generateDefaults($model);

        return [
            'title' => $meta->meta_title ?? $defaults['title'],
            'description' => $meta->meta_description ?? $defaults['description'],
            'keywords' => $meta->meta_keywords ?? $defaults['keywords'] ?? '',
            'og_image' => $meta->og_image ?? $defaults['og_image'] ?? '',
            'canonical' => $meta->canonical_url ?? request()->url(),
        ];
    }

    public function setForModel(Model $model, array $data): SeoMeta
    {
        return $model->seoMeta()->updateOrCreate([], [
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
            'og_image' => $data['og_image'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
        ]);
    }

    protected function generateDefaults(Model $model): array
    {
        $title = config('app.name') . ' — ';
        $description = '';
        $ogImage = '';

        if (method_exists($model, 'getTable')) {
            switch ($model->getTable()) {
                case 'listings':
                    $title .= $model->title;
                    $description = \Illuminate\Support\Str::limit(strip_tags($model->description), 160);
                    $ogImage = $model->getPrimaryImageUrl() ?? '';
                    break;
                case 'categories':
                    $title .= $model->name . ' in Alibaug';
                    $description = $model->description ?? "Explore {$model->name} in Alibaug";
                    break;
                case 'areas':
                    $title .= $model->name . ' — Alibaug';
                    $description = $model->description ?? "Discover {$model->name}, Alibaug";
                    break;
                default:
                    $title .= $model->title ?? $model->name ?? 'Page';
                    break;
            }
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => '',
            'og_image' => $ogImage,
        ];
    }
}
