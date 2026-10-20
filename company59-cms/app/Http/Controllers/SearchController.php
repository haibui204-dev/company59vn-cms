<?php

namespace App\Http\Controllers;

use App\Models\Congtrinhxaydung;
use App\Models\News;
use App\Services\LanguageService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $langId = LanguageService::getLanguageId();
        $query = trim($request->input('q'));

        $projects = collect();
        $newsList = collect();

        if ($query) {
            $escapedQuery = addcslashes($query, '%_\\');
            $projects = Congtrinhxaydung::with(['descriptions', 'category'])
                ->whereHas('descriptions', function($q) use ($escapedQuery) {
                    $q->where('name', 'like', "%{$escapedQuery}%")->orWhere('intro', 'like', "%{$escapedQuery}%");
                })->where('status', 1)->take(20)->get();

            $newsList = News::with(['descriptions', 'category'])
                ->whereHas('descriptions', function($q) use ($escapedQuery) {
                    $q->where('name', 'like', "%{$escapedQuery}%")->orWhere('intro', 'like', "%{$escapedQuery}%");
                })->where('status', 1)->take(20)->get();
        }

        return view('frontend.search', compact('query', 'projects', 'newsList', 'langId'));
    }
}
