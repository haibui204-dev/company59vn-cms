<?php

namespace Tests\Feature;

use App\Models\Award;
use App\Models\AwardTranslation;
use App\Models\HistoryTimeline;
use App\Models\HistoryTimelineDescription;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pilot for the shared bulk-action trait: Award and HistoryTimeline are
 * structurally similar modules and no longer duplicate their bulk methods.
 */
class MaintainabilityPilotTest extends TestCase
{
    private User $superadmin;
    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadmin = User::firstOrCreate(
            ['username' => 'pilot_superadmin_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'pilot-superadmin@test.vn',
                'fullname' => 'Pilot Superadmin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
        $this->superadmin->update(['role' => 'superadmin', 'status' => 1]);

        $this->editor = User::firstOrCreate(
            ['username' => 'pilot_editor_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'pilot-editor@test.vn',
                'fullname' => 'Pilot Editor',
                'role'     => 'editor',
                'status'   => 1,
            ]
        );
        $this->editor->update(['role' => 'editor', 'status' => 1]);
    }

    public function test_award_bulk_delete_uses_shared_trait_and_cleans_translations(): void
    {
        $award = Award::create(['year_awarded' => 2026, 'sort_order' => 1, 'is_active' => true]);
        AwardTranslation::create([
            'award_id' => $award->id,
            'locale'   => 'vi',
            'title'    => 'Pilot Award',
        ]);

        $this->actingAs($this->superadmin)
            ->post(route('admin.awards.bulk-delete'), ['ids' => [$award->id]])
            ->assertRedirect();

        $this->assertDatabaseMissing('awards', ['id' => $award->id]);
        $this->assertDatabaseMissing('award_translations', ['award_id' => $award->id]);
    }

    public function test_history_bulk_delete_uses_shared_trait_and_cleans_descriptions(): void
    {
        $timeline = HistoryTimeline::create([
            'year'       => 2026,
            'sort_order' => 1,
            'status'     => 1,
        ]);
        HistoryTimelineDescription::create([
            'timeline_id' => $timeline->timeline_id,
            'language_id' => 1,
            'title'       => 'Pilot History Milestone',
        ]);

        $this->actingAs($this->superadmin)
            ->post(route('admin.history.bulk-delete'), ['ids' => [$timeline->timeline_id]])
            ->assertRedirect();

        $this->assertDatabaseMissing('history_timeline', ['timeline_id' => $timeline->timeline_id]);
        $this->assertDatabaseMissing('history_timeline_description', ['timeline_id' => $timeline->timeline_id]);
    }

    public function test_editor_cannot_use_either_bulk_endpoint(): void
    {
        $award = Award::create(['year_awarded' => 2026, 'sort_order' => 1, 'is_active' => true]);
        $timeline = HistoryTimeline::create(['year' => 2026, 'sort_order' => 1, 'status' => 1]);

        $this->actingAs($this->editor)
            ->post(route('admin.awards.bulk-delete'), ['ids' => [$award->id]])
            ->assertStatus(403);

        $this->actingAs($this->editor)
            ->post(route('admin.history.bulk-delete'), ['ids' => [$timeline->timeline_id]])
            ->assertStatus(403);

        $this->assertDatabaseHas('awards', ['id' => $award->id]);
        $this->assertDatabaseHas('history_timeline', ['timeline_id' => $timeline->timeline_id]);

        $award->delete();
        $timeline->delete();
    }

    protected function tearDown(): void
    {
        User::whereIn('username', ['pilot_superadmin_test', 'pilot_editor_test'])
            ->update(['status' => 0]);

        parent::tearDown();
    }
}
