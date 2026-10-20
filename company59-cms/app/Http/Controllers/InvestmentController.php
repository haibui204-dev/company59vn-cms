<?php

namespace App\Http\Controllers;

use App\Models\Duandautu;
use App\Services\LanguageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class InvestmentController extends Controller
{
    public function index()
    {
        $langId = LanguageService::getLanguageId();
        $investments = Duandautu::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->paginate(6);
        return view('frontend.investments.du-an', compact('investments', 'langId'));
    }

    public function show($idOrSlug)
    {
        $langId = LanguageService::getLanguageId();
        $investment = null;

        if (is_numeric($idOrSlug)) {
            $investment = Duandautu::with(['descriptions', 'images'])->where('status', 1)->where('duandautu_id', (int)$idOrSlug)->first();
        }

        if (!$investment && preg_match('/(?:^(\d+)-|-(\d+)$)/', $idOrSlug, $m)) {
            $extractedId = !empty($m[1]) ? (int)$m[1] : (int)$m[2];
            $investment = Duandautu::with(['descriptions', 'images'])->where('status', 1)->where('duandautu_id', $extractedId)->first();
        }

        if (!$investment && Schema::hasTable('url_alias_description')) {
            $alias = DB::table('url_alias_description')->where('link_than_thien', $idOrSlug)->first();
            if ($alias && preg_match('/duandautu_id=(\d+)/', $alias->query, $match)) {
                $investment = Duandautu::with(['descriptions', 'images'])->where('status', 1)->where('duandautu_id', (int)$match[1])->first();
            }
        }

        if (!$investment && Schema::hasTable('redirects')) {
            $redir = DB::table('redirects')
                ->where(function ($q) use ($idOrSlug) {
                    $q->where('target_path', '/du-an-dau-tu/' . $idOrSlug)
                      ->orWhere('target_path', $idOrSlug);
                })
                ->where('is_active', true)
                ->first();

            if ($redir && preg_match('/(?:duandautu_id=|(?:\/du-an-dau-tu\/))(\d+)/', $redir->source_path, $match)) {
                $investment = Duandautu::with(['descriptions', 'images'])->where('status', 1)->where('duandautu_id', (int)$match[1])->first();
            }
        }

        if (!$investment) {
            $allActive = Duandautu::with(['descriptions', 'images'])->where('status', 1)->get();
            foreach ($allActive as $candidate) {
                foreach ($candidate->descriptions as $desc) {
                    if (Str::slug($desc->name) === $idOrSlug || Str::slug($desc->name, '-') === $idOrSlug) {
                        $investment = $candidate;
                        break 2;
                    }
                }
            }
        }

        if (!$investment) {
            abort(404);
        }

        $investment->increment('viewed');
        return view('frontend.investments.chi-tiet', compact('investment', 'langId'));
    }
}
