<?php

namespace Tests\Feature;

use App\Models\Leadership;
use App\Models\LeadershipDescription;
use App\Models\User;
use Tests\TestCase;

class LeadershipDivisionTest extends TestCase
{
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::firstOrCreate(
            ['username' => 'admin_lead_tester'],
            [
                'email'    => 'admin_lead_tester@company59.vn',
                'fullname' => 'Admin Leadership Tester',
                'password' => bcrypt('Admin@123456'),
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    public function test_admin_can_create_leader_in_board_or_department_heads_group(): void
    {
        $payloadBoard = [
            'avatar'           => 'images/leadership/board_member.jpg',
            'leadership_group' => 'board',
            'military_rank'    => 'Đại tá',
            'vi_name'          => 'Nguyễn Văn A',
            'vi_role'          => 'Chủ tịch HĐTV',
            'en_name'          => 'Nguyen Van A',
            'en_role'          => 'Chairman of the Board',
            'experience_years' => 30,
            'projects_count'   => 40,
            'awards_count'     => 12,
            'status'           => 1,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.leadership.store'), $payloadBoard);
        $response->assertRedirect(route('admin.leadership.index'));

        $leaderBoard = Leadership::whereHas('descriptions', function ($q) {
            $q->where('name', 'Nguyễn Văn A');
        })->first();

        $this->assertNotNull($leaderBoard);
        $this->assertEquals('board', $leaderBoard->leadership_group);

        $payloadDept = [
            'avatar'           => 'images/leadership/dept_head.jpg',
            'leadership_group' => 'department_heads',
            'military_rank'    => 'Thượng tá',
            'vi_name'          => 'Trần Văn B',
            'vi_role'          => 'Trưởng phòng Kế hoạch - Kỹ thuật',
            'en_name'          => 'Tran Van B',
            'en_role'          => 'Head of Planning & Technical Division',
            'experience_years' => 20,
            'projects_count'   => 25,
            'awards_count'     => 6,
            'status'           => 1,
        ];

        $responseDept = $this->actingAs($this->admin)->post(route('admin.leadership.store'), $payloadDept);
        $responseDept->assertRedirect(route('admin.leadership.index'));

        $leaderDept = Leadership::whereHas('descriptions', function ($q) {
            $q->where('name', 'Trần Văn B');
        })->first();

        $this->assertNotNull($leaderDept);
        $this->assertEquals('department_heads', $leaderDept->leadership_group);
    }

    public function test_admin_can_update_leadership_group(): void
    {
        $leader = Leadership::create([
            'avatar'           => 'images/leadership/test_member.jpg',
            'leadership_group' => 'board',
            'status'           => 1,
        ]);

        LeadershipDescription::create([
            'leadership_id' => $leader->leadership_id,
            'language_id'   => 1,
            'name'          => 'Lãnh đạo đổi nhóm',
            'role'          => 'Phó Trưởng phòng',
        ]);

        $updatePayload = [
            'leadership_group' => 'department_heads',
            'military_rank'    => 'Trung tá',
            'vi_name'          => 'Lãnh đạo đổi nhóm',
            'vi_role'          => 'Trưởng phòng Tài chính',
            'en_name'          => 'Leader Group Switch',
            'en_role'          => 'Head of Finance',
            'status'           => 1,
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.leadership.update', $leader->leadership_id), $updatePayload);
        $response->assertRedirect(route('admin.leadership.index'));

        $leader->refresh();
        $this->assertEquals('department_heads', $leader->leadership_group);
    }

    public function test_frontend_leadership_page_renders_two_distinct_sections(): void
    {
        $boardMember = Leadership::create([
            'avatar'           => 'images/leadership/board_view.jpg',
            'leadership_group' => 'board',
            'military_rank'    => 'Đại tá',
            'status'           => 1,
        ]);

        LeadershipDescription::create([
            'leadership_id' => $boardMember->leadership_id,
            'language_id'   => 1,
            'name'          => 'Đại tá Nguyễn Đình Chức',
            'role'          => 'Chủ tịch Công ty',
        ]);

        $deptMember = Leadership::create([
            'avatar'           => 'images/leadership/dept_view.jpg',
            'leadership_group' => 'department_heads',
            'military_rank'    => 'Thượng tá',
            'status'           => 1,
        ]);

        LeadershipDescription::create([
            'leadership_id' => $deptMember->leadership_id,
            'language_id'   => 1,
            'name'          => 'Thượng tá Nguyễn Tuấn Dũng',
            'role'          => 'Trưởng phòng Chính trị',
        ]);

        $response = $this->get('/ban-lanh-dao');
        $response->assertStatus(200);
        $response->assertSee('HỘI ĐỒNG THÀNH VIÊN & BAN GIÁM ĐỐC');
        $response->assertSee('CHỈ HUY CÁC PHÒNG BAN CHỨC NĂNG');
        $response->assertSee('Đại tá Nguyễn Đình Chức');
        $response->assertSee('Thượng tá Nguyễn Tuấn Dũng');
    }
}
