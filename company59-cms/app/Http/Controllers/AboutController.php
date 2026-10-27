<?php

namespace App\Http\Controllers;

use App\Models\CapacityReport;
use App\Models\Equipment;
use App\Models\Gioithieu;
use App\Models\HistoryTimeline;
use App\Models\Leadership;
use App\Services\LanguageService;
use App\Services\SeoPresenter;

class AboutController extends Controller
{
    public function __construct(
        protected SeoPresenter $seoPresenter
    ) {}

    public function gioiThieu()
    {
        $langId = LanguageService::getLanguageId();
        $about = Gioithieu::with('descriptions')->first();
        $seo = $this->seoPresenter->forPage('about', $langId);

        return view('frontend.about.gioi-thieu', compact('seo', 'about', 'langId'));
    }

    public function lichSu()
    {
        $langId = LanguageService::getLanguageId();
        $events = HistoryTimeline::with('descriptions')->where('status', 1)->orderBy('year', 'asc')->get();
        $seo = $this->seoPresenter->forPage('about.history', $langId);

        return view('frontend.about.lich-su', compact('seo', 'events', 'langId'));
    }

    public function banLanhDao()
    {
        $langId = LanguageService::getLanguageId();
        $leaders = Leadership::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->get();
        $boardLeaders = $leaders->where('leadership_group', '!=', 'department_heads');
        $deptLeaders = $leaders->where('leadership_group', 'department_heads');
        $seo = $this->seoPresenter->forPage('about.leadership', $langId);

        return view('frontend.about.ban-lanh-dao', compact('seo', 'leaders', 'boardLeaders', 'deptLeaders', 'langId'));
    }

    public function baoCaoNangLuc()
    {
        $langId = LanguageService::getLanguageId();
        $reports = CapacityReport::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->get();
        $seo = $this->seoPresenter->forPage('about.capacity', $langId);

        return view('frontend.about.bao-cao-nang-luc', compact('seo', 'reports', 'langId'));
    }

    public function nangLucThietBi()
    {
        $langId = LanguageService::getLanguageId();
        $equipmentList = Equipment::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->get();
        $seo = $this->seoPresenter->forPage('about.equipment', $langId);

        return view('frontend.about.nang-luc-thiet-bi', compact('seo', 'equipmentList', 'langId'));
    }
}
