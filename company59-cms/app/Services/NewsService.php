<?php

namespace App\Services;

use App\Models\News;
use App\Models\NewsDescription;
use App\Models\NewsImage;
use App\Models\UrlAliasDescription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NewsService
{
    /**
     * Get paginated news for public listing.
     */
    public function getPublicNews(?string $catSlug = null, int $perPage = 9): LengthAwarePaginator
    {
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
        $news->increment('viewed');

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
        return DB::transaction(function () use ($data) {
            $news = News::create([
                'category_id' => $data['category_id'],
                'image'       => $data['image'],
                'tinhot'      => !empty($data['tinhot']) ? 1 : 0,
                'sort_order'  => $data['sort_order'] ?? 0,
                'status'      => isset($data['status']) ? (int)$data['status'] : 1,
                'viewed'      => 0,
            ]);

            NewsDescription::create([
                'news_id'          => $news->news_id,
                'language_id'      => 1,
                'name'             => $data['vi_name'],
                'intro'            => $data['vi_intro'] ?? null,
                'description'      => $data['vi_description'] ?? null,
                'meta_title'       => $data['vi_meta_title'] ?? null,
                'meta_description' => $data['vi_meta_description'] ?? null,
            ]);

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            NewsDescription::create([
                'news_id'          => $news->news_id,
                'language_id'      => 2,
                'name'             => $enName,
                'intro'            => $data['en_intro'] ?? null,
                'description'      => $data['en_description'] ?? null,
                'meta_title'       => $data['en_meta_title'] ?? null,
                'meta_description' => $data['en_meta_description'] ?? null,
            ]);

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
    }

    /**
     * Update news article inside transaction.
     */
    public function updateNews(int $id, array $data): News
    {
        return DB::transaction(function () use ($id, $data) {
            $news = News::where('news_id', $id)->firstOrFail();
            $news->update([
                'category_id' => $data['category_id'] ?? $news->category_id,
                'image'       => $data['image'] ?? $news->image,
                'tinhot'      => isset($data['tinhot']) ? (int)$data['tinhot'] : $news->tinhot,
                'sort_order'  => $data['sort_order'] ?? $news->sort_order,
                'status'      => isset($data['status']) ? (int)$data['status'] : $news->status,
            ]);

            $viData = [
                'name'             => $data['vi_name'],
                'intro'            => $data['vi_intro'] ?? null,
                'description'      => $data['vi_description'] ?? null,
                'meta_title'       => $data['vi_meta_title'] ?? null,
                'meta_description' => $data['vi_meta_description'] ?? null,
            ];
            if (NewsDescription::where('news_id', $id)->where('language_id', 1)->exists()) {
                NewsDescription::where('news_id', $id)->where('language_id', 1)->update($viData);
            } else {
                NewsDescription::create(array_merge(['news_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            $enData = [
                'name'             => $enName,
                'intro'            => $data['en_intro'] ?? null,
                'description'      => $data['en_description'] ?? null,
                'meta_title'       => $data['en_meta_title'] ?? null,
                'meta_description' => $data['en_meta_description'] ?? null,
            ];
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
    }

    /**
     * Delete news article.
     */
    public function deleteNews(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            NewsImage::where('news_id', $id)->delete();
            News::where('news_id', $id)->delete();
            NewsDescription::where('news_id', $id)->delete();
            UrlAliasDescription::where('query', 'LIKE', "%news_id={$id}%")->delete();

            Log::info('News article deleted successfully', ['news_id' => $id]);

            return true;
        });
    }
}
