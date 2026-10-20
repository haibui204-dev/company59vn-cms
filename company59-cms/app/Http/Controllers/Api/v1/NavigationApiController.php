<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Menu;
use App\Services\LanguageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NavigationApiController extends Controller
{
    /**
     * Return public navigation tree with localization and parent-child hierarchy.
     */
    public function index(Request $request): JsonResponse
    {
        $langCode = $request->query('lang', LanguageService::getLanguageCode());
        $langId = ($langCode === 'en') ? 2 : 1;

        $cacheKey = "navigation_tree_{$langCode}";

        $navigation = Cache::remember($cacheKey, 3600, function () use ($langId) {
            $rootMenus = Menu::with(['descriptions', 'children.descriptions'])
                ->where('parent_id', 0)
                ->where('status', 1)
                ->orderBy('sort_order', 'asc')
                ->get();

            return $rootMenus->map(function ($menu) use ($langId) {
                $desc = $menu->description($langId);
                return [
                    'id'         => $menu->menu_id,
                    'title'      => $desc ? $desc->name : '',
                    'link'       => $menu->link,
                    'type'       => $menu->type,
                    'icon_class' => $menu->icon_class,
                    'target'     => $menu->target ?? '_self',
                    'sort_order' => $menu->sort_order,
                    'children'   => $menu->children->where('status', 1)->map(function ($child) use ($langId) {
                        $cDesc = $child->description($langId);
                        return [
                            'id'         => $child->menu_id,
                            'parent_id'  => $child->parent_id,
                            'title'      => $cDesc ? $cDesc->name : '',
                            'link'       => $child->link,
                            'type'       => $child->type,
                            'sort_order' => $child->sort_order,
                        ];
                    })->values(),
                ];
            });
        });

        return ApiResponse::success([
            'locale' => $langCode,
            'count'  => count($navigation),
            'items'  => $navigation,
        ]);
    }
}
