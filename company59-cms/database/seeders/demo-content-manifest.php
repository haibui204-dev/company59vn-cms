<?php

/**
 * B-03 seeder inventory and demo-content manifest.
 *
 * Every data seeder in database/seeders/ is classified here as:
 *   - real baseline : structural/reference rows that are safe in any environment
 *   - demo          : fabricated demo records or definitively fake values
 *   - unverified    : content that has not been signed off by the owner (OD-14)
 *
 * Demo and unverified seeders may only run in local/testing, and DatabaseSeeder
 * only runs them when SeederInventory::demoSeedingEnabled() allows it: always in
 * testing (the shared CI fixture), and in local only with DEMO_SEED=true or an
 * approved OD-14 owner decision. Production content is supplied by the owner
 * (OD-14) and seeded through ProductionSeeder. This file is deliberately
 * data-only so that the inventory, the environment gate and the production data
 * check all read the same source of truth.
 *
 * Do not invent production content. OD-14 remains the owner gate.
 */

use Database\Seeders\AwardSeeder;
use Database\Seeders\BaselineSettingSeeder;
use Database\Seeders\CapacityReportSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CongtrinhxaydungSeeder;
use Database\Seeders\CongtythanhvienSeeder;
use Database\Seeders\CopyrightSeeder;
use Database\Seeders\DemoDataEnrichmentSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\DuandautuSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\GioithieuSeeder;
use Database\Seeders\HeroSlideSeeder;
use Database\Seeders\HistoryTimelineSeeder;
use Database\Seeders\LangSeeder;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\LeadershipSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\ProductionSyncContentSeeder;
use Database\Seeders\RecruitmentSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\VideoSeeder;

return [
    'version' => 2,
    'updated_at' => '2026-11-17',

    'owner_decision' => [
        'id' => 'OD-14',
        'status' => 'pending',
        'summary' => 'Owner has not supplied an approved production content baseline. '
            . 'ProductionSeeder seeds structural data only and refuses to seed content until this is approved. '
            . 'Demo content is never seeded by default: testing keeps it for the shared CI fixture, and local '
            . 'requires DEMO_SEED=true (see .env.example) or this decision to be approved.',
        'approved_by' => null,
        'approved_at' => null,
    ],

    /*
     * Demo/fixture seeders run only when SeederInventory::demoSeedingEnabled()
     * allows it. `testing` always seeds them because CI builds the shared
     * database/testing.sqlite once with `migrate:fresh --seed`. `local` needs
     * the explicit DEMO_SEED=true opt-in (or an approved OD-14) and otherwise
     * seeds the real baseline below.
     */
    'environments' => [
        'demo_allowed' => ['local', 'testing'],
        'production' => ['production'],
    ],

    /*
     * Seeder inventory. "order" mirrors the historical DatabaseSeeder order.
     * real baseline seeders are structural/reference data only; they contain no
     * company claims. Everything that asserts a company fact is unverified until
     * OD-14 and is therefore gated exactly like demo content.
     */
    'seeders' => [
        LanguageSeeder::class => [
            'classification' => 'real baseline',
            'order' => 10,
            'allowed_environments' => ['local', 'testing', 'staging', 'production'],
            'owner_signoff' => 'structural',
            'reason' => 'Fixed vi/en language reference rows required by every description table.',
            'markers' => [],
        ],
        UserSeeder::class => [
            'classification' => 'real baseline',
            'order' => 20,
            'allowed_environments' => ['local', 'testing', 'staging', 'production'],
            'owner_signoff' => 'structural',
            'reason' => 'Bootstrap superadmin. In production it refuses to run without BOOTSTRAP_ADMIN_PASSWORD and never resets an existing password.',
            'markers' => [],
        ],
        DemoUserSeeder::class => [
            'classification' => 'demo',
            'order' => 30,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Creates the disposable "editor" demo account.',
            'markers' => ['editor', 'editor@company59.vn'],
        ],
        SettingSeeder::class => [
            'classification' => 'demo',
            'order' => 40,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Installs the fake G-COMPANY59 Google Analytics property and legacy company59.vn/pictures logo URLs. Contact/brand values need OD-14 approval.',
            'markers' => ['G-COMPANY59', 'company59.vn/pictures'],
        ],
        BaselineSettingSeeder::class => [
            'classification' => 'real baseline',
            'order' => 45,
            'allowed_environments' => ['local', 'testing', 'staging', 'production'],
            'owner_signoff' => 'structural',
            'reason' => 'Owner-supplied company name, contact details and localised production_sync logos. Insert-only, so it never overwrites demo or operator values, and it writes no fake analytics id or legacy picture URL.',
            'markers' => [],
        ],
        LangSeeder::class => [
            'classification' => 'real baseline',
            'order' => 50,
            'allowed_environments' => ['local', 'testing', 'staging', 'production'],
            'owner_signoff' => 'structural',
            'reason' => 'Frontend UI translation keys for the application shell.',
            'markers' => [],
        ],
        MenuSeeder::class => [
            'classification' => 'real baseline',
            'order' => 60,
            'allowed_environments' => ['local', 'testing', 'staging', 'production'],
            'owner_signoff' => 'structural',
            'reason' => 'Navigation tree and slugs; no company claims.',
            'markers' => [],
        ],
        HeroSlideSeeder::class => [
            'classification' => 'unverified',
            'order' => 70,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Marketing slides assert ISO/HSE/ESG claims and use placeholder hero images.',
            'markers' => [],
        ],
        VideoSeeder::class => [
            'classification' => 'demo',
            'order' => 80,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Embeds placeholder YouTube sample videos, not Company 59 footage.',
            'markers' => ['ScMzIvxBSi4', 'ysz5S6PUM-U'],
        ],
        CopyrightSeeder::class => [
            'classification' => 'unverified',
            'order' => 90,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Footer legal/branding claims have no owner sign-off.',
            'markers' => [],
        ],
        CategorySeeder::class => [
            'classification' => 'real baseline',
            'order' => 100,
            'allowed_environments' => ['local', 'testing', 'staging', 'production'],
            'owner_signoff' => 'structural',
            'reason' => 'Content taxonomy used by menus and listings.',
            'markers' => [],
        ],
        GioithieuSeeder::class => [
            'classification' => 'unverified',
            'order' => 110,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Company profile narrative and 49-year/ISO claims need owner verification.',
            'markers' => [],
        ],
        LeadershipSeeder::class => [
            'classification' => 'demo',
            'order' => 120,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Placeholder leadership names (Nguyen Van A / Tran Van B / Le Thi C) and fabricated project counts.',
            'markers' => ['Nguyễn Văn A', 'Nguyen Van A', 'Trần Văn B', 'Tran Van B', 'Lê Thị C', 'Le Thi C'],
        ],
        EquipmentSeeder::class => [
            'classification' => 'unverified',
            'order' => 130,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Fleet quantities, models and availability are not owner-verified.',
            'markers' => [],
        ],
        HistoryTimelineSeeder::class => [
            'classification' => 'unverified',
            'order' => 140,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Historical milestones and dates need owner verification.',
            'markers' => [],
        ],
        CapacityReportSeeder::class => [
            'classification' => 'unverified',
            'order' => 150,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Report PDFs and fabricated download counters have no owner sign-off.',
            'markers' => [],
        ],
        CongtythanhvienSeeder::class => [
            'classification' => 'unverified',
            'order' => 160,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Branch addresses, phone numbers and emails need owner verification (no PII is read by the check).',
            'markers' => [],
        ],
        CongtrinhxaydungSeeder::class => [
            'classification' => 'unverified',
            'order' => 170,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Project claims, investors, scales and stock hero images are not owner-verified.',
            'markers' => [],
        ],
        DuandautuSeeder::class => [
            'classification' => 'unverified',
            'order' => 180,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Investment capital, land area and status claims are not owner-verified.',
            'markers' => [],
        ],
        NewsSeeder::class => [
            'classification' => 'demo',
            'order' => 190,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Demo articles with legacy company59.vn/pictures image URLs.',
            'markers' => ['company59.vn/pictures'],
        ],
        RecruitmentSeeder::class => [
            'classification' => 'demo',
            'order' => 200,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Demo job adverts with sample salary bands and a sample application form.',
            'markers' => ['18 - 25 Triệu VNĐ', '15 - 22 Triệu VNĐ', '15 - 20 Triệu VNĐ'],
        ],
        AwardSeeder::class => [
            'classification' => 'unverified',
            'order' => 210,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Award claims and years need owner verification.',
            'markers' => [],
        ],
        DemoDataEnrichmentSeeder::class => [
            'classification' => 'demo',
            'order' => 220,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Adds fabricated defence-contract/award news, projects, investments, subsidiaries and capacity reports.',
            'markers' => [],
        ],
        ProductionSyncContentSeeder::class => [
            'classification' => 'unverified',
            'order' => 240,
            'allowed_environments' => ['local', 'testing'],
            'owner_signoff' => 'not_approved',
            'reason' => 'Imports the real owner-synced production_sync JSON snapshot (news, projects, investments). Real content, but not an OD-14 approved production baseline, so it is gated like unverified content.',
            'markers' => [],
        ],
    ],

    /*
     * ProductionSeeder order. Only real-baseline structural seeders are listed.
     * Content seeders are intentionally absent until OD-14 approves them.
     */
    'production_seeders' => [
        LanguageSeeder::class,
        UserSeeder::class,
        CategorySeeder::class,
        MenuSeeder::class,
        LangSeeder::class,
    ],

    /*
     * Non-demo baseline for `migrate:fresh --seed` outside production. The list
     * is explicit rather than "every real-baseline seeder" so a new structural
     * seeder must be reviewed into the baseline path. Demo and unverified
     * seeders are never part of this list.
     */
    'baseline_seeders' => [
        LanguageSeeder::class,
        UserSeeder::class,
        BaselineSettingSeeder::class,
        LangSeeder::class,
        MenuSeeder::class,
        CategorySeeder::class,
    ],

    /*
     * Owner-synced real content imported from the production_sync JSON snapshot
     * (storage/migration/company59/normalized/production_sync). Baseline-only:
     * it is not mixed into a demo seed, it is skipped when the snapshot is
     * absent, and production still requires OD-14.
     */
    'baseline_content_seeders' => [
        ProductionSyncContentSeeder::class,
    ],

    /*
     * OD-14 content baseline. Intentionally empty: the owner has not supplied an
     * approved truthful baseline. ProductionSeeder seeds production_seeders and
     * then fails until this list (and owner_decision.status) is approved by the
     * owner in a reviewed change. Never fill this with demo content.
     */
    'production_content_seeders' => [],

    /*
     * Content-only tables scanned by ProductionDataCheck for demo markers.
     * PII-bearing tables (contact, job_applications, tokens) are excluded below
     * and must never be added here.
     */
    'scan' => [
        'tables' => [
            'setting' => ['value'],
            'news' => ['image', 'image_og'],
            'news_image' => ['image'],
            'news_description' => ['name', 'intro', 'description', 'meta_title', 'meta_description'],
            'congtrinhxaydung' => ['image', 'image_og', 'investor', 'location', 'role'],
            'congtrinhxaydung_image' => ['image'],
            'congtrinhxaydung_description' => ['name', 'intro', 'description'],
            'duandautu' => ['image', 'image_og', 'location', 'project_status'],
            'duandautu_image' => ['image'],
            'duandautu_description' => ['name', 'intro', 'description'],
            'congtythanhvien' => ['logo', 'image', 'address'],
            'congtythanhvien_description' => ['name', 'short_intro', 'description'],
            'gioithieu_description' => ['name', 'description'],
            'leadership' => ['avatar', 'military_rank'],
            'leadership_description' => ['name', 'role', 'bio'],
            'equipment_description' => ['name', 'specs', 'description'],
            'history_timeline_description' => ['title', 'summary', 'details'],
            'capacity_report' => ['file_pdf'],
            'capacity_report_description' => ['title', 'description'],
            'hero_slide' => ['background_image'],
            'hero_slide_description' => ['title', 'description', 'badge_text_1', 'badge_text_2'],
            'video' => ['image_poster', 'youtube_script', 'filename_mp4', 'filename_webm'],
            'video_description' => ['name', 'description'],
            'recruitment' => ['salary_range', 'work_location'],
            'recruitment_description' => ['title', 'department', 'requirements', 'benefits', 'description'],
            'awards' => ['badge_image', 'awarding_body'],
            'award_translations' => ['title', 'description'],
            'copyright_description' => ['name', 'description'],
            'news_articles' => [],
            'news_article_translations' => ['title', 'summary', 'content', 'meta_title', 'meta_description'],
            'projects' => ['investor', 'location', 'scale', 'role'],
            'project_translations' => ['title', 'summary', 'content', 'meta_title', 'meta_description'],
            'investments' => ['total_capital', 'location', 'land_area', 'project_status'],
            'investment_translations' => ['name', 'summary', 'content', 'meta_title', 'meta_description'],
            'subsidiaries' => ['address'],
            'subsidiary_translations' => ['name', 'short_intro', 'description', 'key_projects'],
            'company_profile_translations' => ['title', 'content'],
            'leadership_member_translations' => ['fullname', 'position', 'bio'],
            'equipment_translations' => ['name', 'specs', 'description'],
            'hero_slide_translations' => ['title', 'subtitle', 'button_text'],
            'video_showcase_translations' => ['title', 'description'],
            'history_milestone_translations' => ['title', 'summary'],
            'capacity_report_translations' => ['title', 'description'],
            'job_position_translations' => ['title', 'department', 'requirements', 'benefits', 'description'],
            'ui_translations' => ['value'],
            'news_category_translations' => ['name'],
            'project_category_translations' => ['name', 'description', 'meta_title', 'meta_description'],
        ],
        'excluded_tables' => [
            'contact',
            'contact_enquiries',
            'contact_locations',
            'contact_location_translations',
            'job_applications',
            'formtuyendung',
            'personal_access_tokens',
            'password_reset_tokens',
            'audit_logs',
        ],
    ],

    /*
     * Definitive demo markers (FAIL). Each marker is a literal substring that
     * only demo/test content from this repository carries.
     */
    'markers' => [
        ['value' => 'G-COMPANY59', 'label' => 'fake Google Analytics property'],
        ['value' => 'company59.vn/pictures', 'label' => 'legacy external picture URL'],
        ['value' => 'ScMzIvxBSi4', 'label' => 'placeholder YouTube sample video'],
        ['value' => 'ysz5S6PUM-U', 'label' => 'placeholder YouTube sample video'],
        ['value' => 'Nguyễn Văn A', 'label' => 'placeholder leadership name'],
        ['value' => 'Nguyen Van A', 'label' => 'placeholder leadership name'],
        ['value' => 'Trần Văn B', 'label' => 'placeholder leadership name'],
        ['value' => 'Tran Van B', 'label' => 'placeholder leadership name'],
        ['value' => 'Lê Thị C', 'label' => 'placeholder leadership name'],
        ['value' => 'Le Thi C', 'label' => 'placeholder leadership name'],
    ],

    /*
     * Seeded demo record ranges. A range only fails when the row still carries
     * one of the seeder's signature values, so content that an owner replaces
     * in place with real material is not flagged by ID alone.
     */
    'demo_records' => [
        [
            'table' => 'news',
            'key' => 'news_id',
            'ids' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15],
            'label' => 'NewsSeeder + DemoDataEnrichmentSeeder demo articles',
            'signature' => [
                'column' => 'image',
                'values' => [
                    'https://company59.vn/pictures/news/company/2026/KTDL1.jpg',
                    'https://company59.vn/pictures/news/company/pick2026.jpg',
                    'https://company59.vn/pictures/news/company/2026/teambuild2.jpg',
                    'images/hero/hero-defense-hq.jpg',
                    'images/hero/hero-infrastructure.jpg',
                    'images/hero/hero-civil-landmark.jpg',
                ],
            ],
        ],
        [
            'table' => 'congtrinhxaydung',
            'key' => 'congtrinhxaydung_id',
            'ids' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19],
            'label' => 'CongtrinhxaydungSeeder + DemoDataEnrichmentSeeder demo works',
            'signature' => [
                'column' => 'image',
                'values' => [
                    'images/hero/hero_banner_civil_landmark.jpg',
                    'images/hero/hero_banner_defense_hq.jpg',
                    'images/hero/hero_banner_esg_safety.jpg',
                    'images/hero/hero_banner_infrastructure.jpg',
                    'images/hero/hero-civil-landmark.jpg',
                    'images/hero/hero-defense-hq.jpg',
                    'images/hero/hero-infrastructure.jpg',
                ],
            ],
        ],
        [
            'table' => 'duandautu',
            'key' => 'duandautu_id',
            'ids' => [1, 2, 3, 4, 5, 6, 7, 8],
            'label' => 'DuandautuSeeder + DemoDataEnrichmentSeeder demo investments',
            'signature' => [
                'column' => 'image',
                'values' => [
                    'images/hero/hero_banner_civil_landmark.jpg',
                    'images/hero/hero_banner_defense_hq.jpg',
                    'images/hero/hero_banner_esg_safety.jpg',
                    'images/hero/hero_banner_infrastructure.jpg',
                    'images/hero/hero-civil-landmark.jpg',
                    'images/hero/hero-defense-hq.jpg',
                ],
            ],
        ],
        [
            'table' => 'congtythanhvien',
            'key' => 'congtythanhvien_id',
            'ids' => [1, 2, 3, 4, 5, 6],
            'label' => 'CongtythanhvienSeeder + DemoDataEnrichmentSeeder demo branches',
            'signature' => [
                'column' => 'image',
                'values' => [
                    'images/hero/hero_banner_esg_safety.jpg',
                    'images/hero/hero_banner_infrastructure.jpg',
                    'images/hero/hero-civil-landmark.jpg',
                    'images/hero/hero-defense-hq.jpg',
                ],
            ],
        ],
        [
            'table' => 'capacity_report',
            'key' => 'report_id',
            'ids' => [1, 2, 3, 4],
            'label' => 'CapacityReportSeeder + DemoDataEnrichmentSeeder demo reports',
            'signature' => [
                'column' => 'file_pdf',
                'values' => [
                    'pdf/ho-so-nang-luc-2026.pdf',
                    'pdf/chung-nhan-iso-hse-2026.pdf',
                    '/storage/capacity/company59_ho_so_nang_luc_2024.pdf',
                    '/storage/capacity/company59_chung_chi_iso_9001.pdf',
                ],
            ],
        ],
        [
            'table' => 'hero_slide',
            'key' => 'hero_slide_id',
            'ids' => [1, 2, 3, 4],
            'label' => 'HeroSlideSeeder demo slides',
            'signature' => [
                'column' => 'background_image',
                'values' => [
                    'images/hero/hero_banner_civil_landmark.jpg',
                    'images/hero/hero_banner_defense_hq.jpg',
                    'images/hero/hero_banner_esg_safety.jpg',
                    'images/hero/hero_banner_infrastructure.jpg',
                ],
            ],
        ],
        [
            'table' => 'video',
            'key' => 'video_id',
            'ids' => [1, 2],
            'label' => 'VideoSeeder demo videos',
            'signature' => [
                'column' => 'youtube_script',
                'values' => [
                    'https://www.youtube-nocookie.com/embed/ScMzIvxBSi4',
                    'https://www.youtube-nocookie.com/embed/ysz5S6PUM-U',
                ],
            ],
        ],
        [
            'table' => 'leadership',
            'key' => 'leadership_id',
            'ids' => [1, 2, 3, 4],
            'label' => 'LeadershipSeeder demo leaders',
            'signature' => [
                'column' => 'avatar',
                'values' => ['images/hero/hero-defense-hq.jpg'],
            ],
        ],
        [
            'table' => 'equipment',
            'key' => 'equipment_id',
            'ids' => [1, 2, 3, 4, 5, 6, 7, 8],
            'label' => 'EquipmentSeeder demo fleet',
            'signature' => [
                'column' => 'image',
                'values' => [
                    'images/hero/hero_banner_civil_landmark.jpg',
                    'images/hero/hero_banner_defense_hq.jpg',
                    'images/hero/hero_banner_esg_safety.jpg',
                    'images/hero/hero_banner_infrastructure.jpg',
                    'images/hero/hero-civil-landmark.jpg',
                    'images/hero/hero-defense-hq.jpg',
                    'images/hero/hero-infrastructure.jpg',
                ],
            ],
        ],
        [
            'table' => 'history_timeline',
            'key' => 'timeline_id',
            'ids' => [1, 2, 3, 4],
            'label' => 'HistoryTimelineSeeder demo milestones',
            'signature' => [
                'column' => 'image',
                'values' => [
                    'images/hero/hero_banner_defense_hq.jpg',
                    'images/hero/hero_banner_infrastructure.jpg',
                    'images/hero/hero-civil-landmark.jpg',
                    'images/hero/hero-defense-hq.jpg',
                ],
            ],
        ],
        [
            'table' => 'recruitment',
            'key' => 'recruitment_id',
            'ids' => [1, 2, 3],
            'label' => 'RecruitmentSeeder demo job adverts',
            'signature' => [
                'column' => 'salary_range',
                'values' => [
                    '18 - 25 Triệu VNĐ',
                    '15 - 22 Triệu VNĐ',
                    '15 - 20 Triệu VNĐ',
                ],
            ],
        ],
    ],

    /*
     * Demo/fixture accounts. Checked against the administrative user table only;
     * candidate/contact tables are never queried.
     */
    'demo_users' => [
        'usernames' => ['editor'],
        'emails' => ['editor@company59.vn'],
        'patterns' => ['bulk_%', '%_test', 'test_%', '%_ui_%'],
    ],
];
