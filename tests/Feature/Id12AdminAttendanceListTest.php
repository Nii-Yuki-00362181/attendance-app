<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 12: 勤怠一覧情報取得機能（管理者）
 */
class Id12AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $firstUser;

    private User $secondUser;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 20:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->firstUser = User::factory()->create(['name' => '山田 太郎']);
        $this->secondUser = User::factory()->create(['name' => '佐藤 花子']);
    }

    #[TestDox('その日になされた全ユーザーの勤怠情報が正確に確認できる')]
    public function test_all_users_attendance_of_the_day_is_displayed(): void
    {
        $firstRecord = $this->createRecord($this->firstUser, '2026-12-21', '09:00:00', '18:00:00');
        AttendanceBreak::factory()->for($firstRecord)->create(['break_in' => '12:00:00', 'break_out' => '13:00:00']);
        $secondRecord = $this->createRecord($this->secondUser, '2026-12-21', '08:30:00', '19:15:00');
        AttendanceBreak::factory()->for($secondRecord)->create(['break_in' => '12:00:00', 'break_out' => '12:45:00']);
        $this->createRecord($this->firstUser, '2026-12-20', '07:07:00', '16:07:00');

        $response = $this->actingAs($this->admin)->get('/admin/attendance/list');

        $response->assertOk();
        $response->assertSeeInOrder(['山田 太郎', '09:00', '18:00', '1:00', '8:00']);
        $response->assertSeeInOrder(['佐藤 花子', '08:30', '19:15', '0:45', '10:00']);
        $response->assertSee('href="'.url('/attendance/'.$firstRecord->id).'"', false);
        $response->assertSee('href="'.url('/attendance/'.$secondRecord->id).'"', false);
        $response->assertDontSee('07:07');
    }

    #[TestDox('遷移した際に現在の日付が表示される')]
    public function test_current_date_is_displayed_by_default(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/attendance/list');

        $response->assertSeeText('2026年12月21日の勤怠');
        $response->assertSee('<p class="current-day">2026/12/21</p>', false);
    }

    #[TestDox('前日を押下した時に前の日の勤怠情報が表示される')]
    public function test_previous_day_is_displayed_when_previous_link_is_clicked(): void
    {
        $this->createRecord($this->firstUser, '2026-12-21', '09:00:00', '18:00:00');
        $this->createRecord($this->secondUser, '2026-12-20', '08:20:00', '17:20:00');

        $this->actingAs($this->admin)->get('/admin/attendance/list')->assertSee('href="?date=2026-12-20"', false);

        $response = $this->get('/admin/attendance/list?date=2026-12-20');

        $response->assertSee('<p class="current-day">2026/12/20</p>', false);
        $response->assertSeeInOrder(['佐藤 花子', '08:20', '17:20']);
        $response->assertDontSee('山田 太郎');
    }

    #[TestDox('翌日を押下した時に次の日の勤怠情報が表示される')]
    public function test_next_day_is_displayed_when_next_link_is_clicked(): void
    {
        $this->createRecord($this->firstUser, '2026-12-21', '09:00:00', '18:00:00');
        $this->createRecord($this->secondUser, '2026-12-22', '08:20:00', '17:20:00');

        $this->actingAs($this->admin)->get('/admin/attendance/list')->assertSee('href="?date=2026-12-22"', false);

        $response = $this->get('/admin/attendance/list?date=2026-12-22');

        $response->assertSee('<p class="current-day">2026/12/22</p>', false);
        $response->assertSeeInOrder(['佐藤 花子', '08:20', '17:20']);
        $response->assertDontSee('山田 太郎');
    }

    private function createRecord(User $user, string $date, string $clockIn, string $clockOut): AttendanceRecord
    {
        return AttendanceRecord::factory()->for($user)->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);
    }
}
