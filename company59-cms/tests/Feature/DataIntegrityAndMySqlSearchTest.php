<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\Contact;
use App\Models\Equipment;
use App\Models\EquipmentDescription;
use App\Models\Formtuyendung;
use App\Models\News;
use App\Models\NewsDescription;
use App\Models\UrlAliasDescription;
use App\Models\User;
use App\Services\DataExchangeService;
use App\Services\NewsService;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * B-11 regression suite: MySQL search compatibility, alias prefix matching,
 * CSV atomicity/formula injection, audit coverage, schema indexes, orphan and
 * PII inventory checks.
 */
class DataIntegrityAndMySqlSearchTest extends TestCase
{
    protected User $admin;

    protected User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'b11-admin'],
            [
                'password' => bcrypt('password123'),
                'fullname' => 'B11 Admin',
                'email'    => 'b11-admin@example.test',
                'role'     => 'admin',
                'status'   => 1,
            ]
        );

        $this->superadmin = User::firstOrCreate(
            ['username' => 'b11-superadmin'],
            [
                'password' => bcrypt('password123'),
                'fullname' => 'B11 Superadmin',
                'email'    => 'b11-superadmin@example.test',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    // ---------------------------------------------------------------------
    // 1. MySQL search compatibility: contact.subject and equipment.origin
    // ---------------------------------------------------------------------

    public function test_contact_quick_search_uses_subject_and_never_queries_title(): void
    {
        $token = 'B11subject' . substr(uniqid(), -6);

        $contact = Contact::create([
            'fullname' => $token . ' Contact',
            'email'    => strtolower($token) . '@example.test',
            'phone'    => '0900000011',
            'subject'  => $token . ' Subject only',
            'message'  => 'Synthetic B-11 fixture.',
            'status'   => 0,
        ]);

        try {
            $queries = [];
            DB::listen(function ($query) use (&$queries) {
                $queries[] = $query->sql;
            });

            $response = $this->actingAs($this->admin)
                ->getJson('/cpanellogin/api/quick-search?q=' . urlencode($token));

            $response->assertStatus(200);
            $body = $response->getContent();

            $this->assertStringContainsString($token, $body);
            $this->assertContains('Hòm Thư Liên Hệ', array_column($response->json('results'), 'group'));

            foreach ($queries as $sql) {
                if (str_contains($sql, 'oc_contact')) {
                    $normalized = str_replace(['"', '`'], '', $sql);

                    $this->assertStringNotContainsString('title', $normalized);
                    $this->assertStringContainsString('subject', $normalized);
                }
            }
        } finally {
            $contact->delete();
        }
    }

    public function test_equipment_quick_search_uses_the_real_origin_column(): void
    {
        $token = 'B11origin' . substr(uniqid(), -6);

        $equipment = Equipment::create([
            'origin'             => $token . ' Komatsu',
            'quantity'           => 2,
            'operational_status' => 'Hoạt động',
            'status'             => 1,
            'sort_order'         => 0,
        ]);

        EquipmentDescription::create([
            'equipment_id' => $equipment->equipment_id,
            'language_id'  => 1,
            'name'         => $token . ' Excavator',
        ]);

        try {
            $queries = [];
            DB::listen(function ($query) use (&$queries) {
                $queries[] = $query->sql;
            });

            $response = $this->actingAs($this->admin)
                ->getJson('/cpanellogin/api/quick-search?q=' . urlencode($token));

            $response->assertStatus(200);
            $this->assertStringContainsString($token, $response->getContent());

            foreach ($queries as $sql) {
                if (str_contains($sql, 'oc_equipment')) {
                    $this->assertStringNotContainsString('"manufacturer"', $sql);
                }
            }
        } finally {
            EquipmentDescription::where('equipment_id', $equipment->equipment_id)->delete();
            $equipment->delete();
        }
    }

    /**
     * Static MySQL compatibility check: the schema is the source of truth and
     * the code must not reference SQLite-tolerated phantom identifiers.
     */
    public function test_source_does_not_reference_columns_missing_from_the_schema(): void
    {
        $this->assertTrue(Schema::hasColumn('contact', 'subject'));
        $this->assertFalse(Schema::hasColumn('contact', 'title'));

        $this->assertTrue(Schema::hasColumn('equipment', 'origin'));
        $this->assertFalse(Schema::hasColumn('equipment', 'manufacturer'));
        $this->assertFalse(Schema::hasColumn('equipment', 'capacity'));
        $this->assertFalse(Schema::hasColumn('equipment', 'year_made'));

        $search = file_get_contents(app_path('Http/Controllers/Admin/SearchAdminController.php'));
        $this->assertIsString($search);
        $this->assertStringContainsString("orWhere('subject'", $search);
        $this->assertStringContainsString("orWhere('origin'", $search);
        $this->assertStringNotContainsString("orWhere('title'", $search);
        $this->assertStringNotContainsString("orWhere('manufacturer'", $search);

        $exchange = file_get_contents(app_path('Services/DataExchangeService.php'));
        $this->assertIsString($exchange);
        $this->assertStringNotContainsString('manufacturer', $exchange);
        $this->assertStringNotContainsString('year_made', $exchange);
    }

    // ---------------------------------------------------------------------
    // 2. Alias prefix bug: id 1 must not delete id 10's aliases
    // ---------------------------------------------------------------------

    public function test_project_delete_does_not_remove_aliases_for_a_longer_id(): void
    {
        $project = Congtrinhxaydung::forceCreate([
            'congtrinhxaydung_id' => 9101,
            'category_id'         => 0,
            'status'              => 1,
            'sort_order'          => 0,
        ]);
        $other = Congtrinhxaydung::forceCreate([
            'congtrinhxaydung_id' => 91010,
            'category_id'         => 0,
            'status'              => 1,
            'sort_order'          => 0,
        ]);

        $ownAlias = UrlAliasDescription::create([
            'query'           => 'congtrinhxaydung_id=9101',
            'link_than_thien' => 'b11-own-9101-' . uniqid(),
            'language_id'     => 1,
        ]);
        $otherAlias = UrlAliasDescription::create([
            'query'           => 'congtrinhxaydung_id=91010',
            'link_than_thien' => 'b11-other-91010-' . uniqid(),
            'language_id'     => 1,
        ]);

        try {
            app(ProjectService::class)->deleteProject(9101);

            $this->assertDatabaseMissing('url_alias_description', ['url_alias_id' => $ownAlias->url_alias_id]);
            $this->assertDatabaseHas('url_alias_description', ['url_alias_id' => $otherAlias->url_alias_id]);
            $this->assertDatabaseHas('congtrinhxaydung', ['congtrinhxaydung_id' => 91010]);
        } finally {
            UrlAliasDescription::whereIn('url_alias_id', [$ownAlias->url_alias_id, $otherAlias->url_alias_id])->delete();
            Congtrinhxaydung::whereIn('congtrinhxaydung_id', [9101, 91010])->delete();
            CongtrinhxaydungDescription::whereIn('congtrinhxaydung_id', [9101, 91010])->delete();
        }
    }

    public function test_news_delete_does_not_remove_aliases_for_a_longer_id(): void
    {
        News::forceCreate([
            'news_id'     => 9201,
            'category_id' => 0,
            'status'      => 1,
            'sort_order'  => 0,
        ]);
        News::forceCreate([
            'news_id'     => 92010,
            'category_id' => 0,
            'status'      => 1,
            'sort_order'  => 0,
        ]);

        $ownAlias = UrlAliasDescription::create([
            'query'           => 'news_id=9201',
            'link_than_thien' => 'b11-own-9201-' . uniqid(),
            'language_id'     => 1,
        ]);
        $otherAlias = UrlAliasDescription::create([
            'query'           => 'news_id=92010',
            'link_than_thien' => 'b11-other-92010-' . uniqid(),
            'language_id'     => 1,
        ]);

        try {
            app(NewsService::class)->deleteNews(9201);

            $this->assertDatabaseMissing('url_alias_description', ['url_alias_id' => $ownAlias->url_alias_id]);
            $this->assertDatabaseHas('url_alias_description', ['url_alias_id' => $otherAlias->url_alias_id]);
            $this->assertDatabaseHas('news', ['news_id' => 92010]);
        } finally {
            UrlAliasDescription::whereIn('url_alias_id', [$ownAlias->url_alias_id, $otherAlias->url_alias_id])->delete();
            News::whereIn('news_id', [9201, 92010])->delete();
            NewsDescription::whereIn('news_id', [9201, 92010])->delete();
        }
    }

    // ---------------------------------------------------------------------
    // 3. CSV import atomicity and export formula injection
    // ---------------------------------------------------------------------

    public function test_failed_equipment_csv_import_leaves_no_partial_batch(): void
    {
        $token = 'B11csv' . substr(uniqid(), -6);
        $before = Equipment::count();
        $importAuditsBefore = AuditLog::where('action', 'bulk_import')->count();
        $failedAuditsBefore = AuditLog::where('action', 'bulk_import_failed')->count();

        $csv = "\xEF\xBB\xBF" . "Tên thiết bị (VI),Tên tiếng Anh (EN),Hãng SX,Số lượng,Thông số,Năm SX\n"
            . "{$token} A,{$token} A,Origin A,1,Spec A,2020\n"
            . "{$token} B,{$token} B,Origin B,1,Spec B,2020\n"
            . "{$token} C,{$token} C,Origin C,1,Spec C,2020\n"
            . "{$token} D,{$token} D,Origin D,1,Spec D,2020\n";

        $created = 0;
        $failAt = 3;

        Equipment::creating(function () use (&$created, &$failAt) {
            $created++;
            if ($failAt !== null && $created === $failAt) {
                throw new \RuntimeException('B-11 simulated database failure');
            }
        });

        try {
            $result = app(DataExchangeService::class)->importEquipmentCsv(
                UploadedFile::fake()->createWithContent('equipment.csv', $csv)
            );

            $this->assertFalse($result['success']);
            $this->assertSame(0, $result['imported']);
            $this->assertSame($before, Equipment::count());

            $ids = EquipmentDescription::where('name', 'like', $token . '%')->pluck('equipment_id');
            $this->assertCount(0, $ids);

            $this->assertSame($importAuditsBefore, AuditLog::where('action', 'bulk_import')->count());
            $this->assertSame($failedAuditsBefore + 1, AuditLog::where('action', 'bulk_import_failed')->count());
        } finally {
            $failAt = null;
            Equipment::where('origin', 'like', $token . '%')->delete();
            EquipmentDescription::where('name', 'like', $token . '%')->delete();
        }
    }

    public function test_successful_equipment_import_writes_origin_and_specs_to_real_columns(): void
    {
        $token = 'B11ok' . substr(uniqid(), -6);

        $csv = "\xEF\xBB\xBF" . "Tên thiết bị (VI),Tên tiếng Anh (EN),Hãng SX,Số lượng,Thông số,Năm SX\n"
            . "{$token} Name,{$token} Name EN,{$token} Origin,2,{$token} Specs,2021\n";

        try {
            $result = app(DataExchangeService::class)->importEquipmentCsv(
                UploadedFile::fake()->createWithContent('equipment.csv', $csv)
            );

            $this->assertTrue($result['success']);
            $this->assertSame(1, $result['imported']);

            $equipment = Equipment::where('origin', $token . ' Origin')->first();
            $this->assertNotNull($equipment);
            $this->assertSame(2, (int) $equipment->quantity);

            $description = EquipmentDescription::where('equipment_id', $equipment->equipment_id)
                ->where('language_id', 1)
                ->first();

            $this->assertNotNull($description);
            $this->assertSame($token . ' Name', $description->name);
            $this->assertSame($token . ' Specs', $description->specs);
        } finally {
            $equipment = Equipment::where('origin', $token . ' Origin')->first();
            if ($equipment) {
                EquipmentDescription::where('equipment_id', $equipment->equipment_id)->delete();
                $equipment->delete();
            }
        }
    }

    public function test_every_csv_export_neutralises_formula_cells(): void
    {
        $payload = '=SUM(1,1)';
        $created = [];

        try {
            $project = Congtrinhxaydung::create(['category_id' => 0, 'status' => 1]);
            CongtrinhxaydungDescription::create([
                'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                'language_id'         => 1,
                'name'                => $payload . ' project',
            ]);
            $created[] = ['projects', $project->congtrinhxaydung_id];

            $news = News::create(['category_id' => 0, 'status' => 1]);
            NewsDescription::create([
                'news_id'     => $news->news_id,
                'language_id' => 1,
                'name'        => $payload . ' news',
            ]);
            $created[] = ['news', $news->news_id];

            $equipment = Equipment::create(['quantity' => 1, 'status' => 1]);
            EquipmentDescription::create([
                'equipment_id' => $equipment->equipment_id,
                'language_id'  => 1,
                'name'         => $payload . ' equipment',
            ]);
            $created[] = ['equipment', $equipment->equipment_id];

            $candidate = Formtuyendung::create([
                'fullname' => $payload . ' candidate',
                'email'    => 'b11-formula@example.test',
                'phone'    => '0900000012',
            ]);
            $created[] = ['formtuyendung', $candidate->formtuyendung_id];

            $contact = Contact::create([
                'fullname' => $payload . ' contact',
                'email'    => 'b11-formula-contact@example.test',
                'phone'    => '0900000013',
                'subject'  => $payload . ' subject',
                'message'  => 'Synthetic B-11 fixture.',
                'status'   => 0,
            ]);
            $created[] = ['contact', $contact->contact_id];

            foreach (['projects', 'news', 'equipment', 'formtuyendung', 'contact'] as $module) {
                $response = $this->actingAs($this->admin)
                    ->get(route('admin.export.csv', $module));

                $response->assertStatus(200);
                $csv = $response->streamedContent();

                $this->assertStringContainsString("'=SUM(1,1)", $csv, $module . ' export must neutralise formulas');
                $this->assertStringNotContainsString(',=SUM(1,1)', $csv, $module . ' export leaked a raw formula');
            }

            $log = AuditLog::create([
                'username'   => $payload . ' actor',
                'action'     => $payload . ' action',
                'module'     => 'b11',
                'ip_address' => '127.0.0.1',
                'created_at' => now(),
            ]);

            $auditCsv = $this->actingAs($this->superadmin)
                ->get(route('admin.audit-logs.export'))
                ->assertStatus(200)
                ->streamedContent();

            $this->assertStringContainsString("'=SUM(1,1)", $auditCsv);
            $this->assertDatabaseHas('audit_logs', ['action' => 'audit_export']);

            $log->delete();
        } finally {
            foreach ($created as [$module, $id]) {
                match ($module) {
                    'projects' => (function () use ($id) {
                        CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->delete();
                        Congtrinhxaydung::where('congtrinhxaydung_id', $id)->delete();
                    })(),
                    'news' => (function () use ($id) {
                        NewsDescription::where('news_id', $id)->delete();
                        News::where('news_id', $id)->delete();
                    })(),
                    'equipment' => (function () use ($id) {
                        EquipmentDescription::where('equipment_id', $id)->delete();
                        Equipment::where('equipment_id', $id)->delete();
                    })(),
                    'formtuyendung' => Formtuyendung::where('formtuyendung_id', $id)->delete(),
                    'contact' => Contact::where('contact_id', $id)->delete(),
                };
            }
        }
    }

    // ---------------------------------------------------------------------
    // 4. Audit coverage for each action class
    // ---------------------------------------------------------------------

    public function test_audit_rows_are_written_for_authentication_pii_settings_export_and_delete(): void
    {
        $token = 'B11audit' . substr(uniqid(), -6);

        // Authentication failure (unauthenticated).
        $this->post('/cpanellogin/login', [
            'username' => $token,
            'password' => 'definitely-wrong',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed', 'module' => 'auth']);

        // PII view.
        $this->actingAs($this->admin)->get(route('admin.contact.index'))->assertStatus(200);
        $this->assertDatabaseHas('audit_logs', ['action' => 'pii_view', 'module' => 'contact']);

        // Settings change (non-tracking key; values are never logged).
        $this->actingAs($this->admin)->post(route('admin.settings.update'), [
            'config_slogan' => 'B-11 settings audit ' . $token,
        ])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings_updated', 'module' => 'settings']);

        // Export.
        $this->actingAs($this->admin)->get(route('admin.export.csv', 'projects'))->assertStatus(200);
        $this->assertDatabaseHas('audit_logs', ['action' => 'export', 'module' => 'data_exchange']);

        // Destructive action: single project delete through the service.
        $project = Congtrinhxaydung::create(['category_id' => 0, 'status' => 1, 'sort_order' => 0]);

        try {
            app(ProjectService::class)->deleteProject($project->congtrinhxaydung_id);
            $this->assertDatabaseHas('audit_logs', [
                'action'    => 'delete',
                'module'    => 'projects',
                'entity_id' => (string) $project->congtrinhxaydung_id,
            ]);
        } finally {
            Congtrinhxaydung::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
            CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
        }
    }

    public function test_audit_prune_refuses_to_delete_without_a_configured_policy(): void
    {
        config(['audit.retention_days' => 0, 'audit.prune_enabled' => false]);

        $this->artisan('audit:prune', ['--force' => true])
            ->expectsOutputToContain('No audit retention policy is configured')
            ->assertFailed();

        $this->artisan('audit:prune', ['--days' => 3650, '--force' => true])
            ->assertSuccessful();
    }

    // ---------------------------------------------------------------------
    // 5. Schema, orphan checks and PII inventory
    // ---------------------------------------------------------------------

    public function test_b11_indexes_exist_and_fulltext_is_provider_aware(): void
    {
        $required = [
            'idx_congtrinhxaydung_status_sort',
            'idx_news_status_sort',
            'idx_duandautu_status_sort',
            'idx_contact_status_created',
            'idx_formtuyendung_status_created',
            'idx_url_alias_description_query',
            'idx_audit_logs_action_created',
        ];

        foreach ($required as $index) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                $exists = DB::selectOne(
                    "select 1 from sqlite_master where type = 'index' and name = ? limit 1",
                    [$index]
                );
            } else {
                $exists = DB::selectOne(
                    'select 1 from information_schema.statistics where table_schema = database() and index_name = ? limit 1',
                    [$index]
                );
            }

            $this->assertNotNull($exists, "Missing index {$index}");
        }

        // SQLite has no FULLTEXT engine: ContentSearch falls back to LIKE.
        // MySQL/MariaDB use MATCH ... AGAINST only for terms of >= 3 chars.
        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->assertFalse(\App\Support\ContentSearch::canUseFullText('searchterm'));
        } else {
            $this->assertTrue(\App\Support\ContentSearch::canUseFullText('searchterm'));
            $this->assertFalse(\App\Support\ContentSearch::canUseFullText('ab'));
        }
    }

    public function test_composite_key_description_updates_persist_without_an_id_column(): void
    {
        $news = News::query()->where('status', 1)->first();
        $this->assertNotNull($news, 'seed data must contain an active news row');

        $description = NewsDescription::query()
            ->where('news_id', $news->news_id)
            ->where('language_id', 2)
            ->first();

        $this->assertNotNull($description, 'seed data must contain an English news description');

        $original = $description->name;
        $description->name = 'Composite key regression check';
        $description->save();

        $this->assertSame(
            'Composite key regression check',
            NewsDescription::query()
                ->where('news_id', $news->news_id)
                ->where('language_id', 2)
                ->value('name')
        );

        $description->name = $original;
        $description->save();
    }

    public function test_production_sql_baseline_uses_valid_varchar_lengths(): void
    {
        $sql = (string) file_get_contents(database_path('fixtures/company59_production_clean.sql'));

        $this->assertDoesNotMatchRegularExpression(
            '/\bVARCHAR\b(?!\s*\()/i',
            $sql,
            'The production baseline must not contain VARCHAR without a length; MySQL 8/MariaDB reject it.'
        );
    }

    public function test_data_integrity_command_reports_planted_orphans_and_flags(): void
    {
        $orphanId = 999999;

        DB::table('congtrinhxaydung_description')->insert([
            'congtrinhxaydung_id' => $orphanId,
            'language_id'         => 1,
            'name'                => 'B-11 orphan fixture',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        try {
            $exit = Artisan::call('cms:data-integrity', ['--json' => true, '--fail' => true]);
            $output = json_decode(Artisan::output(), true);

            $this->assertIsArray($output);
            $this->assertSame(1, $exit, 'orphans must make --fail exit non-zero');

            $check = collect($output['checks'])->firstWhere('id', 'orphan.congtrinhxaydung_description.congtrinhxaydung_id');
            $this->assertNotNull($check);
            $this->assertGreaterThanOrEqual(1, $check['count']);

            $this->assertTrue(in_array('contact.empty_message', array_column($output['checks'], 'id'), true));
            $this->assertTrue(in_array('cv.file_presence', array_column($output['checks'], 'id'), true));
            $this->assertTrue(in_array('legacy_pii.unused_store', array_column($output['checks'], 'id'), true));
            $this->assertTrue(in_array('alias.orphan_entity', array_column($output['checks'], 'id'), true));
        } finally {
            DB::table('congtrinhxaydung_description')
                ->where('congtrinhxaydung_id', $orphanId)
                ->delete();
        }
    }

    public function test_pii_inventory_document_covers_every_pii_store(): void
    {
        $path = base_path('../docs/data/PII-INVENTORY.md');
        $this->assertFileExists($path);

        $document = (string) file_get_contents($path);

        foreach ([
            'contact',
            'formtuyendung',
            'contact_enquiries',
            'job_applications',
            'audit_logs',
            'user',
            'cv_file',
        ] as $needle) {
            $this->assertStringContainsString($needle, $document, "PII inventory must mention {$needle}");
        }
    }
}
