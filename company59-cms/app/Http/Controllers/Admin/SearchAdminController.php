<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Congtrinhxaydung;
use App\Models\Contact;
use App\Models\Duandautu;
use App\Models\Equipment;
use App\Models\Formtuyendung;
use App\Models\News;
use App\Models\User;
use App\Support\AdminPermissions;
use App\Support\ContentSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchAdminController extends Controller
{
    /**
     * Global fast search endpoint for Admin Command Palette (Ctrl + K).
     *
     * PII groups are role-filtered, NOT blanket-403'd: an editor keeps
     * navigation/content results and simply never receives candidate or
     * contact rows. The PII queries are not executed at all for a role
     * without pii.view.
     */
    public function quickSearch(Request $request): JsonResponse
    {
        $q = $request->input('q', '');
        $q = is_string($q) ? trim($q) : '';
        if (mb_strlen($q) < 1) {
            return response()->json(['results' => []]);
        }

        $user = auth()->user();
        $canViewPii = AdminPermissions::allows($user, 'pii.view');

        $results = [];

        // 1. Static Navigation Routes Matching (already ability-filtered)
        $navMatches = $this->searchNavRoutes($q, $user);
        if (!empty($navMatches)) {
            $results[] = [
                'group' => 'Điều Hướng & Trang Quản Trị',
                'items' => $navMatches,
            ];
        }

        // 2. Projects Search
        $projects = Congtrinhxaydung::with('descriptions')
            ->where(function ($bq) use ($q) {
                $bq->whereHas('descriptions', function ($dq) use ($q) {
                    ContentSearch::apply($dq, ['name', 'intro'], $q);
                })->orWhere('location', 'like', ContentSearch::likeTerm($q));
            })
            ->take(5)
            ->get();

        if ($projects->isNotEmpty()) {
            $projectItems = [];
            foreach ($projects as $p) {
                $title = $p->descriptions->firstWhere('language_id', 1)?->name ?? 'Công trình #' . $p->congtrinhxaydung_id;
                $projectItems[] = [
                    'id'       => $p->congtrinhxaydung_id,
                    'title'    => $title,
                    'subtitle' => 'Địa điểm: ' . ($p->location ?: 'Chưa cập nhật') . ' | ID: ' . $p->congtrinhxaydung_id,
                    'url'      => route('admin.projects.edit', $p->congtrinhxaydung_id),
                    'icon'     => 'fa-solid fa-building-shield',
                ];
            }
            $results[] = [
                'group' => 'Công Trình Xây Dựng',
                'items' => $projectItems,
            ];
        }

        // 3. Investments Search
        $investments = Duandautu::with('descriptions')
            ->where(function ($bq) use ($q) {
                $bq->whereHas('descriptions', function ($dq) use ($q) {
                    ContentSearch::apply($dq, ['name', 'intro'], $q);
                })->orWhere('location', 'like', ContentSearch::likeTerm($q));
            })
            ->take(5)
            ->get();

        if ($investments->isNotEmpty()) {
            $invItems = [];
            foreach ($investments as $inv) {
                $title = $inv->descriptions->firstWhere('language_id', 1)?->name ?? 'Dự án #' . $inv->duandautu_id;
                $invItems[] = [
                    'id'       => $inv->duandautu_id,
                    'title'    => $title,
                    'subtitle' => 'Vốn: ' . ($inv->total_capital ?: 'N/A') . ' | ID: ' . $inv->duandautu_id,
                    'url'      => route('admin.investments.edit', $inv->duandautu_id),
                    'icon'     => 'fa-solid fa-chart-line',
                ];
            }
            $results[] = [
                'group' => 'Dự Án Đầu Tư',
                'items' => $invItems,
            ];
        }

        // 4. News Search
        $news = News::with('descriptions')
            ->whereHas('descriptions', function ($dq) use ($q) {
                ContentSearch::apply($dq, ['name', 'intro'], $q);
            })
            ->take(5)
            ->get();

        if ($news->isNotEmpty()) {
            $newsItems = [];
            foreach ($news as $n) {
                $title = $n->descriptions->firstWhere('language_id', 1)?->name ?? 'Bài viết #' . $n->news_id;
                $newsItems[] = [
                    'id'       => $n->news_id,
                    'title'    => $title,
                    'subtitle' => 'Ngày: ' . ($n->date_added ?: 'N/A') . ' | Lượt xem: ' . $n->viewed,
                    'url'      => route('admin.news.edit', $n->news_id),
                    'icon'     => 'fa-solid fa-newspaper',
                ];
            }
            $results[] = [
                'group' => 'Tin Tức & Hoạt Động',
                'items' => $newsItems,
            ];
        }

        // 5. Equipment Search
        $equipment = Equipment::with('descriptions')
            ->where(function ($bq) use ($q) {
                $bq->whereHas('descriptions', function ($dq) use ($q) {
                    ContentSearch::apply($dq, ['name', 'specs'], $q);
                })->orWhere('origin', 'like', ContentSearch::likeTerm($q));
            })
            ->take(5)
            ->get();

        if ($equipment->isNotEmpty()) {
            $eqItems = [];
            foreach ($equipment as $eq) {
                $title = $eq->descriptions->firstWhere('language_id', 1)?->name ?? 'Thiết bị #' . $eq->equipment_id;
                $eqItems[] = [
                    'id'       => $eq->equipment_id,
                    'title'    => $title,
                    'subtitle' => 'Hãng: ' . ($eq->origin ?: 'N/A') . ' | SL: ' . $eq->quantity,
                    'url'      => route('admin.equipment.edit', $eq->equipment_id),
                    'icon'     => 'fa-solid fa-truck-monster',
                ];
            }
            $results[] = [
                'group' => 'Dàn Xe Máy & Thiết Bị Cơ Giới',
                'items' => $eqItems,
            ];
        }

        // 6. Candidates Search — PII, only queried when the role may see PII.
        if ($canViewPii) {
            $candidates = Formtuyendung::where('fullname', 'like', ContentSearch::likeTerm($q))
                ->orWhere('email', 'like', ContentSearch::likeTerm($q))
                ->orWhere('phone', 'like', ContentSearch::likeTerm($q))
                ->take(4)
                ->get();

            if ($candidates->isNotEmpty()) {
                $candItems = [];
                foreach ($candidates as $cand) {
                    $candItems[] = [
                        'id'       => $cand->formtuyendung_id,
                        'title'    => $cand->fullname . ' (' . ($cand->phone ?: $cand->email) . ')',
                        'subtitle' => 'Email: ' . $cand->email . ' | Nộp: ' . ($cand->created_at ? $cand->created_at->format('d/m/Y') : ''),
                        'url'      => route('admin.formtuyendung.index') . '?q=' . urlencode($cand->fullname),
                        'icon'     => 'fa-solid fa-user-tie',
                    ];
                }
                $results[] = [
                    'group' => 'Hồ Sơ Ứng Tuyển (Tuyển Dụng)',
                    'items' => $candItems,
                ];
            }
        }

        // 7. Contact Inquiries Search — PII, same role filter.
        // The contact table stores the inquiry heading in `subject` (there is
        // no `title` column). SQLite silently treats a missing double-quoted
        // identifier as a string literal, which is why the old `title` query
        // passed the SQLite suite and failed on MySQL.
        if ($canViewPii) {
            $contacts = Contact::where('fullname', 'like', ContentSearch::likeTerm($q))
                ->orWhere('email', 'like', ContentSearch::likeTerm($q))
                ->orWhere('phone', 'like', ContentSearch::likeTerm($q))
                ->orWhere('subject', 'like', ContentSearch::likeTerm($q))
                ->take(4)
                ->get();

            if ($contacts->isNotEmpty()) {
                $contactItems = [];
                foreach ($contacts as $c) {
                    $contactItems[] = [
                        'id'       => $c->contact_id,
                        'title'    => $c->fullname . ' - ' . ($c->subject ?: 'Thư liên hệ'),
                        'subtitle' => 'SĐT: ' . ($c->phone ?: 'N/A') . ' | Email: ' . $c->email,
                        'url'      => route('admin.contact.index') . '?q=' . urlencode($c->fullname),
                        'icon'     => 'fa-solid fa-envelope',
                    ];
                }
                $results[] = [
                    'group' => 'Hòm Thư Liên Hệ',
                    'items' => $contactItems,
                ];
            }
        }

        return response()->json(['results' => $results]);
    }

    protected function searchNavRoutes(string $q, ?User $user = null): array
    {
        $allNavs = [
            ['title' => 'Bảng Điều Khiển (Dashboard)', 'url' => route('admin.dashboard'), 'icon' => 'fa-solid fa-gauge', 'keywords' => 'dashboard thong ke tong quan', 'ability' => 'admin.access'],
            ['title' => 'Công Trình Xây Dựng (Dự Án)', 'url' => route('admin.projects.index'), 'icon' => 'fa-solid fa-building-shield', 'keywords' => 'cong trinh xay dung du an project', 'ability' => 'content.view'],
            ['title' => 'Dự Án Đầu Tư & BĐS', 'url' => route('admin.investments.index'), 'icon' => 'fa-solid fa-chart-line', 'keywords' => 'du an dau tu bat dong san investment', 'ability' => 'content.view'],
            ['title' => 'Tin Tức & Hoạt Động', 'url' => route('admin.news.index'), 'icon' => 'fa-solid fa-newspaper', 'keywords' => 'tin tuc bai viet news press', 'ability' => 'content.view'],
            ['title' => 'Dàn Xe Máy Thiết Bị Cơ Giới', 'url' => route('admin.equipment.index'), 'icon' => 'fa-solid fa-truck-monster', 'keywords' => 'thiet bi co gioi xe may equipment', 'ability' => 'content.view'],
            ['title' => 'Danh Mục Đa Năng (Categories)', 'url' => route('admin.categories.index'), 'icon' => 'fa-solid fa-folder-tree', 'keywords' => 'danh muc category categories', 'ability' => 'content.view'],
            ['title' => 'Ban Lãnh Đạo & Chỉ Huy', 'url' => route('admin.leadership.index'), 'icon' => 'fa-solid fa-user-shield', 'keywords' => 'lanh dao chi huy board leadership', 'ability' => 'content.view'],
            ['title' => 'Lịch Sử Truyền Thống 1977-2026', 'url' => route('admin.history.index'), 'icon' => 'fa-solid fa-timeline', 'keywords' => 'lich su truyen thong history timeline', 'ability' => 'content.view'],
            ['title' => 'Công Ty Thành Viên & Chi Nhánh', 'url' => route('admin.subsidiaries.index'), 'icon' => 'fa-solid fa-sitemap', 'keywords' => 'don vi thanh vien cong ty con chi nhanh subsidiaries', 'ability' => 'content.view'],
            ['title' => 'Huân Huy Chương & Danh Hiệu', 'url' => route('admin.awards.index'), 'icon' => 'fa-solid fa-award', 'keywords' => 'huan huy chuong giai thuong awards', 'ability' => 'content.view'],
            ['title' => 'Hồ Sơ Năng Lực (PDF Reports)', 'url' => route('admin.capacity-reports.index'), 'icon' => 'fa-solid fa-file-pdf', 'keywords' => 'ho so nang luc bao cao tai chinh pdf capacity', 'ability' => 'content.view'],
            ['title' => 'Tin Tuyển Dụng (Việc Làm)', 'url' => route('admin.recruitment.index'), 'icon' => 'fa-solid fa-briefcase', 'keywords' => 'tuyen dung viec lam career recruitment', 'ability' => 'content.view'],
            ['title' => 'Hồ Sơ Ứng Tuyển & CV Vault', 'url' => route('admin.formtuyendung.index'), 'icon' => 'fa-solid fa-file-signature', 'keywords' => 'ho so ung tuyen cv candidate form tuyen dung', 'ability' => 'pii.view'],
            ['title' => 'Hòm Thư Liên Hệ Khách Hàng', 'url' => route('admin.contact.index'), 'icon' => 'fa-solid fa-envelope-open-text', 'keywords' => 'lien he hom thu hop thu contact email', 'ability' => 'pii.view'],
            ['title' => 'Thư Viện Media Tập Trung', 'url' => route('admin.media.index'), 'icon' => 'fa-solid fa-photo-film', 'keywords' => 'media anh video library upload', 'ability' => 'content.view'],
            ['title' => 'Hero Slides Trang Chủ', 'url' => route('admin.hero-slides.index'), 'icon' => 'fa-solid fa-sliders', 'keywords' => 'hero slider banner trang chu', 'ability' => 'content.view'],
            ['title' => 'Banner Header Trang Con', 'url' => route('admin.banners.index'), 'icon' => 'fa-solid fa-panorama', 'keywords' => 'banner trang con header subpage', 'ability' => 'content.view'],
            ['title' => 'Video & Drone 4K', 'url' => route('admin.videos.index'), 'icon' => 'fa-solid fa-video', 'keywords' => 'video drone 4k youtube', 'ability' => 'content.view'],
            ['title' => 'Cài Đặt Hệ Thống Toàn Cục', 'url' => route('admin.settings.index'), 'icon' => 'fa-solid fa-gears', 'keywords' => 'cai dat cau hinh settings hotline email', 'ability' => 'settings.view'],
            ['title' => 'Từ Điển Đa Ngôn Ngữ (VI/EN)', 'url' => route('admin.lang.index'), 'icon' => 'fa-solid fa-language', 'keywords' => 'tu dien ngon ngu dich lang translate', 'ability' => 'content.view'],
            ['title' => 'SEO URL Aliases (Đường Dẫn Đẹp)', 'url' => route('admin.url-alias.index'), 'icon' => 'fa-solid fa-link', 'keywords' => 'url alias slug seo duong dan', 'ability' => 'seo.view'],
            ['title' => 'Quy Tắc Chuyển Hướng SEO 301', 'url' => route('admin.redirects.index'), 'icon' => 'fa-solid fa-arrow-right-arrow-left', 'keywords' => 'redirect 301 chuyen huong seo', 'ability' => 'seo.view'],
            ['title' => 'Quản Trị Viên & Tài Khoản', 'url' => route('admin.users.index'), 'icon' => 'fa-solid fa-users-gear', 'keywords' => 'quan tri vien tai khoan users admin', 'ability' => 'users.manage'],
            ['title' => 'Nhật Ký Kiểm Toán (Audit Logs)', 'url' => route('admin.audit-logs.index'), 'icon' => 'fa-solid fa-shield-halved', 'keywords' => 'audit log nhat ky bao mat compliance', 'ability' => 'audit.view'],
        ];

        $lowerQ = mb_strtolower($q);
        $matches = [];

        foreach ($allNavs as $nav) {
            if (! AdminPermissions::allows($user, $nav['ability'])) {
                continue;
            }

            if (str_contains(mb_strtolower($nav['title']), $lowerQ) || str_contains($nav['keywords'], $lowerQ)) {
                $matches[] = [
                    'title'    => $nav['title'],
                    'subtitle' => 'Đường dẫn trực tiếp',
                    'url'      => $nav['url'],
                    'icon'     => $nav['icon'],
                ];
            }
        }

        return array_slice($matches, 0, 5);
    }
}
