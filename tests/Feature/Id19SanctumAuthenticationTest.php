<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 19: Sanctum 認証
 */
class Id19SanctumAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private AttendanceRecord $ownRecord;

    private AttendanceRecord $otherUsersRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->ownRecord = AttendanceRecord::factory()->for($this->user)->create(['date' => '2026-12-10']);
        $this->otherUsersRecord = AttendanceRecord::factory()->create(['date' => '2026-12-10']);
    }

    #[TestDox('未認証時に書き込み系 API で 401 が返る')]
    public function test_write_api_returns_401_when_unauthenticated(): void
    {
        $url = '/api/v1/attendance-records/'.$this->ownRecord->id;
        $unauthenticated = ['message' => 'Unauthenticated.'];

        $this->postJson('/api/v1/attendance-records', ['date' => '2026-12-11', 'clock_in' => '09:00:00'])
            ->assertUnauthorized()
            ->assertExactJson($unauthenticated);
        $this->putJson($url, ['comment' => '更新'])
            ->assertUnauthorized()
            ->assertExactJson($unauthenticated);
        $this->deleteJson($url)
            ->assertUnauthorized()
            ->assertExactJson($unauthenticated);

        $this->assertDatabaseCount('attendance_records', 2);
        $this->assertDatabaseHas('attendance_records', ['id' => $this->ownRecord->id, 'comment' => null]);
    }

    #[TestDox('認証済みユーザーは自分の勤怠を更新・削除できる')]
    public function test_authenticated_user_can_update_and_delete_own_record(): void
    {
        Sanctum::actingAs($this->user, ['*']);
        $url = '/api/v1/attendance-records/'.$this->ownRecord->id;

        $this->putJson($url, ['comment' => '自分で更新'])->assertOk();
        $this->assertDatabaseHas('attendance_records', ['id' => $this->ownRecord->id, 'comment' => '自分で更新']);

        $this->deleteJson($url)->assertNoContent();
        $this->assertModelMissing($this->ownRecord);
    }

    #[TestDox('他ユーザーの勤怠を更新・削除しようとすると 403 が返る')]
    public function test_updating_or_deleting_other_users_record_returns_403(): void
    {
        Sanctum::actingAs($this->user, ['*']);
        $url = '/api/v1/attendance-records/'.$this->otherUsersRecord->id;
        $forbidden = ['error' => 'この操作を実行する権限がありません。'];

        $this->putJson($url, ['comment' => '他人が更新'])
            ->assertForbidden()
            ->assertExactJson($forbidden);
        $this->deleteJson($url)
            ->assertForbidden()
            ->assertExactJson($forbidden);

        $this->assertDatabaseHas('attendance_records', ['id' => $this->otherUsersRecord->id, 'comment' => null]);
    }
}
