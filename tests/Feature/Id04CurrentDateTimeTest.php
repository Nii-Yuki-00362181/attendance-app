<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * テストケース ID 4: 日時取得機能
 */
class Id04CurrentDateTimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_現在の日時情報が画面表示と同じ形式で出力されている(): void
    {
        Carbon::setTestNow('2026-12-21 09:05:30');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertOk();
        $response->assertSee('value="2026年12月21日(月)"', false);
        $response->assertSee('value="09:05"', false);
    }
}
