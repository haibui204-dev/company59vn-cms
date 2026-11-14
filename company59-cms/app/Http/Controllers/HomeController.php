<?php

namespace App\Http\Controllers;

use App\Models\Award;
use App\Models\CapacityReport;
use App\Models\Category;
use App\Models\Congtythanhvien;
use App\Models\HeroSlide;
use App\Models\News;
use App\Models\Setting;
use App\Models\Video;
use App\Services\LanguageService;
use App\Services\ProjectService;
use App\Services\SeoPresenter;
use App\Support\PublicCache;

class HomeController extends Controller
{
    public function __construct(
        protected ProjectService $projectService,
        protected SeoPresenter $seoPresenter
    ) {}

    public function index()
    {
        $langId = LanguageService::getLanguageId();
        // Sprint 2: locale checks go through LanguageService, not magic ids.
        $isEn = LanguageService::isEnglish($langId);

        // Hero Floating Stats (4 badges on top-right of hero slider)
        $heroStats = [
            'stat_1' => [
                'num'  => Setting::getByKey('hero_stat_1_num', '49'),
                'unit' => Setting::getByKey($isEn ? 'hero_stat_1_unit_en' : 'hero_stat_1_unit_vi', 'Năm'),
                'lbl'  => Setting::getByKey($isEn ? 'hero_stat_1_lbl_en' : 'hero_stat_1_lbl_vi', 'Kinh nghiệm thi công'),
            ],
            'stat_2' => [
                'num'  => Setting::getByKey('hero_stat_2_num', '450k+'),
                'unit' => Setting::getByKey($isEn ? 'hero_stat_2_unit_en' : 'hero_stat_2_unit_vi', ''),
                'lbl'  => Setting::getByKey($isEn ? 'hero_stat_2_lbl_en' : 'hero_stat_2_lbl_vi', 'm² Sàn hoàn thành'),
            ],
            'stat_3' => [
                'num'  => Setting::getByKey('hero_stat_3_num', '100%'),
                'unit' => Setting::getByKey($isEn ? 'hero_stat_3_unit_en' : 'hero_stat_3_unit_vi', ''),
                'lbl'  => Setting::getByKey($isEn ? 'hero_stat_3_lbl_en' : 'hero_stat_3_lbl_vi', 'Đúng & Vượt tiến độ'),
            ],
            'stat_4' => [
                'num'  => Setting::getByKey('hero_stat_4_num', '0'),
                'unit' => Setting::getByKey($isEn ? 'hero_stat_4_unit_en' : 'hero_stat_4_unit_vi', 'Sự cố'),
                'lbl'  => Setting::getByKey($isEn ? 'hero_stat_4_lbl_en' : 'hero_stat_4_lbl_vi', 'An toàn lao động HSE'),
            ],
        ];

        // Evidence-based Capacity Metrics Section
        $evidenceSection = [
            'subtitle' => Setting::getByKey($isEn ? 'evidence_section_subtitle_en' : 'evidence_section_subtitle_vi', 'Minh Bạch Năng Lực'),
            'title'    => Setting::getByKey($isEn ? 'evidence_section_title_en' : 'evidence_section_title_vi', 'BÁO CÁO NĂNG LỰC — SỐ LIỆU THỰC TẾ'),
        ];

        // 4 Dynamic Capacity Counters
        $counters = [
            'stat_1' => [
                'icon'  => Setting::getByKey('stat_1_icon', 'fa-solid fa-ruler-combined'),
                'val'   => Setting::getByKey('stat_1_val', '450,000 m²'),
                'title' => Setting::getByKey($isEn ? 'stat_1_title_en' : 'stat_1_title_vi', 'Tổng diện tích sàn đã thi công'),
                'desc'  => Setting::getByKey($isEn ? 'stat_1_desc_en' : 'stat_1_desc_vi', 'Bao gồm các sở chỉ huy, trung tâm điều hành quốc phòng, hạ tầng KCN và nhà xưởng hiện đại.'),
            ],
            'stat_2' => [
                'icon'  => Setting::getByKey('stat_2_icon', 'fa-solid fa-clock-rotate-left'),
                'val'   => Setting::getByKey('stat_2_val', '100%'),
                'title' => Setting::getByKey($isEn ? 'stat_2_title_en' : 'stat_2_title_vi', 'Đúng & vượt tiến độ hợp đồng'),
                'desc'  => Setting::getByKey($isEn ? 'stat_2_desc_en' : 'stat_2_desc_vi', 'Tất cả các công trình đều bàn giao đúng hoặc trước thời hạn cam kết với chất lượng kiểm định tốt nhất.'),
            ],
            'stat_3' => [
                'icon'  => Setting::getByKey('stat_3_icon', 'fa-solid fa-shield-virus'),
                'val'   => Setting::getByKey('stat_3_val', '0 Sự Cố'),
                'title' => Setting::getByKey($isEn ? 'stat_3_title_en' : 'stat_3_title_vi', 'An toàn lao động HSE tuyệt đối'),
                'desc'  => Setting::getByKey($isEn ? 'stat_3_desc_en' : 'stat_3_desc_vi', 'Áp dụng nghiêm ngặt quy trình quản lý ISO 45001:2018 và bảo hộ lao động tiêu chuẩn Quân đội.'),
            ],
            'stat_4' => [
                'icon'  => Setting::getByKey('stat_4_icon', 'fa-solid fa-file-invoice-dollar'),
                'val'   => Setting::getByKey('stat_4_val', '99.8%'),
                'title' => Setting::getByKey($isEn ? 'stat_4_title_en' : 'stat_4_title_vi', 'Tuân thủ ngân sách phê duyệt'),
                'desc'  => Setting::getByKey($isEn ? 'stat_4_desc_en' : 'stat_4_desc_vi', 'Quản lý chi phí chặt chẽ, minh bạch tài chính và không phát sinh chi phí ngoài dự toán ban đầu.'),
            ],
        ];

        // Drone 4K & Timelapse Visual Showcase Section Header & 3 Progress Stats
        $videoSection = [
            'subtitle' => Setting::getByKey($isEn ? 'video_section_subtitle_en' : 'video_section_subtitle_vi', 'Trực Quan Hóa Thi Công'),
            'title'    => Setting::getByKey($isEn ? 'video_section_title_en' : 'video_section_title_vi', 'DRONE 4K & TIMELAPSE — <span>GIÁM SÁT CÔNG TRƯỜNG</span>'),
        ];

        $videoStats = [
            'stat_1' => [
                'icon'       => Setting::getByKey('video_stat_1_icon', 'fa-solid fa-list-check'),
                'title'      => Setting::getByKey($isEn ? 'video_stat_1_title_en' : 'video_stat_1_title_vi', 'Tiến Độ Dự Án Sở Chỉ Huy BQP'),
                'val'        => Setting::getByKey('video_stat_1_val', '98.4%'),
                'percent'    => Setting::getByKey('video_stat_1_percent', '98.4'),
                'meta_left'  => Setting::getByKey($isEn ? 'video_stat_1_meta_left_en' : 'video_stat_1_meta_left_vi', 'Hoàn thiện kết cấu & nội thất'),
                'meta_right' => Setting::getByKey($isEn ? 'video_stat_1_meta_right_en' : 'video_stat_1_meta_right_vi', 'Vượt 16 ngày'),
            ],
            'stat_2' => [
                'icon'       => Setting::getByKey('video_stat_2_icon', 'fa-solid fa-shield-heart'),
                'title'      => Setting::getByKey($isEn ? 'video_stat_2_title_en' : 'video_stat_2_title_vi', 'Chỉ Số An Toàn Lao Động (HSE)'),
                'val'        => Setting::getByKey('video_stat_2_val', '100%'),
                'percent'    => Setting::getByKey('video_stat_2_percent', '100'),
                'meta_left'  => Setting::getByKey($isEn ? 'video_stat_2_meta_left_en' : 'video_stat_2_meta_left_vi', '360,000+ Giờ làm việc an toàn'),
                'meta_right' => Setting::getByKey($isEn ? 'video_stat_2_meta_right_en' : 'video_stat_2_meta_right_vi', '0 Sự cố'),
            ],
            'stat_3' => [
                'icon'       => Setting::getByKey('video_stat_3_icon', 'fa-solid fa-coins'),
                'title'      => Setting::getByKey($isEn ? 'video_stat_3_title_en' : 'video_stat_3_title_vi', 'Quản Lý Ngân Sách Định Mức'),
                'val'        => Setting::getByKey('video_stat_3_val', '99.8%'),
                'percent'    => Setting::getByKey('video_stat_3_percent', '99.8'),
                'meta_left'  => Setting::getByKey($isEn ? 'video_stat_3_meta_left_en' : 'video_stat_3_meta_left_vi', 'Chuẩn kiểm toán BQP'),
                'meta_right' => Setting::getByKey($isEn ? 'video_stat_3_meta_right_en' : 'video_stat_3_meta_right_vi', 'Đúng ngân sách'),
            ],
        ];

        // B-09: bounded homepage fragment. The project grid is hard-limited to
        // 6-12 cards, category descriptions are eager-loaded, and the fragment
        // is cached for 5-15 minutes and invalidated on content changes.
        $projectLimit = max(6, min((int) config('public_cache.homepage.projects_limit', 9), 12));

        $homepageFragment = PublicCache::remember(
            PublicCache::CONTENT,
            'homepage:'.$langId.':'.$projectLimit,
            (int) config('public_cache.homepage.ttl', 600),
            function () use ($projectLimit) {
                return [
                    'projects' => $this->projectService->getFeaturedProjects($projectLimit),
                    'categories' => Category::with('descriptions')
                        ->where('module_type', 'congtrinhxaydung')
                        ->where('status', 1)
                        ->orderBy('sort_order', 'asc')
                        ->get(),
                ];
            }
        );

        $featuredProjects = $homepageFragment['projects'];
        $projectCategories = $homepageFragment['categories'];

        // B-09 / Sprint 2: the remaining homepage content reads used to run on
        // every hit (hero slides, videos, news, subsidiaries, capacity reports,
        // awards). They share one language-keyed content fragment, cached for
        // the same 5-15 min TTL as the project grid. Invalidation: the content
        // model observers (News, Congtythanhvien, Category, Setting, ...) and
        // every successful admin write (public.cache.flush middleware) call
        // PublicCache::flushContent(), so HeroSlide, Video, Award and
        // CapacityReport edits invalidate this fragment too.
        $homepageContent = PublicCache::remember(
            PublicCache::CONTENT,
            'homepage_content:'.$langId,
            (int) config('public_cache.homepage.ttl', 600),
            function () use ($langId) {
                $slides = HeroSlide::with(['descriptions' => function ($q) use ($langId) {
                    $q->where('language_id', $langId);
                }])->where('status', 1)->orderBy('sort_order', 'asc')->get();

                $videos = Video::with('descriptions')->where('ishome', 1)->where('status', 1)->orderBy('sort_order', 'asc')->get();

                $featuredNews = News::with(['descriptions', 'category'])->where('status', 1)->orderBy('sort_order', 'asc')->take(3)->get();

                $subsidiaries = Congtythanhvien::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->get();

                $reports = CapacityReport::with('descriptions')->where('status', 1)->orderBy('sort_order', 'asc')->get();

                // Sprint 2 review: only vi/en are rendered (with vi fallback in
                // compliance-iso.blade.php), so do not eager-load every locale.
                $awardTranslations = static fn ($q) => $q->whereIn('locale', ['vi', 'en']);

                $featuredAwards = Award::with(['translations' => $awardTranslations])
                    ->where('is_active', true)
                    ->where('is_featured', true)
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('year_awarded', 'desc')
                    ->get();

                if ($featuredAwards->isEmpty()) {
                    $featuredAwards = Award::with(['translations' => $awardTranslations])
                        ->where('is_active', true)
                        ->orderBy('sort_order', 'asc')
                        ->orderBy('year_awarded', 'desc')
                        ->take(4)
                        ->get();
                }

                return compact('slides', 'videos', 'featuredNews', 'subsidiaries', 'reports', 'featuredAwards');
            }
        );

        $slides = $homepageContent['slides'];
        $videos = $homepageContent['videos'];
        $featuredNews = $homepageContent['featuredNews'];
        $subsidiaries = $homepageContent['subsidiaries'];
        $reports = $homepageContent['reports'];
        $featuredAwards = $homepageContent['featuredAwards'];

        // 5. Compliance & ISO/HSE/ESG Section Data
        $complianceSection = [
            'subtitle' => Setting::getByKey($isEn ? 'compliance_subtitle_en' : 'compliance_subtitle_vi', 'Tín Nhiệm & Tuân Thủ'),
            'title'    => Setting::getByKey($isEn ? 'compliance_title_en' : 'compliance_title_vi', 'CHỨNG CHỈ <span>ISO, HSE & ESG BỀN VỮNG</span>'),
        ];

        $parseLines = function (?string $text): array {
            if (empty($text)) return [];
            return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $text)))));
        };

        $isoCards = [
            'card_1' => [
                'icon'  => Setting::getByKey('iso_card_1_icon', 'fa-solid fa-square-check'),
                'title' => Setting::getByKey('iso_card_1_title', 'ISO 9001:2015'),
                'tag'   => Setting::getByKey($isEn ? 'iso_card_1_tag_en' : 'iso_card_1_tag_vi', 'Quản Lý Chất Lượng Tối Ưu'),
                'items' => $parseLines(Setting::getByKey($isEn ? 'iso_card_1_items_en' : 'iso_card_1_items_vi', "Kiểm định 100% vật tư đầu vào trước thi công\nGiám sát kỹ thuật 3 cấp theo tiêu chuẩn BQP\nNghiệm thu chặt chẽ từng hạng mục công trình")),
            ],
            'card_2' => [
                'icon'  => Setting::getByKey('iso_card_2_icon', 'fa-solid fa-hard-hat'),
                'title' => Setting::getByKey('iso_card_2_title', 'ISO 45001:2018 (HSE)'),
                'tag'   => Setting::getByKey($isEn ? 'iso_card_2_tag_en' : 'iso_card_2_tag_vi', 'An Toàn & Sức Khỏe Nghề Nghiệp'),
                'items' => $parseLines(Setting::getByKey($isEn ? 'iso_card_2_items_en' : 'iso_card_2_items_vi', "100% Kỹ sư và công nhân huấn luyện HSE\nTrang bị bảo hộ đạt tiêu chuẩn quốc tế\nDuy trì chỉ số 0 tai nạn lao động nghiêm trọng")),
            ],
            'card_3' => [
                'icon'  => Setting::getByKey('iso_card_3_icon', 'fa-solid fa-leaf'),
                'title' => Setting::getByKey('iso_card_3_title', 'Tiêu Chuẩn ESG'),
                'tag'   => Setting::getByKey($isEn ? 'iso_card_3_tag_en' : 'iso_card_3_tag_vi', 'Phát Triển Bền Vững Môi Trường'),
                'items' => $parseLines(Setting::getByKey($isEn ? 'iso_card_3_items_en' : 'iso_card_3_items_vi', "Giảm 25% phát thải khí carbon tại công trường\nTái chế 85% rác thải phế liệu xây dựng\nỨng dụng công nghệ thi công xanh tiết kiệm điện")),
            ],
            'card_4' => [
                'icon'  => Setting::getByKey('iso_card_4_icon', 'fa-solid fa-medal'),
                'title' => Setting::getByKey($isEn ? 'iso_card_4_title_en' : 'iso_card_4_title_vi', 'Khen Thưởng BQP'),
                'tag'   => Setting::getByKey($isEn ? 'iso_card_4_tag_en' : 'iso_card_4_tag_vi', 'Huân Chương & Danh Hiệu'),
            ],
        ];

        // 8. Careers Recruitment Banner Data
        $careersBanner = [
            'title'          => Setting::getByKey($isEn ? 'careers_banner_title_en' : 'careers_banner_title_vi', 'GIA NHẬP ĐỘI NGŨ CÔNG TY 59'),
            'desc'           => Setting::getByKey($isEn ? 'careers_banner_desc_en' : 'careers_banner_desc_vi', 'Chúng tôi luôn chào đón các kỹ sư, chuyên gia và công nhân lành nghề có tâm huyết, sẵn sàng cùng Công ty 59 kiến tạo nên những công trình vươn tầm.'),
            'items'          => $parseLines(Setting::getByKey($isEn ? 'careers_banner_items_en' : 'careers_banner_items_vi', "Kỹ sư Xây dựng Dân dụng & Công nghiệp\nKỹ sư Cầu đường, Hạ tầng kỹ thuật\nChuyên viên Kế hoạch - Vật tư - An toàn HSE")),
            'download_title' => Setting::getByKey($isEn ? 'careers_download_title_en' : 'careers_download_title_vi', 'Form Ứng Tuyển'),
            'download_desc'  => Setting::getByKey($isEn ? 'careers_download_desc_en' : 'careers_download_desc_vi', 'Tải mẫu đơn đăng ký tuyển dụng của Công ty 59'),
        ];

        // 9. Contact Section Data
        $contactSection = [
            'name'    => Setting::getByKey($isEn ? 'config_name_en' : 'config_name', 'CÔNG TY TNHH MTV 59'),
            'address' => Setting::getByKey($isEn ? 'config_address_en' : 'config_address', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'),
            'phone'   => Setting::getByKey('config_telephone', '(024) 3845 5959 - Fax: (024) 3845 5960'),
            'email'   => Setting::getByKey('config_email', 'info@company59.vn'),
            'url'     => Setting::getByKey('config_url', 'https://company59.vn'),
        ];

        $seo = $this->seoPresenter->forHome($langId);

        return view('frontend.home', compact(
            'seo',
            'slides',
            'videos',
            'heroStats',
            'videoSection',
            'videoStats',
            'evidenceSection',
            'counters',
            'featuredProjects',
            'featuredNews',
            'subsidiaries',
            'reports',
            'featuredAwards',
            'complianceSection',
            'isoCards',
            'careersBanner',
            'contactSection',
            'projectCategories',
            'langId'
        ));
    }
}
