<?php

namespace App\Console\Commands\Traits;

use Illuminate\Support\Facades\DB;

trait ProductionMigrationMediaBatchesTrait
{
    protected function runBatch8Awards(array $data): void
    {
        $this->info("-> [Batch 8/14] Importing Awards & Honors...");
        DB::beginTransaction();
        try {
            $awardCount = 0;
            foreach ($data['awards.json'] as $a) {
                $existing = DB::table('awards')
                    ->where('sort_order', $a['sort_order'])
                    ->first();

                $imgRel = 'uploads/migration_company59/' . basename($a['image']);

                if (!$existing) {
                    $awardId = DB::table('awards')->insertGetId([
                        'badge_image'   => $imgRel,
                        'awarding_body' => 'Chủ tịch nước / Bộ Quốc Phòng',
                        'year_awarded'  => (int)$a['year'],
                        'sort_order'    => $a['sort_order'],
                        'is_featured'   => true,
                        'is_active'     => true,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['awards'][] = $awardId;
                    $this->stats['total_imported']++;
                } else {
                    $awardId = $existing->id;
                    $this->stats['total_skipped']++;
                }

                DB::table('award_translations')->updateOrInsert(
                    ['award_id' => $awardId, 'locale' => 'vi'],
                    [
                        'title'       => $a['title_vi'],
                        'description' => $a['description'],
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]
                );
                DB::table('award_translations')->updateOrInsert(
                    ['award_id' => $awardId, 'locale' => 'en'],
                    [
                        'title'       => $a['title_en'],
                        'description' => $a['description'],
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]
                );
                $awardCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 8 (Awards)', $awardCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 8', $e);
            throw $e;
        }
    }

    protected function runBatch9History(array $data): void
    {
        $this->info("-> [Batch 9/14] Importing History Milestones...");
        DB::beginTransaction();
        try {
            $histCount = 0;
            foreach ($data['history.json'] as $h) {
                $existing = DB::table('history_timeline')
                    ->where('sort_order', $h['sort_order'])
                    ->first();

                $imgRel = 'uploads/migration_company59/' . basename($h['photo']);
                $yearInt = 1977;
                if (preg_match('/\b(19\d\d|20\d\d)\b/', $h['period'], $m)) {
                    $yearInt = (int)$m[1];
                }

                if (!$existing) {
                    $histId = DB::table('history_timeline')->insertGetId([
                        'year'       => $yearInt,
                        'image'      => $imgRel,
                        'sort_order' => $h['sort_order'],
                        'status'     => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['history_timeline'][] = $histId;
                    $this->stats['total_imported']++;
                } else {
                    $histId = $existing->timeline_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('history_timeline_description')->updateOrInsert(
                    ['timeline_id' => $histId, 'language_id' => 1],
                    [
                        'title'   => $h['title_vi'],
                        'summary' => $h['summary'],
                        'details' => $h['content_html']
                    ]
                );
                DB::table('history_timeline_description')->updateOrInsert(
                    ['timeline_id' => $histId, 'language_id' => 2],
                    [
                        'title'   => $h['title_en'],
                        'summary' => $h['summary'],
                        'details' => $h['content_html']
                    ]
                );
                $histCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 9 (History)', $histCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 9', $e);
            throw $e;
        }
    }

    protected function runBatch10News(array $data): void
    {
        $this->info("-> [Batch 10/14] Importing News Articles...");
        DB::beginTransaction();
        try {
            $newsCount = 0;
            foreach ($data['news.json'] as $n) {
                $existing = DB::table('news')
                    ->where('sort_order', $n['sort_order'])
                    ->first();

                $imgRel = 'uploads/migration_company59/' . basename($n['featured_image']);

                if (!$existing) {
                    $newsId = DB::table('news')->insertGetId([
                        'category_id' => $n['category_id'],
                        'image'       => $imgRel,
                        'tinhot'      => $n['is_hot'] ? 1 : 0,
                        'status'      => 1,
                        'sort_order'  => $n['sort_order'],
                        'created_at'  => $n['published_at'],
                        'updated_at'  => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['news'][] = $newsId;
                    $this->stats['total_imported']++;
                } else {
                    $newsId = $existing->news_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('news_description')->updateOrInsert(
                    ['news_id' => $newsId, 'language_id' => 1],
                    [
                        'name'        => $n['title_vi'],
                        'intro'       => $n['summary'],
                        'description' => $n['content_html'],
                        'meta_title'  => $n['title_vi'],
                    ]
                );
                DB::table('news_description')->updateOrInsert(
                    ['news_id' => $newsId, 'language_id' => 2],
                    [
                        'name'        => $n['title_en'],
                        'intro'       => $n['summary'],
                        'description' => $n['content_html'],
                        'meta_title'  => $n['title_en'],
                    ]
                );

                DB::table('url_alias_description')->updateOrInsert(
                    ['query' => 'news_id=' . $newsId, 'language_id' => 1],
                    ['link_than_thien' => $n['slug']]
                );
                $newsCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 10 (News)', $newsCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 10', $e);
            throw $e;
        }
    }

    protected function runBatch11Careers(array $data): void
    {
        $this->info("-> [Batch 11/14] Importing Careers & Vacancies...");
        DB::beginTransaction();
        try {
            $jobCount = 0;
            foreach ($data['jobs.json'] as $j) {
                $existing = DB::table('recruitment')
                    ->where('sort_order', $j['sort_order'])
                    ->first();

                if (!$existing) {
                    $jobId = DB::table('recruitment')->insertGetId([
                        'work_location' => $j['location'],
                        'salary_range'  => $j['salary'],
                        'quantity'      => $j['quantity'],
                        'deadline'      => $j['deadline'],
                        'status'        => 1,
                        'sort_order'    => $j['sort_order'],
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['recruitment'][] = $jobId;
                    $this->stats['total_imported']++;
                } else {
                    $jobId = $existing->recruitment_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('recruitment_description')->updateOrInsert(
                    ['recruitment_id' => $jobId, 'language_id' => 1],
                    [
                        'title'        => $j['title_vi'],
                        'requirements' => $j['requirements'],
                        'description'  => $j['requirements'],
                    ]
                );
                DB::table('recruitment_description')->updateOrInsert(
                    ['recruitment_id' => $jobId, 'language_id' => 2],
                    [
                        'title'        => $j['title_en'],
                        'requirements' => $j['requirements'],
                        'description'  => $j['requirements'],
                    ]
                );

                DB::table('url_alias_description')->updateOrInsert(
                    ['query' => 'recruitment_id=' . $jobId, 'language_id' => 1],
                    ['link_than_thien' => $j['slug']]
                );
                $jobCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 11 (Careers)', $jobCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 11', $e);
            throw $e;
        }
    }

    protected function runBatch12Videos(array $data): void
    {
        $this->info("-> [Batch 12/14] Importing Videos & Showcases...");
        DB::beginTransaction();
        try {
            $vidCount = 0;
            foreach ($data['videos.json'] as $v) {
                $existing = DB::table('video')
                    ->where('sort_order', $v['sort_order'])
                    ->first();

                $thumbRel = 'uploads/migration_company59/' . basename($v['thumbnail']);

                if (!$existing) {
                    $vidId = DB::table('video')->insertGetId([
                        'image_poster'   => $thumbRel,
                        'video_type'     => 'youtube',
                        'youtube_script' => $v['youtube_url'],
                        'ishome'         => 1,
                        'status'         => 1,
                        'sort_order'     => $v['sort_order'],
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['video'][] = $vidId;
                    $this->stats['total_imported']++;
                } else {
                    $vidId = $existing->video_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('video_description')->updateOrInsert(
                    ['video_id' => $vidId, 'language_id' => 1],
                    [
                        'name'        => $v['title_vi'],
                        'description' => $v['title_vi']
                    ]
                );
                DB::table('video_description')->updateOrInsert(
                    ['video_id' => $vidId, 'language_id' => 2],
                    [
                        'name'        => $v['title_en'],
                        'description' => $v['title_en']
                    ]
                );
                $vidCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 12 (Videos)', $vidCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 12', $e);
            throw $e;
        }
    }

    protected function runBatch13CorporateAbout(array $data): void
    {
        $this->info("-> [Batch 13/14] Importing Corporate About Profiles...");
        DB::beginTransaction();
        try {
            $aboutCount = 0;
            foreach ($data['company.json'] as $idx => $c) {
                $existing = DB::table('gioithieu')
                    ->where('sort_order', $idx + 1)
                    ->first();

                if (!$existing) {
                    $aboutId = DB::table('gioithieu')->insertGetId([
                        'status'     => 1,
                        'sort_order' => $idx + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['gioithieu'][] = $aboutId;
                    $this->stats['total_imported']++;
                } else {
                    $aboutId = $existing->gioithieu_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('gioithieu_description')->updateOrInsert(
                    ['gioithieu_id' => $aboutId, 'language_id' => 1],
                    [
                        'name'        => $c['title_vi'],
                        'description' => $c['content_html'],
                    ]
                );
                DB::table('gioithieu_description')->updateOrInsert(
                    ['gioithieu_id' => $aboutId, 'language_id' => 2],
                    [
                        'name'        => $c['title_en'],
                        'description' => $c['content_html'],
                    ]
                );
                $aboutCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 13 (Corporate About)', $aboutCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 13', $e);
            throw $e;
        }
    }

    protected function runBatch14Redirects(array $data): void
    {
        $this->info("-> [Batch 14/14] Configuring SEO 301 Redirect Rules...");
        DB::beginTransaction();
        try {
            $redirCount = 0;
            foreach ($data['redirects.json'] as $r) {
                DB::table('redirects')->updateOrInsert(
                    ['source_path' => $r['source_path']],
                    [
                        'target_path' => $r['target_path'],
                        'status_code' => $r['status_code'],
                        'is_active'   => 1,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]
                );
                $this->stats['redirects_created']++;
                $redirCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 14 (Redirects)', $redirCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 14', $e);
            throw $e;
        }
    }
}
