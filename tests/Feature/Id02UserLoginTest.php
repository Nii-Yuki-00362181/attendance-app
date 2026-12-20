<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * テストケース ID 2: ログイン認証機能（一般ユーザー）
 */
class Id02UserLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create(['email' => 'user@example.com', 'password' => 'password']);
    }

    public function test_メールアドレスが未入力の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertLoginErrorIsShown(
            ['email' => '', 'password' => 'password'],
            'email',
            'メールアドレスを入力してください',
        );
    }

    public function test_パスワードが未入力の場合_バリデーションメッセージが表示される(): void
    {
        $this->assertLoginErrorIsShown(
            ['email' => 'user@example.com', 'password' => ''],
            'password',
            'パスワードを入力してください',
        );
    }

    public function test_登録内容と一致しない場合_バリデーションメッセージが表示される(): void
    {
        $this->assertLoginErrorIsShown(
            ['email' => 'wrong@example.com', 'password' => 'password'],
            'email',
            'ログイン情報が登録されていません',
        );
    }

    /**
     * @param  array<string, string>  $input
     */
    private function assertLoginErrorIsShown(array $input, string $field, string $message): void
    {
        $response = $this->from('/login')->post('/login', $input);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([$field => $message]);
        $this->get('/login')->assertSeeText($message);
        $this->assertGuest();
    }
}
