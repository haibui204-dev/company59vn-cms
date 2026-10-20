<?php

namespace App\Console\Commands\Traits;

use App\Services\HtmlSanitizerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait LegacyEtlContentBatchesTrait
{
    /**
     * Centralized media asset creator / lookup.
     */
    protected function getOrCreateMedia(?string $path, ?string $altText = null): ?int
    {
        if (empty($path)) {
            return null;
        }

        $path = trim($path);
        if (isset($this->mediaCache[$path])) {
            return $this->mediaCache[$path];
        }

        $existing = DB::table('media')->where('file_path', $path)->first();
        if ($existing) {
            $this->mediaCache[$path] = $existing->id;
            return $existing->id;
        }

        $fileName = basename($path);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'gif'         => 'image/gif',
            'pdf'         => 'application/pdf',
            default       => 'application/octet-stream',
        };

        $mediaId = DB::table('media')->insertGetId([
            'uuid'       => (string) Str::uuid(),
            'disk'       => 'public',
            'file_path'  => $path,
            'file_name'  => $fileName,
            'mime_type'  => $mime,
            'file_size'  => 0,
            'alt_text'   => $altText,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->mediaCache[$path] = $mediaId;
        return $mediaId;
    }

    protected function migrateMedia(): void
    {
        $this->info('-> Migrating Media Assets...');
        if (Schema::hasTable('congtrinhxaydung')) {
            $projects = DB::table('congtrinhxaydung')->get();
            foreach ($projects as $p) {
                if (!empty($p->image)) $this->getOrCreateMedia($p->image);
            }
        }
        if (Schema::hasTable('congtrinhxaydung_image')) {
            $gallery = DB::table('congtrinhxaydung_image')->get();
            foreach ($gallery as $g) {
                if (!empty($g->image)) $this->getOrCreateMedia($g->image, $g->caption ?? null);
            }
        }
        if (Schema::hasTable('news')) {
            $news = DB::table('news')->get();
            foreach ($news as $n) {
                if (!empty($n->image)) $this->getOrCreateMedia($n->image);
            }
        }
        $this->info('   Media assets cached & indexed.');
    }

    protected function migrateProjectCategories(): void
    {
        $this->info('-> Migrating Project Categories...');
        $defaultSlug = 'cong-trinh-dan-dung-quan-su';
        $defaultCat = DB::table('project_categories')->where('slug', $defaultSlug)->first();

        if (!$defaultCat) {
            $defaultCatId = DB::table('project_categories')->insertGetId([
                'slug'       => $defaultSlug,
                'sort_order' => 1,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('project_category_translations')->insertOrIgnore([
                ['category_id' => $defaultCatId, 'locale' => 'vi', 'name' => 'Công trình Dân dụng & Quân sự', 'created_at' => now(), 'updated_at' => now()],
                ['category_id' => $defaultCatId, 'locale' => 'en', 'name' => 'Civil & Military Projects', 'created_at' => now(), 'updated_at' => now()],
            ]);
        } else {
            $defaultCatId = $defaultCat->id;
        }
        $this->projectCatMap[0] = $defaultCatId;

        if (Schema::hasTable('category')) {
            $legacyCats = DB::table('category')->where('module_type', 'congtrinhxaydung')->orWhereNull('module_type')->get();
            foreach ($legacyCats as $c) {
                $slug = 'category-project-' . $c->category_id;
                $existingCat = DB::table('project_categories')->where('slug', $slug)->first();

                if (!$existingCat) {
                    $catId = DB::table('project_categories')->insertGetId([
                        'slug'       => $slug,
                        'sort_order' => $c->sort_order ?? 0,
                        'is_active'  => (bool) ($c->status ?? 1),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $catId = $existingCat->id;
                }
                $this->projectCatMap[$c->category_id] = $catId;

                $descriptions = DB::table('category_description')->where('category_id', $c->category_id)->get();
                foreach ($descriptions as $d) {
                    $locale = ($d->language_id == 2) ? 'en' : 'vi';
                    DB::table('project_category_translations')->insertOrIgnore([
                        'category_id' => $catId,
                        'locale'      => $locale,
                        'name'        => $d->name ?? 'Danh mục công trình ' . $c->category_id,
                        'description' => $d->description ?? null,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }
            }
        }
    }

    protected function migrateProjects(): void
    {
        $this->info('-> Migrating Construction Projects & Gallleries...');
        if (!Schema::hasTable('congtrinhxaydung')) return;

        $legacyProjects = DB::table('congtrinhxaydung')->get();
        foreach ($legacyProjects as $p) {
            $viDesc = DB::table('congtrinhxaydung_description')
                ->where('congtrinhxaydung_id', $p->congtrinhxaydung_id)
                ->where('language_id', 1)
                ->first();

            $titleVi = $viDesc->name ?? ('Cong trinh ' . $p->congtrinhxaydung_id);
            $baseSlug = Str::slug($titleVi) ?: ('cong-trinh-' . $p->congtrinhxaydung_id);
            $slug = $baseSlug;
            $counter = 1;
            while (DB::table('projects')->where('slug', $slug)->where('id', '!=', $p->congtrinhxaydung_id)->exists()) {
                $counter++;
                $slug = "{$baseSlug}-{$counter}";
            }

            $existingProject = DB::table('projects')->where('id', $p->congtrinhxaydung_id)->first();
            $catId = $this->projectCatMap[$p->category_id] ?? $this->projectCatMap[0];
            $mediaId = $this->getOrCreateMedia($p->image);

            if (!$existingProject) {
                $targetProjectId = DB::table('projects')->insertGetId([
                    'id'                => $p->congtrinhxaydung_id,
                    'category_id'       => $catId,
                    'slug'              => $slug,
                    'featured_image_id' => $mediaId,
                    'investor'          => $p->investor,
                    'location'          => $p->location,
                    'scale'             => $p->scale,
                    'execution_time'    => $p->execution_time,
                    'role'              => $p->role,
                    'is_featured'       => (bool) ($p->noibat ?? 0),
                    'is_active'         => (bool) ($p->status ?? 1),
                    'view_count'        => $p->viewed ?? 0,
                    'sort_order'        => $p->sort_order ?? 0,
                    'created_at'        => $p->created_at ?? now(),
                    'updated_at'        => $p->updated_at ?? now(),
                ]);
            } else {
                DB::table('projects')->where('id', $existingProject->id)->update([
                    'category_id'       => $catId,
                    'slug'              => $slug,
                    'featured_image_id' => $mediaId,
                    'investor'          => $p->investor,
                    'location'          => $p->location,
                    'scale'             => $p->scale,
                    'execution_time'    => $p->execution_time,
                    'role'              => $p->role,
                    'is_featured'       => (bool) ($p->noibat ?? 0),
                    'is_active'         => (bool) ($p->status ?? 1),
                    'view_count'        => $p->viewed ?? 0,
                    'sort_order'        => $p->sort_order ?? 0,
                    'updated_at'        => now(),
                ]);
                $targetProjectId = $existingProject->id;
            }

            // Translations
            $descs = DB::table('congtrinhxaydung_description')
                ->where('congtrinhxaydung_id', $p->congtrinhxaydung_id)
                ->get();

            foreach ($descs as $d) {
                $locale = ($d->language_id == 2) ? 'en' : 'vi';
                DB::table('project_translations')->insertOrIgnore([
                    'project_id'       => $targetProjectId,
                    'locale'           => $locale,
                    'title'            => $d->name ?? $titleVi,
                    'summary'          => $d->intro ?? null,
                    'content'          => HtmlSanitizerService::clean($d->description ?? ''),
                    'meta_title'       => $d->meta_title ?? null,
                    'meta_description' => $d->meta_description ?? null,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            // Gallery
            $images = DB::table('congtrinhxaydung_image')
                ->where('congtrinhxaydung_id', $p->congtrinhxaydung_id)
                ->get();

            foreach ($images as $img) {
                $galleryMediaId = $this->getOrCreateMedia($img->image, $img->caption ?? null);
                if ($galleryMediaId) {
                    DB::table('project_media')->insertOrIgnore([
                        'project_id' => $targetProjectId,
                        'media_id'   => $galleryMediaId,
                        'caption'    => $img->caption,
                        'sort_order' => $img->image_sort_order ?? 0,
                        'created_at' => now(),
                    ]);
                }
            }

            // SEO 301 Redirect for legacy URL
            DB::table('redirects')->insertOrIgnore([
                'source_path' => '/cong-trinh-xay-dung/' . $p->congtrinhxaydung_id,
                'target_path' => '/cong-trinh/' . $slug,
                'status_code' => 301,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }

    protected function migrateNews(): void
    {
        $this->info('-> Migrating News Articles...');
        $newsSlug = 'tin-tuc-su-kien';
        $existingNewsCat = DB::table('news_categories')->where('slug', $newsSlug)->first();

        if (!$existingNewsCat) {
            $newsCatId = DB::table('news_categories')->insertGetId([
                'slug'       => $newsSlug,
                'sort_order' => 1,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('news_category_translations')->insertOrIgnore([
                ['category_id' => $newsCatId, 'locale' => 'vi', 'name' => 'Tin tức & Sự kiện', 'created_at' => now(), 'updated_at' => now()],
                ['category_id' => $newsCatId, 'locale' => 'en', 'name' => 'News & Events', 'created_at' => now(), 'updated_at' => now()],
            ]);
        } else {
            $newsCatId = $existingNewsCat->id;
        }
        $this->newsCatMap[0] = $newsCatId;

        if (!Schema::hasTable('news')) return;

        $legacyNews = DB::table('news')->get();
        foreach ($legacyNews as $n) {
            $viDesc = DB::table('news_description')
                ->where('news_id', $n->news_id)
                ->where('language_id', 1)
                ->first();

            $titleVi = $viDesc->name ?? ('Tin tuc ' . $n->news_id);
            $baseSlug = Str::slug($titleVi) ?: ('tin-tuc-' . $n->news_id);
            $slug = $baseSlug;
            $counter = 1;
            while (DB::table('news_articles')->where('slug', $slug)->where('id', '!=', $n->news_id)->exists()) {
                $counter++;
                $slug = "{$baseSlug}-{$counter}";
            }

            $existingArticle = DB::table('news_articles')->where('id', $n->news_id)->first();
            $mediaId = $this->getOrCreateMedia($n->image);

            if (!$existingArticle) {
                $targetNewsId = DB::table('news_articles')->insertGetId([
                    'id'                => $n->news_id,
                    'category_id'       => $newsCatId,
                    'slug'              => $slug,
                    'featured_image_id' => $mediaId,
                    'is_hot'            => (bool) ($n->tinhot ?? 0),
                    'is_active'         => (bool) ($n->status ?? 1),
                    'view_count'        => $n->viewed ?? 0,
                    'published_at'      => $n->created_at ?? now(),
                    'sort_order'        => $n->sort_order ?? 0,
                    'created_at'        => $n->created_at ?? now(),
                    'updated_at'        => $n->updated_at ?? now(),
                ]);
            } else {
                DB::table('news_articles')->where('id', $existingArticle->id)->update([
                    'category_id'       => $newsCatId,
                    'slug'              => $slug,
                    'featured_image_id' => $mediaId,
                    'is_hot'            => (bool) ($n->tinhot ?? 0),
                    'is_active'         => (bool) ($n->status ?? 1),
                    'view_count'        => $n->viewed ?? 0,
                    'sort_order'        => $n->sort_order ?? 0,
                    'updated_at'        => now(),
                ]);
                $targetNewsId = $existingArticle->id;
            }

            $descs = DB::table('news_description')
                ->where('news_id', $n->news_id)
                ->get();

            foreach ($descs as $d) {
                $locale = ($d->language_id == 2) ? 'en' : 'vi';
                DB::table('news_article_translations')->insertOrIgnore([
                    'news_article_id'  => $targetNewsId,
                    'locale'           => $locale,
                    'title'            => $d->name ?? $titleVi,
                    'summary'          => $d->intro ?? null,
                    'content'          => HtmlSanitizerService::clean($d->description ?? ''),
                    'meta_title'       => $d->meta_title ?? null,
                    'meta_description' => $d->meta_description ?? null,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            // 301 Redirect
            DB::table('redirects')->insertOrIgnore([
                'source_path' => '/tin-tuc/' . $n->news_id,
                'target_path' => '/tin-tuc/' . $slug,
                'status_code' => 301,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }
}
