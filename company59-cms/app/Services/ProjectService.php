<?php

namespace App\Services;

use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\CongtrinhxaydungImage;
use App\Models\UrlAliasDescription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProjectService
{
    /**
     * Get paginated projects for public listing.
     */
    public function getPublicProjects(?string $catSlug = null, int $perPage = 9): LengthAwarePaginator
    {
        $query = Congtrinhxaydung::with(['descriptions', 'category', 'images'])->where('status', 1);

        if ($catSlug) {
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug)->where('status', 1);
            });
        }

        return $query->orderBy('sort_order', 'asc')->orderBy('congtrinhxaydung_id', 'desc')->paginate($perPage);
    }

    /**
     * Get featured projects for homepage showcase.
     */
    public function getFeaturedProjects(int $limit = 6): Collection
    {
        return Congtrinhxaydung::with(['descriptions', 'category'])
            ->where('status', 1)
            ->where('noibat', 1)
            ->orderBy('sort_order', 'asc')
            ->take($limit)
            ->get();
    }

    /**
     * Find single project by ID with related items.
     */
    public function getProjectDetail(int $id): Congtrinhxaydung
    {
        $project = Congtrinhxaydung::with(['descriptions', 'category', 'images'])->where('status', 1)->findOrFail($id);
        $project->increment('viewed');

        return $project;
    }

    /**
     * Get related projects in the same category.
     */
    public function getRelatedProjects(Congtrinhxaydung $project, int $limit = 3): Collection
    {
        return Congtrinhxaydung::with('descriptions')
            ->where('status', 1)
            ->where('category_id', $project->category_id)
            ->where('congtrinhxaydung_id', '!=', $project->congtrinhxaydung_id)
            ->take($limit)
            ->get();
    }

    /**
     * Create a new project with descriptions and gallery inside a transaction.
     */
    public function createProject(array $data): Congtrinhxaydung
    {
        return DB::transaction(function () use ($data) {
            $project = Congtrinhxaydung::create([
                'category_id'    => $data['category_id'],
                'image'          => $data['image'],
                'investor'       => $data['investor'] ?? null,
                'location'       => $data['location'] ?? null,
                'scale'          => $data['scale'] ?? null,
                'execution_time' => $data['execution_time'] ?? null,
                'role'           => $data['role'] ?? null,
                'noibat'         => !empty($data['noibat']) ? 1 : 0,
                'sort_order'     => $data['sort_order'] ?? 0,
                'status'         => isset($data['status']) ? (int)$data['status'] : 1,
                'custom_fields'  => !empty($data['custom_fields']) ? (is_array($data['custom_fields']) ? $data['custom_fields'] : json_decode($data['custom_fields'], true)) : null,
            ]);

            CongtrinhxaydungDescription::create([
                'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                'language_id'         => 1,
                'name'                => $data['vi_name'],
                'intro'               => $data['vi_intro'] ?? null,
                'description'         => $data['vi_description'] ?? null,
                'meta_title'          => $data['vi_meta_title'] ?? null,
                'meta_description'    => $data['vi_meta_description'] ?? null,
            ]);

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            CongtrinhxaydungDescription::create([
                'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                'language_id'         => 2,
                'name'                => $enName,
                'intro'               => $data['en_intro'] ?? null,
                'description'         => $data['en_description'] ?? null,
                'meta_title'          => $data['en_meta_title'] ?? null,
                'meta_description'    => $data['en_meta_description'] ?? null,
            ]);

            if (!empty($data['gallery_images']) && is_array($data['gallery_images'])) {
                foreach (array_values(array_filter($data['gallery_images'])) as $idx => $gImg) {
                    CongtrinhxaydungImage::create([
                        'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                        'image'               => trim($gImg),
                        'caption'             => 'Ảnh dự án ' . ($idx + 1),
                        'image_sort_order'    => $idx + 1,
                    ]);
                }
            }

            Log::info('Construction project created successfully', ['id' => $project->congtrinhxaydung_id, 'name' => $data['vi_name']]);

            return $project;
        });
    }

    /**
     * Update an existing project with descriptions and gallery inside a transaction.
     */
    public function updateProject(int $id, array $data): Congtrinhxaydung
    {
        return DB::transaction(function () use ($id, $data) {
            $project = Congtrinhxaydung::where('congtrinhxaydung_id', $id)->firstOrFail();
            $project->update([
                'category_id'    => $data['category_id'] ?? $project->category_id,
                'image'          => $data['image'] ?? $project->image,
                'investor'       => $data['investor'] ?? $project->investor,
                'location'       => $data['location'] ?? $project->location,
                'scale'          => $data['scale'] ?? $project->scale,
                'execution_time' => $data['execution_time'] ?? $project->execution_time,
                'role'           => $data['role'] ?? $project->role,
                'noibat'         => isset($data['noibat']) ? (int)$data['noibat'] : $project->noibat,
                'sort_order'     => $data['sort_order'] ?? $project->sort_order,
                'status'         => isset($data['status']) ? (int)$data['status'] : $project->status,
            ]);

            $viData = [
                'name'             => $data['vi_name'],
                'intro'            => $data['vi_intro'] ?? null,
                'description'      => $data['vi_description'] ?? null,
                'meta_title'       => $data['vi_meta_title'] ?? null,
                'meta_description' => $data['vi_meta_description'] ?? null,
            ];
            if (CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 1)->exists()) {
                CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 1)->update($viData);
            } else {
                CongtrinhxaydungDescription::create(array_merge(['congtrinhxaydung_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            $enData = [
                'name'             => $enName,
                'intro'            => $data['en_intro'] ?? null,
                'description'      => $data['en_description'] ?? null,
                'meta_title'       => $data['en_meta_title'] ?? null,
                'meta_description' => $data['en_meta_description'] ?? null,
            ];
            if (CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 2)->exists()) {
                CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 2)->update($enData);
            } else {
                CongtrinhxaydungDescription::create(array_merge(['congtrinhxaydung_id' => $id, 'language_id' => 2], $enData));
            }

            if (isset($data['gallery_images']) && is_array($data['gallery_images'])) {
                CongtrinhxaydungImage::where('congtrinhxaydung_id', $id)->delete();
                foreach (array_values(array_filter($data['gallery_images'])) as $idx => $gImg) {
                    CongtrinhxaydungImage::create([
                        'congtrinhxaydung_id' => $id,
                        'image'               => trim($gImg),
                        'caption'             => 'Ảnh dự án ' . ($idx + 1),
                        'image_sort_order'    => $idx + 1,
                    ]);
                }
            }

            Log::info('Project updated successfully', ['project_id' => $id]);

            return $project;
        });
    }

    /**
     * Delete project and associated records.
     */
    public function deleteProject(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            Congtrinhxaydung::where('congtrinhxaydung_id', $id)->delete();
            CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->delete();
            CongtrinhxaydungImage::where('congtrinhxaydung_id', $id)->delete();
            UrlAliasDescription::where('query', 'LIKE', "%congtrinhxaydung_id={$id}%")->delete();

            Log::info('Project deleted successfully', ['project_id' => $id]);

            return true;
        });
    }
}
