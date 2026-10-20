<?php

namespace App\Console\Commands\Traits;

use App\Services\HtmlSanitizerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait LegacyEtlCorporateBatchesTrait
{
    protected function migrateInvestments(): void
    {
        $this->info('-> Migrating Investments...');
        if (!Schema::hasTable('duandautu')) return;

        $investments = DB::table('duandautu')->get();
        foreach ($investments as $inv) {
            $viDesc = DB::table('duandautu_description')
                ->where('duandautu_id', $inv->duandautu_id)
                ->where('language_id', 1)
                ->first();

            $nameVi = $viDesc->name ?? ('Du an dau tu ' . $inv->duandautu_id);
            $baseSlug = Str::slug($nameVi) ?: ('du-an-dau-tu-' . $inv->duandautu_id);
            $slug = $baseSlug;
            $counter = 1;
            while (DB::table('investments')->where('slug', $slug)->where('id', '!=', $inv->duandautu_id)->exists()) {
                $counter++;
                $slug = "{$baseSlug}-{$counter}";
            }

            $existingInv = DB::table('investments')->where('id', $inv->duandautu_id)->first();
            $mediaId = $this->getOrCreateMedia($inv->image);

            if (!$existingInv) {
                $targetInvId = DB::table('investments')->insertGetId([
                    'id'                => $inv->duandautu_id,
                    'slug'              => $slug,
                    'featured_image_id' => $mediaId,
                    'total_capital'     => $inv->total_capital ?? null,
                    'location'          => $inv->location ?? null,
                    'land_area'         => $inv->land_area ?? null,
                    'project_status'    => 'Đang triển khai',
                    'is_active'         => (bool) ($inv->status ?? 1),
                    'sort_order'        => $inv->sort_order ?? 0,
                    'created_at'        => $inv->created_at ?? now(),
                    'updated_at'        => $inv->updated_at ?? now(),
                ]);
            } else {
                $targetInvId = $existingInv->id;
            }

            $descs = DB::table('duandautu_description')
                ->where('duandautu_id', $inv->duandautu_id)
                ->get();

            foreach ($descs as $d) {
                $locale = ($d->language_id == 2) ? 'en' : 'vi';
                DB::table('investment_translations')->insertOrIgnore([
                    'investment_id'    => $targetInvId,
                    'locale'           => $locale,
                    'name'             => $d->name ?? $nameVi,
                    'summary'          => $d->intro ?? null,
                    'content'          => HtmlSanitizerService::clean($d->description ?? ''),
                    'meta_title'       => $d->meta_title ?? null,
                    'meta_description' => $d->meta_description ?? null,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        }
    }

    protected function migrateCareers(): void
    {
        $this->info('-> Migrating Careers & Applications...');
        if (!Schema::hasTable('recruitment')) return;

        $jobs = DB::table('recruitment')->get();
        foreach ($jobs as $j) {
            $viDesc = DB::table('recruitment_description')
                ->where('recruitment_id', $j->recruitment_id)
                ->where('language_id', 1)
                ->first();

            $titleVi = $viDesc->title ?? ('Vi tri tuyen dung ' . $j->recruitment_id);
            $baseSlug = Str::slug($titleVi) ?: ('tuyen-dung-' . $j->recruitment_id);
            $slug = $baseSlug;
            $counter = 1;
            while (DB::table('job_positions')->where('slug', $slug)->where('id', '!=', $j->recruitment_id)->exists()) {
                $counter++;
                $slug = "{$baseSlug}-{$counter}";
            }

            $existingJob = DB::table('job_positions')->where('id', $j->recruitment_id)->first();

            if (!$existingJob) {
                $targetJobId = DB::table('job_positions')->insertGetId([
                    'id'            => $j->recruitment_id,
                    'slug'          => $slug,
                    'quantity'      => $j->quantity ?? 1,
                    'salary_range'  => $j->salary_range ?? 'Thỏa thuận',
                    'work_location' => $j->work_location ?? 'Hà Nội',
                    'deadline'      => $j->deadline,
                    'is_active'     => (bool) ($j->status ?? 1),
                    'sort_order'    => $j->sort_order ?? 0,
                    'created_at'    => $j->created_at ?? now(),
                    'updated_at'    => $j->updated_at ?? now(),
                ]);
            } else {
                $targetJobId = $existingJob->id;
            }

            $descs = DB::table('recruitment_description')
                ->where('recruitment_id', $j->recruitment_id)
                ->get();

            foreach ($descs as $d) {
                $locale = ($d->language_id == 2) ? 'en' : 'vi';
                DB::table('job_position_translations')->insertOrIgnore([
                    'job_position_id' => $targetJobId,
                    'locale'          => $locale,
                    'title'           => $d->title ?? $titleVi,
                    'department'      => $d->department ?? null,
                    'requirements'    => $d->requirements ?? null,
                    'benefits'        => $d->benefits ?? null,
                    'description'     => HtmlSanitizerService::clean($d->description ?? ''),
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }
    }

    protected function migrateContact(): void
    {
        $this->info('-> Migrating Contact & Locations...');
        $existingHQ = DB::table('contact_locations')->where('is_headquarters', true)->first();

        if (!$existingHQ) {
            $locId = DB::table('contact_locations')->insertGetId([
                'is_headquarters' => true,
                'phone'           => '(024) 3845 5959',
                'fax'             => '(024) 3845 5960',
                'email'           => 'info@company59.vn',
                'sort_order'      => 1,
                'is_active'       => true,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
            DB::table('contact_location_translations')->insertOrIgnore([
                ['location_id' => $locId, 'locale' => 'vi', 'name' => 'Trụ sở chính Tổng Công ty 59', 'address' => 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội', 'created_at' => now(), 'updated_at' => now()],
                ['location_id' => $locId, 'locale' => 'en', 'name' => 'Company 59 Headquarters', 'address' => 'No. 59 Ly Nam De Street, Cua Dong Ward, Hoan Kiem District, Hanoi', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Schema::hasTable('contact')) {
            $contacts = DB::table('contact')->get();
            foreach ($contacts as $c) {
                DB::table('contact_enquiries')->insertOrIgnore([
                    'fullname'   => $c->fullname ?? 'Khách hàng',
                    'email'      => $c->email ?? 'info@company59.vn',
                    'phone'      => $c->phone ?? null,
                    'subject'    => $c->title ?? 'Liên hệ từ website',
                    'message'    => $c->comment ?? '',
                    'status'     => 'unread',
                    'created_at' => $c->created_at ?? now(),
                    'updated_at' => $c->updated_at ?? now(),
                ]);
            }
        }
    }

    protected function migrateCompanyProfile(): void
    {
        $this->info('-> Migrating Corporate Profiles & Showcase Modules...');
        if (Schema::hasTable('history_timeline')) {
            $milestones = DB::table('history_timeline')->get();
            foreach ($milestones as $m) {
                $existingM = DB::table('history_milestones')->where('id', $m->timeline_id)->first();
                if (!$existingM) {
                    $targetMId = DB::table('history_milestones')->insertGetId([
                        'id'         => $m->timeline_id,
                        'year'       => $m->year ?? 1993,
                        'sort_order' => $m->sort_order ?? 0,
                        'is_active'  => (bool) ($m->status ?? 1),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $targetMId = $existingM->id;
                }

                $descs = DB::table('history_timeline_description')->where('timeline_id', $m->timeline_id)->get();
                foreach ($descs as $d) {
                    $locale = ($d->language_id == 2) ? 'en' : 'vi';
                    DB::table('history_milestone_translations')->insertOrIgnore([
                        'milestone_id' => $targetMId,
                        'locale'       => $locale,
                        'title'        => $d->title ?? ('Mốc lịch sử ' . $m->year),
                        'summary'      => $d->content ?? '',
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('leadership')) {
            $leaders = DB::table('leadership')->get();
            foreach ($leaders as $l) {
                $existingL = DB::table('leadership_members')->where('id', $l->leadership_id)->first();
                $avatarId = $this->getOrCreateMedia($l->image ?? null);

                if (!$existingL) {
                    $targetLId = DB::table('leadership_members')->insertGetId([
                        'id'            => $l->leadership_id,
                        'avatar_id'     => $avatarId,
                        'military_rank' => $l->rank ?? 'Đại tá',
                        'sort_order'    => $l->sort_order ?? 0,
                        'is_active'     => (bool) ($l->status ?? 1),
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                } else {
                    $targetLId = $existingL->id;
                }

                $descs = DB::table('leadership_description')->where('leadership_id', $l->leadership_id)->get();
                foreach ($descs as $d) {
                    $locale = ($d->language_id == 2) ? 'en' : 'vi';
                    DB::table('leadership_member_translations')->insertOrIgnore([
                        'member_id'  => $targetLId,
                        'locale'     => $locale,
                        'fullname'   => $d->name ?? 'Cán bộ chỉ huy',
                        'position'   => $d->position ?? 'Lãnh đạo',
                        'bio'        => $d->bio ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('congtythanhvien')) {
            $subs = DB::table('congtythanhvien')->get();
            foreach ($subs as $s) {
                $viDesc = DB::table('congtythanhvien_description')
                    ->where('congtythanhvien_id', $s->congtythanhvien_id)
                    ->where('language_id', 1)
                    ->first();

                $nameVi = $viDesc->name ?? ('Don vi thanh vien ' . $s->congtythanhvien_id);
                $slug = Str::slug($nameVi) ?: ('don-vi-' . $s->congtythanhvien_id);

                $existingSub = DB::table('subsidiaries')->where('id', $s->congtythanhvien_id)->first();

                if (!$existingSub) {
                    $targetSubId = DB::table('subsidiaries')->insertGetId([
                        'id'         => $s->congtythanhvien_id,
                        'slug'       => $slug,
                        'region'     => 'mien-bac',
                        'phone'      => $s->phone ?? null,
                        'email'      => $s->email ?? null,
                        'address'    => $s->address ?? null,
                        'sort_order' => $s->sort_order ?? 0,
                        'is_active'  => (bool) ($s->status ?? 1),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $targetSubId = $existingSub->id;
                }

                $descs = DB::table('congtythanhvien_description')->where('congtythanhvien_id', $s->congtythanhvien_id)->get();
                foreach ($descs as $d) {
                    $locale = ($d->language_id == 2) ? 'en' : 'vi';
                    DB::table('subsidiary_translations')->insertOrIgnore([
                        'subsidiary_id' => $targetSubId,
                        'locale'        => $locale,
                        'name'          => $d->name ?? $nameVi,
                        'short_intro'   => $d->intro ?? null,
                        'description'   => HtmlSanitizerService::clean($d->description ?? ''),
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                }
            }
        }
    }

    protected function migrateRbacAndUsers(): void
    {
        $this->info('-> Migrating RBAC Roles & Administrative Users...');
        $roles = [
            ['id' => 1, 'name' => 'superadmin', 'display_name' => 'Tổng Giám đốc / Super Admin', 'description' => 'Toàn quyền quản trị hệ thống'],
            ['id' => 2, 'name' => 'admin',      'display_name' => 'Quản trị viên',               'description' => 'Quản trị nội dung và nghiệp vụ'],
            ['id' => 3, 'name' => 'editor',     'display_name' => 'Biên tập viên',               'description' => 'Biên tập bài viết và hình ảnh'],
        ];

        foreach ($roles as $r) {
            DB::table('roles')->insertOrIgnore(array_merge($r, ['created_at' => now(), 'updated_at' => now()]));
        }

        if (Schema::hasTable('user')) {
            $users = DB::table('user')->get();
            foreach ($users as $u) {
                $roleId = match ($u->role) {
                    'superadmin' => 1,
                    'admin'      => 2,
                    default      => 3,
                };

                DB::table('user_roles')->insertOrIgnore([
                    'user_id'    => $u->user_id,
                    'role_id'    => $roleId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    protected function migrateStaticRedirects(): void
    {
        $this->info('-> Seeding 301 Static SEO Redirect Map...');
        $staticMap = [
            '/gioi-thieu.html'           => '/gioi-thieu',
            '/about.html'                => '/gioi-thieu',
            '/lich-su-truyen-thong.html' => '/lich-su-truyen-thong',
            '/ban-lanh-dao.html'         => '/ban-lanh-dao',
            '/bao-cao-nang-luc.html'     => '/bao-cao-nang-luc',
            '/nang-luc-thiet-bi.html'    => '/nang-luc-thiet-bi',
            '/cong-trinh-xay-dung.html'  => '/cong-trinh',
            '/du-an-dau-tu.html'         => '/du-an-dau-tu',
            '/cong-ty-thanh-vien.html'   => '/cong-ty-thanh-vien',
            '/tin-tuc.html'              => '/tin-tuc',
            '/tuyen-dung.html'           => '/tuyen-dung',
            '/careers.html'              => '/tuyen-dung',
            '/lien-he.html'              => '/lien-he',
            '/contact.html'              => '/lien-he',
            '/search.html'               => '/tim-kiem',
        ];

        foreach ($staticMap as $source => $target) {
            DB::table('redirects')->insertOrIgnore([
                'source_path' => $source,
                'target_path' => $target,
                'status_code' => 301,
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }
}
