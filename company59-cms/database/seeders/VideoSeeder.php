<?php

namespace Database\Seeders;

use App\Models\Video;
use App\Models\VideoDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class VideoSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $videos = [
            [
                'id' => 1,
                'poster' => 'images/hero/hero_banner_infrastructure.jpg',
                'type' => 'youtube',
                'script' => 'https://www.youtube-nocookie.com/embed/ScMzIvxBSi4',
                'vi_name' => 'TIMELAPSE 4K - ĐẠI DỰ ÁN HẠ TẦNG KCN & SỞ CHỈ HUY BQP',
                'vi_desc' => 'Giám sát tiến độ thi công thực tế bằng công nghệ Drone 4K và quản lý dữ liệu số.',
                'en_name' => '4K TIMELAPSE - MOD HQ & INDUSTRIAL INFRASTRUCTURE',
                'en_desc' => 'Real-time 4K Drone site monitoring and digital BIM construction management.',
                'sort' => 1,
            ],
            [
                'id' => 2,
                'poster' => 'images/hero/hero-defense-hq.jpg',
                'type' => 'youtube',
                'script' => 'https://www.youtube-nocookie.com/embed/ysz5S6PUM-U',
                'vi_name' => 'CÔNG NGHỆ THI CÔNG NỀN MÓNG & KẾT CẤU BỀN VỮNG',
                'vi_desc' => 'Hệ thống thiết bị cơ giới chuyên dụng đạt tiêu chuẩn an toàn lao động HSE Quân đội.',
                'en_name' => 'FOUNDATION & SUSTAINABLE STRUCTURAL ENGINEERING',
                'en_desc' => 'Specialized heavy machinery fleet certified under military HSE standards.',
                'sort' => 2,
            ],
        ];

        foreach ($videos as $v) {
            Video::updateOrCreate(
                ['video_id' => $v['id']],
                [
                    'image_poster' => $v['poster'],
                    'video_type' => $v['type'],
                    'youtube_script' => $v['script'],
                    'ishome' => 1,
                    'sort_order' => $v['sort'],
                    'status' => 1,
                ]
            );

            VideoDescription::updateOrCreate(
                ['video_id' => $v['id'], 'language_id' => 1],
                ['name' => $v['vi_name'], 'description' => $v['vi_desc']]
            );

            VideoDescription::updateOrCreate(
                ['video_id' => $v['id'], 'language_id' => 2],
                ['name' => $v['en_name'], 'description' => $v['en_desc']]
            );
        }
    }
}
