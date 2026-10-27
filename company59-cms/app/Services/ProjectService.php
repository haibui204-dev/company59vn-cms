<?php

namespace App\Services;

use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\CongtrinhxaydungImage;
use App\Support\PublicCache;
use App\Support\QueryLimit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProjectService
{
    public function __construct(
        protected ViewCounterService $viewCounter
    ) {}

    /**
     * Get paginated projects for public listing.
     */
    public function getPublicProjects(?string $catSlug = null, int $perPage = 9): LengthAwarePaginator
    {
        $perPage = QueryLimit::perPage($perPage);

        $query = Congtrinhxaydung::with(['descriptions', 'category', 'images'])->where('status', 1);

        if ($catSlug) {
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug)->where('status', 1);
            });
        }

        return $query->orderBy('sort_order', 'asc')->orderBy('congtrinhxaydung_id', 'desc')->paginate($perPage);
    }

    /**
     * Get the bounded project grid for the homepage showcase.
     *
     * The hard limit (1-12) is applied here as well as in HomeController; the
     * category descriptions are eager-loaded so the card badges do not issue
     * one query per project.
     */
    public function getFeaturedProjects(int $limit = 9): Collection
    {
        $limit = max(1, min($limit, 12));

        $projects = Congtrinhxaydung::with(['descriptions', 'category.descriptions'])
            ->where('status', 1)
            ->where('noibat', 1)
            ->orderBy('sort_order', 'asc')
            ->take($limit)
            ->get();

        if ($projects->isNotEmpty()) {
            return $projects;
        }

        // Content fallback: if no project is flagged "featured", still fill the
        // grid with active projects instead of rendering an empty section.
        return Congtrinhxaydung::with(['descriptions', 'category.descriptions'])
            ->where('status', 1)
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
        $this->viewCounter->incrementViewed($project);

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
        $project = DB::transaction(function () use ($data) {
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
                // B-16: new records default to draft. The admin create form
                // explicitly posts status=1 when "Publish now" is checked,
                // which preserves the editor's existing workflow.
                'status'         => !empty($data['status']) ? 1 : 0,
                'image_og'       => $data['image_og'] ?? null,
                'custom_fields'  => !empty($data['custom_fields']) ? (is_array($data['custom_fields']) ? $data['custom_fields'] : json_decode($data['custom_fields'], true)) : null,
            ]);

            CongtrinhxaydungDescription::create(array_merge([
                'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                'language_id'         => 1,
                'name'                => $data['vi_name'],
                'intro'               => $data['vi_intro'] ?? null,
                'description'         => $data['vi_description'] ?? null,
            ], $this->metaFields($data, 'vi', true)));

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            CongtrinhxaydungDescription::create(array_merge([
                'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                'language_id'         => 2,
                'name'                => $enName,
                'intro'               => $data['en_intro'] ?? null,
                'description'         => $data['en_description'] ?? null,
            ], $this->metaFields($data, 'en', true)));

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

        PublicCache::flushContent();

        return $project;
    }

    /**
     * Update an existing project with descriptions and gallery inside a transaction.
     */
    public function updateProject(int $id, array $data): Congtrinhxaydung
    {
        $project = DB::transaction(function () use ($id, $data) {
            $project = Congtrinhxaydung::where('congtrinhxaydung_id', $id)->firstOrFail();
            $projectData = [
                'category_id'    => $data['category_id'] ?? $project->category_id,
                'image'          => $data['image'] ?? $project->image,
                'investor'       => $data['investor'] ?? $project->investor,
                'location'       => $data['location'] ?? $project->location,
                'scale'          => $data['scale'] ?? $project->scale,
                'execution_time' => $data['execution_time'] ?? $project->execution_time,
                'role'           => $data['role'] ?? $project->role,
                // B-16: absent workflow keys preserve the stored value so a
                // partial API update can never unpublish or un-feature a project.
                'noibat'         => isset($data['noibat']) ? ((int) $data['noibat'] === 1 ? 1 : 0) : (int) $project->noibat,
                'sort_order'     => $data['sort_order'] ?? $project->sort_order,
                'status'         => isset($data['status']) ? ((int) $data['status'] === 1 ? 1 : 0) : (int) $project->status,
            ];

            // B-13: only overwrite image_og when the key is present, so a
            // partial API update cannot wipe an owner-set social image.
            if (array_key_exists('image_og', $data)) {
                $projectData['image_og'] = $data['image_og'];
            }

            $project->update($projectData);

            // B-13: absent meta keys keep their existing values instead of
            // being overwritten with null.
            $viData = array_merge([
                'name'             => $data['vi_name'],
                'intro'            => $data['vi_intro'] ?? null,
                'description'      => $data['vi_description'] ?? null,
            ], $this->metaFields($data, 'vi'));
            if (CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 1)->exists()) {
                CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 1)->update($viData);
            } else {
                CongtrinhxaydungDescription::create(array_merge(['congtrinhxaydung_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = (!empty($data['en_name'])) ? $data['en_name'] : $data['vi_name'];
            $enData = array_merge([
                'name'             => $enName,
                'intro'            => $data['en_intro'] ?? null,
                'description'      => $data['en_description'] ?? null,
            ], $this->metaFields($data, 'en'));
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

        PublicCache::flushContent();

        return $project;
    }

    /**
     * Delete project and associated records.
     */
    /**
     * B-13: normalise the four SEO columns from vi_/en_ request keys.
     *
     * With $withNulls the create path fills missing columns with null; the
     * update path omits them so an existing owner value survives a partial
     * payload (API PATCH or a form that does not render the field).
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

    public function deleteProject(int $id): bool
    {
        $deleted = DB::transaction(function () use ($id) {
            Congtrinhxaydung::where('congtrinhxaydung_id', $id)->delete();
            CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->delete();
            CongtrinhxaydungImage::where('congtrinhxaydung_id', $id)->delete();

            // B-11: exact query parsing. A prefix LIKE matched project 1
            // inside project 10 and deleted the wrong aliases.
            $aliasesRemoved = SlugService::deleteAliasesForEntity(SlugService::PROJECT, $id);

            AuditLogService::log('delete', 'projects', (string) $id, [
                'aliases_removed' => $aliasesRemoved,
            ]);

            Log::info('Project deleted successfully', ['project_id' => $id]);

            return true;
        });

        PublicCache::flushContent();
        PublicCache::flushAliases();

        return $deleted;
    }
}
