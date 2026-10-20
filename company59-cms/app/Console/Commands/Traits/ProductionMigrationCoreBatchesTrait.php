<?php

namespace App\Console\Commands\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

trait ProductionMigrationCoreBatchesTrait
{
    protected function runBatch1Settings(array $data): void
    {
        $this->info("-> [Batch 1/14] Importing Locales & Settings...");
        DB::beginTransaction();
        try {
            DB::table('language')->updateOrInsert(
                ['language_id' => 1],
                ['name' => 'Tiếng Việt', 'code' => 'vi', 'locale' => 'vi-VN', 'status' => 1, 'sort_order' => 1]
            );
            DB::table('language')->updateOrInsert(
                ['language_id' => 2],
                ['name' => 'English', 'code' => 'en', 'locale' => 'en-US', 'status' => 1, 'sort_order' => 2]
            );

            $settings = [
                'config_name' => 'TỔNG CÔNG TY 59 - BỘ QUỐC PHÒNG',
                'config_email' => 'contact@company59.vn',
                'config_hotline' => '(024) 3845 5959',
                'config_address' => 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội',
                'config_address_en' => 'No. 59 Ly Nam De Street, Cua Dong Ward, Hoan Kiem District, Hanoi',
            ];
            foreach ($settings as $k => $v) {
                DB::table('setting')->updateOrInsert(
                    ['key' => $k],
                    ['value' => $v, 'group' => 'config']
                );
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 1 (Locales & Settings)', 2);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 1', $e);
            throw $e;
        }
    }

    protected function runBatch2Categories(array $data): void
    {
        $this->info("-> [Batch 2/14] Importing Categories & Translations...");
        DB::beginTransaction();
        try {
            $catCount = 0;
            foreach ($data['categories.json'] as $cat) {
                DB::table('category')->updateOrInsert(
                    ['category_id' => $cat['id']],
                    [
                        'module_type' => $cat['module'],
                        'status'      => 1,
                        'sort_order'  => $cat['id'],
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]
                );
                DB::table('category_description')->updateOrInsert(
                    ['category_id' => $cat['id'], 'language_id' => 1],
                    ['name' => $cat['name_vi'], 'description' => $cat['name_vi']]
                );
                DB::table('category_description')->updateOrInsert(
                    ['category_id' => $cat['id'], 'language_id' => 2],
                    ['name' => $cat['name_en'], 'description' => $cat['name_en']]
                );
                $catCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 2 (Categories)', $catCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 2', $e);
            throw $e;
        }
    }

    protected function runBatch3Media(array $data, string $rawMediaDir, string $targetUploads): void
    {
        $this->info("-> [Batch 3/14] Deploying Media Assets & Metadata Records...");
        DB::beginTransaction();
        try {
            $mediaCount = 0;
            foreach ($data['media.json'] as $m) {
                $sourceFile = $rawMediaDir . '/' . $m['filename'];
                $destFile = $targetUploads . '/' . $m['filename'];
                if (File::exists($sourceFile) && !File::exists($destFile)) {
                    File::copy($sourceFile, $destFile);
                }

                $filePath = 'uploads/migration_company59/' . $m['filename'];
                $existing = DB::table('media')->where('file_path', $filePath)->first();

                if (!$existing) {
                    $mId = DB::table('media')->insertGetId([
                        'uuid'       => Str::uuid()->toString(),
                        'disk'       => 'public',
                        'file_path'  => $filePath,
                        'file_name'  => $m['filename'],
                        'mime_type'  => $m['mime'],
                        'file_size'  => $m['size'],
                        'width'      => $m['width'],
                        'height'     => $m['height'],
                        'alt_text'   => pathinfo($m['filename'], PATHINFO_FILENAME),
                        'title'      => pathinfo($m['filename'], PATHINFO_FILENAME),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->auditManifest['imported_media_ids'][] = $mId;
                    $this->stats['media_imported']++;
                } else {
                    $this->stats['total_skipped']++;
                }
                $mediaCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 3 (Media)', $mediaCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 3', $e);
            throw $e;
        }
    }

    protected function runBatch4Projects(array $data): void
    {
        $this->info("-> [Batch 4/14] Importing Construction Projects & Galleries...");
        DB::beginTransaction();
        try {
            $cProjCount = 0;
            foreach ($data['projects.json'] as $p) {
                if ($p['project_type'] !== 'construction') continue;

                $existing = DB::table('congtrinhxaydung')
                    ->where('sort_order', $p['sort_order'])
                    ->first();

                $imgRelative = 'uploads/migration_company59/' . basename($p['featured_image']);

                if (!$existing) {
                    $projId = DB::table('congtrinhxaydung')->insertGetId([
                        'category_id'    => $p['category_id'],
                        'image'          => $imgRelative,
                        'investor'       => $p['investor'],
                        'location'       => $p['location'],
                        'scale'          => $p['scale'],
                        'execution_time' => $p['execution_time'],
                        'noibat'         => $p['is_featured'] ? 1 : 0,
                        'status'         => 1,
                        'sort_order'     => $p['sort_order'],
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['congtrinhxaydung'][] = $projId;
                    $this->stats['total_imported']++;
                } else {
                    $projId = $existing->congtrinhxaydung_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('congtrinhxaydung_description')->updateOrInsert(
                    ['congtrinhxaydung_id' => $projId, 'language_id' => 1],
                    [
                        'name'        => $p['title_vi'],
                        'intro'       => $p['summary'],
                        'description' => $p['content_html'],
                        'meta_title'  => $p['title_vi'],
                    ]
                );
                DB::table('congtrinhxaydung_description')->updateOrInsert(
                    ['congtrinhxaydung_id' => $projId, 'language_id' => 2],
                    [
                        'name'        => $p['title_en'],
                        'intro'       => $p['summary'],
                        'description' => $p['content_html'],
                        'meta_title'  => $p['title_en'],
                    ]
                );

                foreach ($p['gallery_images'] as $gIdx => $gImg) {
                    DB::table('congtrinhxaydung_image')->updateOrInsert(
                        ['congtrinhxaydung_id' => $projId, 'image_sort_order' => $gIdx + 1],
                        [
                            'image' => 'uploads/migration_company59/' . basename($gImg),
                            'caption' => $p['title_vi'],
                            'created_at' => now(),
                            'updated_at' => now()
                        ]
                    );
                }

                DB::table('url_alias_description')->updateOrInsert(
                    ['query' => 'congtrinhxaydung_id=' . $projId, 'language_id' => 1],
                    ['link_than_thien' => $p['slug']]
                );
                $cProjCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 4 (Construction Projects)', $cProjCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 4', $e);
            throw $e;
        }
    }

    protected function runBatch5Investments(array $data): void
    {
        $this->info("-> [Batch 5/14] Importing Investment Projects...");
        DB::beginTransaction();
        try {
            $invCount = 0;
            foreach ($data['projects.json'] as $p) {
                if ($p['project_type'] !== 'investment') continue;

                $existing = DB::table('duandautu')
                    ->where('sort_order', $p['sort_order'])
                    ->first();

                $imgRelative = 'uploads/migration_company59/' . basename($p['featured_image']);

                if (!$existing) {
                    $invId = DB::table('duandautu')->insertGetId([
                        'image'         => $imgRelative,
                        'total_capital' => $p['scale'],
                        'location'      => $p['location'],
                        'land_area'     => 'Quy mô đồng bộ',
                        'status'        => 1,
                        'sort_order'    => $p['sort_order'],
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['duandautu'][] = $invId;
                    $this->stats['total_imported']++;
                } else {
                    $invId = $existing->duandautu_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('duandautu_description')->updateOrInsert(
                    ['duandautu_id' => $invId, 'language_id' => 1],
                    [
                        'name'        => $p['title_vi'],
                        'intro'       => $p['summary'],
                        'description' => $p['content_html'],
                        'meta_title'  => $p['title_vi'],
                    ]
                );
                DB::table('duandautu_description')->updateOrInsert(
                    ['duandautu_id' => $invId, 'language_id' => 2],
                    [
                        'name'        => $p['title_en'],
                        'intro'       => $p['summary'],
                        'description' => $p['content_html'],
                        'meta_title'  => $p['title_en'],
                    ]
                );

                DB::table('url_alias_description')->updateOrInsert(
                    ['query' => 'duandautu_id=' . $invId, 'language_id' => 1],
                    ['link_than_thien' => $p['slug']]
                );
                $invCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 5 (Investment Projects)', $invCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 5', $e);
            throw $e;
        }
    }

    protected function runBatch6Leadership(array $data): void
    {
        $this->info("-> [Batch 6/14] Importing Leadership Profiles...");
        DB::beginTransaction();
        try {
            $leadCount = 0;
            foreach ($data['leadership.json'] as $l) {
                $existing = DB::table('leadership')
                    ->where('sort_order', $l['sort_order'])
                    ->first();

                $photoRel = 'uploads/migration_company59/' . basename($l['photo']);

                if (!$existing) {
                    $leadId = DB::table('leadership')->insertGetId([
                        'avatar'        => $photoRel,
                        'military_rank' => Str::before($l['name'], ' '),
                        'sort_order'    => $l['sort_order'],
                        'status'        => 1,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['leadership'][] = $leadId;
                    $this->stats['total_imported']++;
                } else {
                    $leadId = $existing->leadership_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('leadership_description')->updateOrInsert(
                    ['leadership_id' => $leadId, 'language_id' => 1],
                    [
                        'name' => $l['name'],
                        'role' => $l['position_vi'],
                        'bio'  => $l['position_vi'] . ' Tổng Công ty 59 - Bộ Quốc Phòng.'
                    ]
                );
                DB::table('leadership_description')->updateOrInsert(
                    ['leadership_id' => $leadId, 'language_id' => 2],
                    [
                        'name' => $l['name'],
                        'role' => $l['position_en'],
                        'bio'  => $l['position_en'] . ' of Company 59 - Ministry of Defense.'
                    ]
                );
                $leadCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 6 (Leadership)', $leadCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 6', $e);
            throw $e;
        }
    }

    protected function runBatch7Subsidiaries(array $data): void
    {
        $this->info("-> [Batch 7/14] Importing Member Subsidiaries...");
        DB::beginTransaction();
        try {
            $subCount = 0;
            foreach ($data['subsidiaries.json'] as $s) {
                $existing = DB::table('congtythanhvien')
                    ->where('sort_order', $s['sort_order'])
                    ->first();

                $imgRel = 'uploads/migration_company59/' . basename($s['featured_image']);

                if (!$existing) {
                    $subId = DB::table('congtythanhvien')->insertGetId([
                        'image'      => $imgRel,
                        'address'    => $s['address'],
                        'phone'      => $s['phone'],
                        'sort_order' => $s['sort_order'],
                        'status'     => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->auditManifest['imported_record_ids']['congtythanhvien'][] = $subId;
                    $this->stats['total_imported']++;
                } else {
                    $subId = $existing->congtythanhvien_id;
                    $this->stats['total_skipped']++;
                }

                DB::table('congtythanhvien_description')->updateOrInsert(
                    ['congtythanhvien_id' => $subId, 'language_id' => 1],
                    [
                        'name'        => $s['name_vi'],
                        'short_intro' => $s['summary'],
                        'description' => $s['content_html'],
                    ]
                );
                DB::table('congtythanhvien_description')->updateOrInsert(
                    ['congtythanhvien_id' => $subId, 'language_id' => 2],
                    [
                        'name'        => $s['name_en'],
                        'short_intro' => $s['summary'],
                        'description' => $s['content_html'],
                    ]
                );

                DB::table('url_alias_description')->updateOrInsert(
                    ['query' => 'congtythanhvien_id=' . $subId, 'language_id' => 1],
                    ['link_than_thien' => $s['slug']]
                );
                $subCount++;
            }
            DB::commit();
            $this->recordBatchSuccess('Batch 7 (Subsidiaries)', $subCount);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->abortBatch('Batch 7', $e);
            throw $e;
        }
    }
}
