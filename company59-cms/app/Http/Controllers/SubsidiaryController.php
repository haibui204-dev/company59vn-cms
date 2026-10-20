<?php

namespace App\Http\Controllers;

use App\Models\Congtythanhvien;
use App\Services\LanguageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SubsidiaryController extends Controller
{
    public function index()
    {
        $langId = LanguageService::getLanguageId();
        $subsidiaries = Congtythanhvien::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->get();
        return view('frontend.subsidiaries.danh-sach', compact('subsidiaries', 'langId'));
    }

    public function show($idOrSlug)
    {
        $langId = LanguageService::getLanguageId();
        $subsidiary = null;

        if (is_numeric($idOrSlug)) {
            $subsidiary = Congtythanhvien::with('descriptions')->where('status', 1)->where('congtythanhvien_id', (int)$idOrSlug)->first();
        }

        if (!$subsidiary && preg_match('/(?:^(\d+)-|-(\d+)$)/', $idOrSlug, $m)) {
            $extractedId = !empty($m[1]) ? (int)$m[1] : (int)$m[2];
            $subsidiary = Congtythanhvien::with('descriptions')->where('status', 1)->where('congtythanhvien_id', $extractedId)->first();
        }

        if (!$subsidiary && Schema::hasTable('url_alias_description')) {
            $alias = DB::table('url_alias_description')->where('link_than_thien', $idOrSlug)->first();
            if ($alias && preg_match('/congtythanhvien_id=(\d+)/', $alias->query, $match)) {
                $subsidiary = Congtythanhvien::with('descriptions')->where('status', 1)->where('congtythanhvien_id', (int)$match[1])->first();
            }
        }

        if (!$subsidiary && Schema::hasTable('redirects')) {
            $redir = DB::table('redirects')
                ->where(function ($q) use ($idOrSlug) {
                    $q->where('target_path', '/cong-ty-thanh-vien/' . $idOrSlug)
                      ->orWhere('target_path', $idOrSlug);
                })
                ->where('is_active', true)
                ->first();

            if ($redir && preg_match('/(?:congtythanhvien_id=|(?:\/cong-ty-thanh-vien\/))(\d+)/', $redir->source_path, $match)) {
                $subsidiary = Congtythanhvien::with('descriptions')->where('status', 1)->where('congtythanhvien_id', (int)$match[1])->first();
            }
        }

        if (!$subsidiary) {
            $allActive = Congtythanhvien::with('descriptions')->where('status', 1)->get();
            foreach ($allActive as $candidate) {
                foreach ($candidate->descriptions as $desc) {
                    if (Str::slug($desc->name) === $idOrSlug || Str::slug($desc->name, '-') === $idOrSlug) {
                        $subsidiary = $candidate;
                        break 2;
                    }
                }
            }
        }

        if (!$subsidiary) {
            abort(404);
        }

        return view('frontend.subsidiaries.chi-tiet', compact('subsidiary', 'langId'));
    }
}
