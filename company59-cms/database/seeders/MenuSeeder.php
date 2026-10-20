<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuDescription;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            [
                'menu_id' => 1, 'parent_id' => 0, 'type' => 'link', 'link' => 'gioi-thieu',
                'icon_class' => 'fa-solid fa-chevron-down', 'sort_order' => 1,
                'vi' => 'GIỚI THIỆU', 'en' => 'ABOUT US',
                'sub' => [
                    ['menu_id' => 101, 'type' => 'link', 'link' => 'lich-su-truyen-thong', 'vi' => 'Lịch sử truyền thống (1977 - 2026)', 'en' => 'Traditional History (1977 - 2026)'],
                    ['menu_id' => 102, 'type' => 'link', 'link' => 'bao-cao-nang-luc', 'vi' => 'Báo cáo số liệu năng lực', 'en' => 'Capacity Data Report'],
                    ['menu_id' => 103, 'type' => 'link', 'link' => 'ban-lanh-dao', 'vi' => 'Ban lãnh đạo', 'en' => 'Board of Directors'],
                    ['menu_id' => 104, 'type' => 'link', 'link' => 'nang-luc-thiet-bi', 'vi' => 'Năng lực cơ giới & Thiết bị', 'en' => 'Machinery & Equipment Capacity'],
                ]
            ],
            [
                'menu_id' => 2, 'parent_id' => 0, 'type' => 'link', 'link' => 'cong-ty-thanh-vien',
                'icon_class' => null, 'sort_order' => 2,
                'vi' => 'ĐƠN VỊ THÀNH VIÊN', 'en' => 'MEMBER UNITS',
            ],
            [
                'menu_id' => 3, 'parent_id' => 0, 'type' => 'link', 'link' => 'cong-trinh',
                'icon_class' => 'fa-solid fa-chevron-down', 'sort_order' => 3,
                'vi' => 'CÔNG TRÌNH XÂY DỰNG', 'en' => 'CONSTRUCTION WORKS',
                'sub' => [
                    ['menu_id' => 301, 'type' => 'link', 'link' => 'cong-trinh?cat=dan-dung', 'vi' => 'Sở chỉ huy & Công trình Dân dụng', 'en' => 'HQ & Civil Works'],
                    ['menu_id' => 302, 'type' => 'link', 'link' => 'cong-trinh?cat=ha-tang', 'vi' => 'Hạ tầng Kỹ thuật KCN', 'en' => 'Industrial Infrastructure'],
                    ['menu_id' => 303, 'type' => 'link', 'link' => 'cong-trinh?cat=cong-nghiep', 'vi' => 'Công trình Công nghiệp Hiện đại', 'en' => 'Modern Industrial Projects'],
                    ['menu_id' => 304, 'type' => 'link', 'link' => 'cong-trinh?cat=quoc-phong', 'vi' => 'Công trình Quốc phòng Đặc biệt', 'en' => 'Special Defense Works'],
                ]
            ],
            [
                'menu_id' => 4, 'parent_id' => 0, 'type' => 'link', 'link' => 'du-an-dau-tu',
                'icon_class' => null, 'sort_order' => 4,
                'vi' => 'DỰ ÁN ĐẦU TƯ', 'en' => 'INVESTMENT PROJECTS',
            ],
            [
                'menu_id' => 5, 'parent_id' => 0, 'type' => 'link', 'link' => 'tin-tuc',
                'icon_class' => null, 'sort_order' => 5,
                'vi' => 'TIN TỨC', 'en' => 'NEWS',
            ],
            [
                'menu_id' => 6, 'parent_id' => 0, 'type' => 'link', 'link' => 'tuyen-dung',
                'icon_class' => null, 'sort_order' => 6,
                'vi' => 'TUYỂN DỤNG', 'en' => 'CAREERS',
            ],
            [
                'menu_id' => 7, 'parent_id' => 0, 'type' => 'link', 'link' => 'lien-he',
                'icon_class' => null, 'sort_order' => 7,
                'vi' => 'LIÊN HỆ', 'en' => 'CONTACT US',
            ],
        ];

        foreach ($menus as $m) {
            Menu::updateOrCreate(
                ['menu_id' => $m['menu_id']],
                [
                    'parent_id' => 0, 'type' => $m['type'], 'link' => $m['link'],
                    'icon_class' => $m['icon_class'], 'sort_order' => $m['sort_order'], 'status' => 1
                ]
            );

            MenuDescription::updateOrCreate(['menu_id' => $m['menu_id'], 'language_id' => 1], ['name' => $m['vi']]);
            MenuDescription::updateOrCreate(['menu_id' => $m['menu_id'], 'language_id' => 2], ['name' => $m['en']]);

            if (isset($m['sub'])) {
                foreach ($m['sub'] as $sub) {
                    Menu::updateOrCreate(
                        ['menu_id' => $sub['menu_id']],
                        [
                            'parent_id' => $m['menu_id'], 'type' => $sub['type'], 'link' => $sub['link'],
                            'sort_order' => 1, 'status' => 1
                        ]
                    );

                    MenuDescription::updateOrCreate(['menu_id' => $sub['menu_id'], 'language_id' => 1], ['name' => $sub['vi']]);
                    MenuDescription::updateOrCreate(['menu_id' => $sub['menu_id'], 'language_id' => 2], ['name' => $sub['en']]);
                }
            }
        }
    }
}
