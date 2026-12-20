<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * テストケース ID 1: 認証機能（一般ユーザー）
 */
class Id01RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_名前が未入力の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertRegisterErrorIsShown(['name' => ''], 'name', 'お名前を入力してください');
    }

    public function test_メールアドレスが未入力の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertRegisterErrorIsShown(['email' => ''], 'email', 'メールアドレスを入力してください');
    }

    public function test_パスワードが8文字未満の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertRegisterErrorIsShown(
            ['password' => 'pass123', 'password_confirmation' => 'pass123'],
            'password',
            'パスワードは8文字以上で入力してください',
        );
    }

    public function test_パスワードが一致しない場合_バリデーションメッセージが表示される(): void
    {
        $this->assertRegisterErrorIsShown(
            ['password_confirmation' => 'different-password'],
            'password_confirmation',
            'パスワードと一致しません',
        );
    }

    public function test_パスワードが未入力の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertRegisterErrorIsShown(['password' => ''], 'password', 'パスワードを入力してください');
    }

    public function test_フォームに内容が入力されていた場合_データが正常に保存される(): void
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
