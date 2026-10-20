<?php

namespace App\Http\Controllers;

use App\Models\Congtrinhxaydung;
use App\Models\Congtythanhvien;
use App\Models\Duandautu;
use App\Models\News;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $baseUrl = url('/');

        $staticPages = [
            ['loc' => $baseUrl . '/', 'freq' => 'daily', 'priority' => '1.0'],
            ['loc' => $baseUrl . '/gioi-thieu', 'freq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $baseUrl . '/lich-su-truyen-thong', 'freq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $baseUrl . '/ban-lanh-dao', 'freq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $baseUrl . '/bao-cao-nang-luc', 'freq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $baseUrl . '/nang-luc-thiet-bi', 'freq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $baseUrl . '/cong-trinh', 'freq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $baseUrl . '/du-an-dau-tu', 'freq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $baseUrl . '/cong-ty-thanh-vien', 'freq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $baseUrl . '/tin-tuc', 'freq' => 'daily', 'priority' => '0.9'],
            ['loc' => $baseUrl . '/tuyen-dung', 'freq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $baseUrl . '/lien-he', 'freq' => 'monthly', 'priority' => '0.8'],
        ];

        // Dynamic Projects
        $projects = Congtrinhxaydung::where('status', 1)->select('congtrinhxaydung_id', 'updated_at')->orderBy('updated_at', 'desc')->get();

        // Dynamic Investments
        $investments = Duandautu::where('status', 1)->select('duandautu_id', 'updated_at')->orderBy('updated_at', 'desc')->get();

        // Dynamic News
        $newsList = News::where('status', 1)->select('news_id', 'updated_at')->orderBy('updated_at', 'desc')->get();

        // Dynamic Subsidiaries
        $subsidiaries = Congtythanhvien::where('status', 1)->select('congtythanhvien_id', 'updated_at')->orderBy('updated_at', 'desc')->get();

        $content = view('frontend.sitemap', compact('staticPages', 'projects', 'investments', 'newsList', 'subsidiaries', 'baseUrl'))->render();

        return response($content, 200)->header('Content-Type', 'text/xml');
    }
}
