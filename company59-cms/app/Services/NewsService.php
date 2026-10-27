<?php

namespace App\Services;

use App\Models\News;
use App\Models\NewsDescription;
use App\Models\NewsImage;
use App\Support\PublicCache;
use App\Support\QueryLimit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NewsService
{
    public function __construct(
        protected ViewCounterService $viewCounter
    ) {}

    /**
     * Get paginated news for public listing.
     */
    public function getPublicNews(?string $catSlug = null, int $perPage = 9): LengthAwarePaginator
    {
        $perPage = QueryLimit::perPage($perPage);

        $query = News::with(['descriptions', 'category', 'images'])->where('status', 1);

        if ($catSlug) {
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug)->where('status', 1);
            });
        }

        return $query->orderBy('sort_order', 'asc')->orderBy('news_id', 'desc')->paginate($perPage);
    }

    /**
     * Get hot news items.
     */
    public function getHotNews(int $limit = 5): Collection
    {
        return News::with(['descriptions', 'category', 'images'])
            ->where('status', 1)
            ->where('tinhot', 1)
            ->orderBy('sort_order', 'asc')
            ->take($limit)
            ->get();
    }

    /**
     * Find single news item with view increment.
     */
    public function getNewsDetail(int $id): News
    {
        $news = News::with(['descriptions', 'category', 'images'])->where('status', 1)->findOrFail($id);
        $this->viewCounter->incrementViewed($news);

        return $news;
    }

    /**
     * Get related news articles in the same category.
     */
    public function getRelatedNews(News $news, int $limit = 3): Collection
    {
        return News::with(['descriptions', 'images'])
            ->where('status', 1)
            ->where('category_id', $news->category_id)
            ->where('news_id', '!=', $news->news_id)
            ->take($limit)
            ->get();
    }

    /**
     * Create news article inside transaction.
     */
    public function createNews(array $data): News
    {
        $news = DB::transaction(function () use ($data) {
            $news = News::create([
                'category_id' => $data['category_id'],
                'image'       => $data['image'],
                'tinhot'      => !empty($data['tinhot']) ? 1 : 0,
                'sort_order'  => $data['sort_order'] ?? 0,
                // B-16: new records default to draft. The admin create form
                // explicitly posts status=1 when "Publish now" is checked,
                // which preserves the editor's existing workflow.
                'status'      => !empty($data['status']) ? 1 : 0,
                'image_og'    => $data['image_og'] ?? null,
                'viewed'      => 0,
            ]);

            NewsDescription::create(array_merge([
                'news_id'          => $news->news_id,
                'language_id'      => 1,
                'name'             => $data['vi_name'],
                'intro'            => $data['vi_intro'] ?? null,
                'description'      => $data['vi_description'] ?? null,
            ], $this->metaFields($data, 'vi', true)));

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            NewsDescription::create(array_merge([
                'news_id'          => $news->news_id,
                'language_id'      => 2,
                'name'             => $enName,
                'intro'            => $data['en_intro'] ?? null,
                'description'      => $data['en_description'] ?? null,
            ], $this->metaFields($data, 'en', true)));

            if (!empty($data['gallery_images']) && is_array($data['gallery_images'])) {
                foreach (array_values(array_filter($data['gallery_images'])) as $idx => $gImg) {
                    NewsImage::create([
                        'news_id'          => $news->news_id,
                        'image'            => trim($gImg),
                        'caption'          => 'Ảnh sự kiện ' . ($idx + 1),
                        'image_sort_order' => $idx + 1,
                    ]);
                }
            }

            Log::info('News article created successfully', ['news_id' => $news->news_id, 'title' => $data['vi_name']]);

            return $news;
        });

        PublicCache::flushContent();

        return $news;
    }

    /**
     * Update news article inside transaction.
     */
    public function updateNews(int $id, array $data): News
    {
        $news = DB::transaction(function () use ($id, $data) {
            $news = News::where('news_id', $id)->firstOrFail();
            $newsData = [
                'category_id' => $data['category_id'] ?? $news->category_id,
                'image'       => $data['image'] ?? $news->image,
                // B-16: absent workflow keys preserve the stored value so a
                // partial API update can never unpublish or un-hot an article.
                'tinhot'      => isset($data['tinhot']) ? ((int) $data['tinhot'] === 1 ? 1 : 0) : (int) $news->tinhot,
                'sort_order'  => $data['sort_order'] ?? $news->sort_order,
                'status'      => isset($data['status']) ? ((int) $data['status'] === 1 ? 1 : 0) : (int) $news->status,
            ];

            // B-13: preserve image_og and meta columns on partial updates.
            if (array_key_exists('image_og', $data)) {
                $newsData['image_og'] = $data['image_og'];
            }

            $news->update($newsData);

            $viData = array_merge([
                'name'             => $data['vi_name'],
                'intro'            => $data['vi_intro'] ?? null,
                'description'      => $data['vi_description'] ?? null,
            ], $this->metaFields($data, 'vi'));
            if (NewsDescription::where('news_id', $id)->where('language_id', 1)->exists()) {
                NewsDescription::where('news_id', $id)->where('language_id', 1)->update($viData);
            } else {
                NewsDescription::create(array_merge(['news_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            $enData = array_merge([
                'name'             => $enName,
                'intro'            => $data['en_intro'] ?? null,
                'description'      => $data['en_description'] ?? null,
            ], $this->metaFields($data, 'en'));
            if (NewsDescription::where('news_id', $id)->where('language_id', 2)->exists()) {
                NewsDescription::where('news_id', $id)->where('language_id', 2)->update($enData);
            } else {
                NewsDescription::create(array_merge(['news_id' => $id, 'language_id' => 2], $enData));
            }

            if (isset($data['gallery_images']) && is_array($data['gallery_images'])) {
                NewsImage::where('news_id', $id)->delete();
                foreach (array_values(array_filter($data['gallery_images'])) as $idx => $gImg) {
                    NewsImage::create([
                        'news_id'          => $id,
                        'image'            => trim($gImg),
                        'caption'          => 'Ảnh sự kiện ' . ($idx + 1),
                        'image_sort_order' => $idx + 1,
                    ]);
                }
            }

            Log::info('News article updated successfully', ['news_id' => $id]);

            return $news;
        });

        PublicCache::flushContent();

        return $news;
    }

    /**
     * B-13: normalise the four SEO columns from vi_/en_ request keys.
     *
     * @return array<string, string|null>
     */
    private function metaFields(array $data, string $prefix, bool $withNulls = false): array
    {
        $fields = [];

        foreach (['meta_title', 'meta_description', 'meta_title_og', 'meta_description_og'] as $field) {
            $key = $prefix.'_'.$field;

            if (array_key_exists($key, $data)) {
                $fields[$field] = $data[$key];
            } elseif ($withNulls) {
                $fields[$field] = null;
            }
        }

        return $fields;
    }

    /**
     * Delete news article.
     */
    public function deleteNews(int $id): bool
    {
        $deleted = DB::transaction(function () use ($id) {
            NewsImage::where('news_id', $id)->delete();
            News::where('news_id', $id)->delete();
            NewsDescription::where('news_id', $id)->delete();

            // B-11: exact query parsing; `news_id=1` must not match
            // `news_id=10` (the old prefix LIKE did).
            $aliasesRemoved = SlugService::deleteAliasesForEntity(SlugService::NEWS, $id);

            AuditLogService::log('delete', 'news', (string) $id, [
                'aliases_removed' => $aliasesRemoved,
            ]);

            Log::info('News article deleted successfully', ['news_id' => $id]);

            return true;
        });

        PublicCache::flushContent();
        PublicCache::flushAliases();

        return $deleted;
    }
}
