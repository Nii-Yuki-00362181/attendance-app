<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 1: 認証機能（一般ユーザー）
 */
class Id01RegisterTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('名前が未入力の場合、バリデーションメッセージが表示される')]
    public function test_name_required_error_is_displayed(): void
    {
        $this->assertRegisterErrorIsShown(['name' => ''], 'name', 'お名前を入力してください');
    }

    #[TestDox('メールアドレスが未入力の場合、バリデーションメッセージが表示される')]
    public function test_email_required_error_is_displayed(): void
    {
        $this->assertRegisterErrorIsShown(['email' => ''], 'email', 'メールアドレスを入力してください');
    }

    #[TestDox('パスワードが8文字未満の場合、バリデーションメッセージが表示される')]
    public function test_password_min_length_error_is_displayed(): void
    {
        $this->assertRegisterErrorIsShown(
            ['password' => 'pass123', 'password_confirmation' => 'pass123'],
            'password',
            'パスワードは8文字以上で入力してください',
        );
    }

    #[TestDox('パスワードが一致しない場合、バリデーションメッセージが表示される')]
    public function test_password_confirmation_mismatch_error_is_displayed(): void
    {
        $this->assertRegisterErrorIsShown(
            ['password_confirmation' => 'different-password'],
            'password_confirmation',
            'パスワードと一致しません',
        );
    }

    #[TestDox('パスワードが未入力の場合、バリデーションメッセージが表示される')]
    public function test_password_required_error_is_displayed(): void
    {
        $this->assertRegisterErrorIsShown(['password' => ''], 'password', 'パスワードを入力してください');
    }

    #[TestDox('フォームに内容が入力されていた場合、データが正常に保存される')]
    public function test_user_is_saved_when_form_is_valid(): void
    {
        $response = $this->post('/register', $this->validInput());

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'name' => 'テスト 太郎',
            'email' => 'test@example.com',
            'admin_status' => false,
        ]);
        $this->assertTrue(Hash::check('password123', User::where('email', 'test@example.com')->first()->password));
    }

    /**
     * @return array<string, string>
     */
    private function validInput(): array
    {
        return [
            'name' => 'テスト 太郎',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    /**
     * 一部の項目を差し替えて会員登録し、指定したエラーメッセージが会員登録画面に表示されることを確認する。
     *
     * @param  array<string, string>  $overrides
     */
    private function assertRegisterErrorIsShown(array $overrides, string $field, string $message): void
    {
        $response = $this->from('/register')->post('/register', [...$this->validInput(), ...$overrides]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([$field => $message]);
        $this->get('/register')->assertSeeText($message);
        $this->assertDatabaseCount('users', 0);
    }
}
