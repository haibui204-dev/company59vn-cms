<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectStoreRequest;
use App\Http\Requests\Admin\ProjectUpdateRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Responses\ApiResponse;
use App\Services\ProjectService;
use App\Support\AdminPermissions;
use App\Support\QueryLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectApiController extends Controller
{
    public function __construct(
        protected ProjectService $projectService
    ) {}

    /**
     * List public projects with pagination and category filter.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            // Digits only: huge values are accepted and clamped to 50 below.
            'per_page' => ['nullable', 'string', 'max:20', 'regex:/^\d+$/'],
        ]);

        $catSlug = $validated['category'] ?? null;
        $perPage = QueryLimit::perPage($validated['per_page'] ?? null);

        $projects = $this->projectService->getPublicProjects($catSlug, $perPage);

        return ApiResponse::success(
            ProjectResource::collection($projects->items()),
            [
                'current_page' => $projects->currentPage(),
                'last_page'    => $projects->lastPage(),
                'per_page'     => $projects->perPage(),
                'total'        => $projects->total(),
            ]
        );
    }

    /**
     * Get single project detail with gallery and related items.
     */
    public function show(int $id): JsonResponse
    {
        $project = $this->projectService->getProjectDetail($id);
        $related = $this->projectService->getRelatedProjects($project, 3);

        return ApiResponse::success([
            'project'          => new ProjectResource($project),
            'related_projects' => ProjectResource::collection($related),
        ]);
    }

    /**
     * Create project (Authenticated Admin).
     */
    public function store(ProjectStoreRequest $request): JsonResponse
    {
        $project = $this->projectService->createProject($request->validated());

        return ApiResponse::success(
            new ProjectResource($project),
            ['message' => 'Công trình đã được tạo thành công.'],
            201
        );
    }

    /**
     * Update project (Authenticated Admin).
     */
    public function update(ProjectUpdateRequest $request, int $id): JsonResponse
    {
        $project = $this->projectService->updateProject($id, $request->validated());

        return ApiResponse::success(
            new ProjectResource($project),
            ['message' => 'Công trình đã được cập nhật thành công.']
        );
    }

    /**
     * Delete project (Authenticated Admin).
     */
    public function destroy(int $id): JsonResponse
    {
        // Defence in depth: the route group also carries admin.destructive and
        // admin.ability, but the role check must not depend on route wiring.
        AdminPermissions::authorize('content.delete');

        $this->projectService->deleteProject($id);

        return ApiResponse::success(
            null,
            ['message' => 'Đã xóa công trình thành công.']
        );
    }
}
