<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 16: メール認証機能
 */
class Id16EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('会員登録後、認証メールが送信される')]
    public function test_verification_email_is_sent_after_registration(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'テスト 太郎',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/attendance');

        $user = User::where('email', 'test@example.com')->sole();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertFalse($user->hasVerifiedEmail());

        $this->get('/attendance')->assertRedirect('/email/verify');
    }

    #[TestDox('メール認証誘導画面で「認証はこちらから」ボタンを押下するとメール認証サイトに遷移する')]
    public function test_verification_link_on_prompt_leads_to_mail_site(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/email/verify');

        $response->assertOk();
        $response->assertViewIs('auth.verify-email');
        $response->assertSee('<a class="verify__link" href="http://localhost:8025" target="_blank" rel="noopener noreferrer">認証はこちらから</a>', false);
    }

    #[TestDox('メール認証サイトのメール認証を完了すると、勤怠登録画面に遷移する')]
    public function test_user_is_redirected_to_attendance_register_after_verification(): void
    {
        $user = User::factory()->unverified()->create();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        $this->actingAs($user)->get($verificationUrl)->assertRedirect('/attendance');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/attendance')->assertOk()->assertViewIs('user.attendance-register');
    }

    #[TestDox('メール認証誘導画面で「認証メールを再送する」を押下すると、認証メールが再送される')]
    public function test_verification_email_is_resent_from_prompt(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from('/email/verify')
            ->post('/email/verification-notification')
            ->assertRedirect('/email/verify');

        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/email/verify')->assertSeeText('認証メールを再送しました。');
    }
}
