<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * テストケース ID 3: ログイン認証機能（管理者）
 */
class Id03AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->admin()->create(['email' => 'admin@example.com', 'password' => 'password']);
    }

    public function test_メールアドレスが未入力の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertAdminLoginErrorIsShown(
            ['email' => '', 'password' => 'password'],
            'email',
            'メールアドレスを入力してください',
        );
    }

    public function test_パスワードが未入力の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertAdminLoginErrorIsShown(
            ['email' => 'admin@example.com', 'password' => ''],
            'password',
            'パスワードを入力してください',
        );
    }

    public function test_登録内容と一致しない場合_バリデーションメッセージが表示される(): void
    {
        $this->assertAdminLoginErrorIsShown(
            ['email' => 'wrong@example.com', 'password' => 'password'],
            'email',
            'ログイン情報が登録されていません',
        );
    }

    /**
     * @param  array<string, string>  $input
     */
    private function assertAdminLoginErrorIsShown(array $input, string $field, string $message): void
    {
        $response = $this->from('/admin/login')->post('/admin/login', $input);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors([$field => $message]);
        $this->get('/admin/login')->assertSeeText($message);
        $this->assertGuest();
    }
}
