<?php

namespace App\Helpers;

use App\Models\Setting;
use App\Services\LanguageService;

class BannerHelper
{
    /**
     * Define the complete list of subpages configurable in CMS
     */
    public static function getPageList(): array
    {
        return [
            'gioi_thieu' => [
                'key' => 'gioi_thieu',
                'label' => 'Giới thiệu Tổng quan',
                'route' => '/gioi-thieu',
                'default_img' => 'images/hero/hero_banner_defense_hq.jpg',
                'default_subtitle_vi' => 'Bộ Quốc Phòng — Doanh Nghiệp Quân Đội',
                'default_subtitle_en' => 'Ministry of National Defense — Military Enterprise',
                'default_title_vi' => 'GIỚI THIỆU TỔNG QUAN',
                'default_title_en' => 'CORPORATE OVERVIEW',
                'default_badge_vi' => 'BỘ QUỐC PHÒNG — TRUYỀN THỐNG TỪ 1977',
                'default_badge_en' => 'MINISTRY OF NATIONAL DEFENCE - TRADITION SINCE 1977',
                'default_p1_title_vi' => 'ISO 9001 & 45001',
                'default_p1_title_en' => 'ISO 9001 & 45001',
                'default_p1_desc_vi' => 'Hệ thống quản lý chất lượng và HSE nghiêm ngặt',
                'default_p1_desc_en' => 'Certified Quality & Occupational Safety',
                'default_p2_title_vi' => 'Năng lực Cơ giới Hùng hậu',
                'default_p2_title_en' => 'Modern Heavy Fleet',
                'default_p2_desc_vi' => 'Trang thiết bị CHLB Đức & Nhật Bản tối tân',
                'default_p2_desc_en' => 'German & Japanese high-capacity machinery',
            ],
            'ban_lanh_dao' => [
                'key' => 'ban_lanh_dao',
                'label' => 'Ban Lãnh Đạo',
                'route' => '/ban-lanh-dao',
                'default_img' => 'images/hero/hero_banner_defense_hq.jpg',
                'default_subtitle_vi' => 'Hội Đồng Thành Viên & Ban Giám Đốc',
                'default_subtitle_en' => 'Board of Members & Executive Directors',
                'default_title_vi' => 'BAN LÃNH ĐẠO CÔNG TY',
                'default_title_en' => 'BOARD OF LEADERSHIP',
                'default_sec_heading_vi' => 'ĐỘI NGŨ LÃNH ĐẠO CHỈ HUY CÔNG TY',
                'default_sec_heading_en' => 'COMPANY COMMAND & EXECUTIVE DIRECTORS',
                'default_sec_subtitle_vi' => 'Bản lĩnh chỉ huy quân đội, tư duy quản trị hiện đại, dẫn dắt Công ty 59 phát triển vững chắc.',
                'default_sec_subtitle_en' => 'Military leadership discipline combined with modern corporate management, driving sustainable development.',
            ],
            'lich_su' => [
                'key' => 'lich_su',
                'label' => 'Lịch Sử Truyền Thống',
                'route' => '/lich-su-truyen-thong',
                'default_img' => 'images/hero/hero-defense-hq.jpg',
                'default_subtitle_vi' => 'Hành Trình 49 Năm Xây Dựng & Phát Triển (1977 - 2026)',
                'default_subtitle_en' => '49 Years of Construction & Development (1977 - 2026)',
                'default_title_vi' => 'LỊCH SỬ TRUYỀN THỐNG',
                'default_title_en' => 'HERITAGE & TRADITION',
                'default_sec_heading_vi' => 'CÁC CỘT MỐC LỊCH SỬ PHÁT TRIỂN',
                'default_sec_heading_en' => 'HISTORICAL DEVELOPMENT MILESTONES',
                'default_sec_subtitle_vi' => 'Hành trình gần 50 năm xây dựng, trưởng thành và phát triển vững chắc của Công ty 59.',
                'default_sec_subtitle_en' => 'Nearly 50 years journey of construction, devotion, and sustainable development of Company 59.',
            ],
            'bao_cao_nang_luc' => [
                'key' => 'bao_cao_nang_luc',
                'label' => 'Báo Cáo Năng Lực',
                'route' => '/bao-cao-nang-luc',
                'default_img' => 'images/hero/hero_banner_civil_landmark.jpg',
                'default_subtitle_vi' => 'Hồ Sơ Năng Lực & Tài Liệu Pháp Lý',
                'default_subtitle_en' => 'Capacity Profile & Legal Credentials',
                'default_title_vi' => 'BÁO CÁO NĂNG LỰC',
                'default_title_en' => 'CAPACITY REPORTS',
                'default_sec_heading_vi' => 'HỒ SƠ NĂNG LỰC & BÁO CÁO TÀI CHÍNH',
                'default_sec_heading_en' => 'CAPACITY PROFILE & FINANCIAL REPORTS',
                'default_sec_subtitle_vi' => 'Công khai minh bạch các chỉ số năng lực kỹ thuật, nhân sự và tài chính kiểm toán.',
                'default_sec_subtitle_en' => 'Transparent disclosure of engineering capacity, specialized human resources and audited financial data.',
            ],
            'nang_luc_thiet_bi' => [
                'key' => 'nang_luc_thiet_bi',
                'label' => 'Năng Lực Thiết Bị',
                'route' => '/nang-luc-thiet-bi',
                'default_img' => 'images/hero/hero_banner_infrastructure.jpg',
                'default_subtitle_vi' => 'Dàn Xe Máy Cơ Giới & Công Nghệ Hiện Đại',
                'default_subtitle_en' => 'Heavy Machinery Fleet & Modern Technology',
                'default_title_vi' => 'NĂNG LỰC XE MÁY & THIẾT BỊ',
                'default_title_en' => 'EQUIPMENT & MACHINERY CAPACITY',
                'default_sec_heading_vi' => 'NĂNG LỰC CƠ GIỚI & THIẾT BỊ THI CÔNG',
                'default_sec_heading_en' => 'HEAVY MACHINERY & SPECIALIZED FLEET CAPACITY',
                'default_sec_subtitle_vi' => 'Trang thiết bị máy móc chuyên dùng hiện đại nhập khẩu đồng bộ từ CHLB Đức, Nhật Bản.',
                'default_sec_subtitle_en' => 'Modern specialized construction machinery synchronously imported from Germany and Japan.',
            ],
            'cong_ty_thanh_vien' => [
                'key' => 'cong_ty_thanh_vien',
                'label' => 'Đơn Vị Thành Viên',
                'route' => '/cong-ty-thanh-vien',
                'default_img' => 'images/hero/hero_banner_esg_safety.jpg',
                'default_subtitle_vi' => 'Hệ Thống Công Ty Con & Chi Nhánh',
                'default_subtitle_en' => 'Subsidiaries & Branch Network',
                'default_title_vi' => 'ĐƠN VỊ THÀNH VIÊN',
                'default_title_en' => 'SUBSIDIARIES & AFFILIATES',
                'default_sec_heading_vi' => 'MẠNG LƯỚI ĐƠN VỊ & CHI NHÁNH TRÊN TOÀN QUỐC',
                'default_sec_heading_en' => 'NATIONWIDE ENTERPRISES & OPERATIONAL NETWORK',
                'default_sec_subtitle_vi' => 'Các xí nghiệp, chi nhánh trực thuộc Công ty 59 đảm nhiệm thi công dự án khắp các vùng miền.',
                'default_sec_subtitle_en' => 'Specialized enterprises and regional branches under Company 59 executing major engineering projects.',
            ],
            'cong_trinh' => [
                'key' => 'cong_trinh',
                'label' => 'Công Trình Xây Dựng',
                'route' => '/cong-trinh',
                'default_img' => 'images/hero/hero_banner_infrastructure.jpg',
                'default_subtitle_vi' => 'Hồ Sơ Năng Lực & Dự Án Trọng Điểm',
                'default_subtitle_en' => 'Capacity Portfolio & Key Projects',
                'default_title_vi' => 'CÔNG TRÌNH XÂY DỰNG',
                'default_title_en' => 'CONSTRUCTION PROJECTS',
                'default_sec_heading_vi' => 'DANH MỤC CÔNG TRÌNH TIÊU BIỂU',
                'default_sec_heading_en' => 'FEATURED CONSTRUCTION PORTFOLIO',
                'default_sec_subtitle_vi' => 'Tổng hợp các công trình Sở chỉ huy BQP, hạ tầng KCN, công trình quốc phòng và công nghiệp.',
                'default_sec_subtitle_en' => 'Comprehensive portfolio of Defense HQ, industrial park infrastructure, defense and industrial landmarks.',
            ],
            'du_an_dau_tu' => [
                'key' => 'du_an_dau_tu',
                'label' => 'Dự Án Đầu Tư',
                'route' => '/du-an-dau-tu',
                'default_img' => 'images/hero/hero_banner_civil_landmark.jpg',
                'default_subtitle_vi' => 'Bất Động Sản, KCN & Hạ Tầng Kỹ Thuật',
                'default_subtitle_en' => 'Real Estate, Industrial Parks & Infrastructure',
                'default_title_vi' => 'DỰ ÁN ĐẦU TƯ',
                'default_title_en' => 'INVESTMENT PROJECTS',
                'default_sec_heading_vi' => 'DANH MỤC DỰ ÁN ĐẦU TƯ TRỌNG ĐIỂM',
                'default_sec_heading_en' => 'STRATEGIC REAL ESTATE & INDUSTRIAL LAND RESERVES',
                'default_sec_subtitle_vi' => 'Hệ thống quỹ đất sạch, dự án nhà ở quân đội và khu công nghiệp sinh thái quy mô lớn.',
                'default_sec_subtitle_en' => 'High-potential commercial, residential, and industrial park investment portfolio.',
            ],
            'tin_tuc' => [
                'key' => 'tin_tuc',
                'label' => 'Tin Tức & Truyền Thông',
                'route' => '/tin-tuc',
                'default_img' => 'images/hero/hero_banner_infrastructure.jpg',
                'default_subtitle_vi' => 'Thông Tin Hoạt Động & Sự Kiện Tổng Công Ty',
                'default_subtitle_en' => 'Corporate News & Operational Events',
                'default_title_vi' => 'TIN TỨC & HOẠT ĐỘNG',
                'default_title_en' => 'NEWS & ACTIVITIES',
                'default_sec_heading_vi' => 'BẢN TIN SỰ KIỆN CÔNG TY 59',
                'default_sec_heading_en' => 'COMPANY 59 EVENT HIGHLIGHTS',
                'default_sec_subtitle_vi' => 'Cập nhật liên tục các tin tức thi công, hoạt động đoàn thể và thông cáo báo chí mới nhất.',
                'default_sec_subtitle_en' => 'Continuous updates on project milestones, union activities and official press releases.',
            ],
            'tuyen_dung' => [
                'key' => 'tuyen_dung',
                'label' => 'Tuyển Dụng Nhân Tài',
                'route' => '/tuyen-dung',
                'default_img' => 'images/hero/hero_banner_esg_safety.jpg',
                'default_subtitle_vi' => 'Cơ Hội Nghề Nghiệp & Môi Trường Quân Đội Chuyên Nghiệp',
                'default_subtitle_en' => 'Career Opportunities & Military Discipline Environment',
                'default_title_vi' => 'TUYỂN DỤNG NHÂN TÀI',
                'default_title_en' => 'CAREERS & TALENT ACQUISITION',
                'default_sec_heading_vi' => 'CƠ HỘI NGHỀ NGHIỆP TẠI CÔNG TY 59',
                'default_sec_heading_en' => 'CAREER OPPORTUNITIES AT COMPANY 59',
                'default_sec_subtitle_vi' => 'Gia nhập đội ngũ cán bộ, kỹ sư và công nhân lành nghề của Bộ Quốc Phòng.',
                'default_sec_subtitle_en' => 'Join our team of dedicated military officers, engineers and skilled construction specialists.',
            ],
            'lien_he' => [
                'key' => 'lien_he',
                'label' => 'Liên Hệ & Hợp Tác',
                'route' => '/lien-he',
                'default_img' => 'images/hero/hero_banner_defense_hq.jpg',
                'default_subtitle_vi' => 'Hợp Tác Đầu Tư & Tư Vấn Dự Án',
                'default_subtitle_en' => 'Investment Partnership & Consultation',
                'default_title_vi' => 'LIÊN HỆ VỚI CHÚNG TÔI',
                'default_title_en' => 'CONTACT US',
                'default_sec_heading_vi' => 'GỬI YÊU CẦU TƯ VẤN & HỢP TÁC ĐẦU TƯ',
                'default_sec_heading_en' => 'SEND CONSULTATION & PARTNERSHIP REQUEST',
                'default_sec_subtitle_vi' => 'Đội ngũ chuyên gia Công ty 59 sẽ phản hồi và cung cấp giải pháp tối ưu trong 24h làm việc.',
                'default_sec_subtitle_en' => 'Company 59 expert team will respond and provide optimal engineering solutions within 24 business hours.',
            ],
            'tim_kiem' => [
                'key' => 'tim_kiem',
                'label' => 'Tìm Kiếm Thông Tin',
                'route' => '/tim-kiem',
                'default_img' => 'images/hero/hero_banner_defense_hq.jpg',
                'default_subtitle_vi' => 'Cổng Tra Cứu Thông Tin Công Ty 59',
                'default_subtitle_en' => 'Company 59 Information Lookup Portal',
                'default_title_vi' => 'KẾT QUẢ TÌM KIẾM',
                'default_title_en' => 'SEARCH RESULTS',
                'default_sec_heading_vi' => 'KẾT QUẢ TÌM KIẾM TỔNG HỢP',
                'default_sec_heading_en' => 'AGGREGATED SEARCH RESULTS',
                'default_sec_subtitle_vi' => 'Tra cứu nhanh chóng thông tin công trình, tin tức, năng lực và đơn vị thành viên.',
                'default_sec_subtitle_en' => 'Quickly lookup construction projects, news, capacity profile and branch network.',
            ],
        ];
    }

    /**
     * Get banner background image URL for a given subpage key
     */
    public static function getBannerUrl(string $pageKey, ?string $fallback = null): string
    {
        $raw = trim((string) Setting::getByKey("banner_{$pageKey}_img"));
        $custom = safe_media_url($raw, '');

        if ($custom !== '') {
            if (preg_match('#^https?://#i', $raw)) {
                return $custom;
            }

            // A configured runtime upload can outlive its file (failed upload,
            // restored DB, missing storage symlink). Fall back instead of
            // emitting a 404 background. Static `images/...` paths remain
            // trusted so admins can reference an asset deployed later.
            $relative = ltrim($raw, '/');
            $isRuntimeUpload = str_starts_with($relative, 'storage/')
                || str_starts_with($relative, 'uploads/');

            if (! $isRuntimeUpload || is_file(public_path($relative))) {
                return $custom;
            }
        }

        if ($fallback) {
            return safe_media_url($fallback, asset('images/hero/hero_banner_defense_hq.jpg'));
        }

        $pages = self::getPageList();
        if (isset($pages[$pageKey]['default_img'])) {
            return asset(ltrim($pages[$pageKey]['default_img'], '/'));
        }

        return asset('images/hero/hero_banner_defense_hq.jpg');
    }

    /**
     * Get configured subtitle for a given page key and language
     */
    public static function getSubtitle(string $pageKey, int $langId = 1, ?string $fallback = null): string
    {
        $langSuffix = LanguageService::isEnglish($langId) ? 'en' : 'vi';
        $custom = Setting::getByKey("banner_{$pageKey}_subtitle_{$langSuffix}");

        if (!empty($custom)) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        $pages = self::getPageList();
        $defaultKey = "default_subtitle_{$langSuffix}";
        return $pages[$pageKey][$defaultKey] ?? '';
    }

    /**
     * Get configured title for a given page key and language
     */
    public static function getTitle(string $pageKey, int $langId = 1, ?string $fallback = null): string
    {
        $langSuffix = LanguageService::isEnglish($langId) ? 'en' : 'vi';
        $custom = Setting::getByKey("banner_{$pageKey}_title_{$langSuffix}");

        if (!empty($custom)) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        $pages = self::getPageList();
        $defaultKey = "default_title_{$langSuffix}";
        return $pages[$pageKey][$defaultKey] ?? '';
    }

    /**
     * Get configured in-page section heading
     */
    public static function getSectionHeading(string $pageKey, int $langId = 1, ?string $fallback = null): string
    {
        $langSuffix = LanguageService::isEnglish($langId) ? 'en' : 'vi';
        $custom = Setting::getByKey("subpage_{$pageKey}_sec_heading_{$langSuffix}");

        if (!empty($custom)) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        $pages = self::getPageList();
        $defaultKey = "default_sec_heading_{$langSuffix}";
        return $pages[$pageKey][$defaultKey] ?? '';
    }

    /**
     * Get configured in-page section subtitle
     */
    public static function getSectionSubtitle(string $pageKey, int $langId = 1, ?string $fallback = null): string
    {
        $langSuffix = LanguageService::isEnglish($langId) ? 'en' : 'vi';
        $custom = Setting::getByKey("subpage_{$pageKey}_sec_subtitle_{$langSuffix}");

        if (!empty($custom)) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        $pages = self::getPageList();
        $defaultKey = "default_sec_subtitle_{$langSuffix}";
        return $pages[$pageKey][$defaultKey] ?? '';
    }

    /**
     * Get badge tag (e.g. for /gioi-thieu)
     */
    public static function getBadgeTag(string $pageKey, int $langId = 1, ?string $fallback = null): string
    {
        $langSuffix = LanguageService::isEnglish($langId) ? 'en' : 'vi';
        $custom = Setting::getByKey("subpage_{$pageKey}_badge_{$langSuffix}");

        if (!empty($custom)) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        $pages = self::getPageList();
        $defaultKey = "default_badge_{$langSuffix}";
        return $pages[$pageKey][$defaultKey] ?? '';
    }

    /**
     * Get Pillar 1 data for /gioi-thieu
     */
    public static function getPillar1(int $langId = 1): array
    {
        $langSuffix = LanguageService::isEnglish($langId) ? 'en' : 'vi';
        $title = Setting::getByKey("subpage_gioi_thieu_p1_title_{$langSuffix}");
        $desc = Setting::getByKey("subpage_gioi_thieu_p1_desc_{$langSuffix}");

        $pages = self::getPageList();
        $defaultTitleKey = "default_p1_title_{$langSuffix}";
        $defaultDescKey = "default_p1_desc_{$langSuffix}";

        return [
            'title' => !empty($title) ? $title : ($pages['gioi_thieu'][$defaultTitleKey] ?? 'ISO 9001 & 45001'),
            'desc'  => !empty($desc) ? $desc : ($pages['gioi_thieu'][$defaultDescKey] ?? 'Hệ thống quản lý chất lượng và HSE nghiêm ngặt'),
        ];
    }

    /**
     * Get Pillar 2 data for /gioi-thieu
     */
    public static function getPillar2(int $langId = 1): array
    {
        $langSuffix = LanguageService::isEnglish($langId) ? 'en' : 'vi';
        $title = Setting::getByKey("subpage_gioi_thieu_p2_title_{$langSuffix}");
        $desc = Setting::getByKey("subpage_gioi_thieu_p2_desc_{$langSuffix}");

        $pages = self::getPageList();
        $defaultTitleKey = "default_p2_title_{$langSuffix}";
        $defaultDescKey = "default_p2_desc_{$langSuffix}";

        return [
            'title' => !empty($title) ? $title : ($pages['gioi_thieu'][$defaultTitleKey] ?? 'Năng lực Cơ giới Hùng hậu'),
            'desc'  => !empty($desc) ? $desc : ($pages['gioi_thieu'][$defaultDescKey] ?? 'Trang thiết bị CHLB Đức & Nhật Bản tối tân'),
        ];
    }
}
