<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * モデルとポリシーの対応。命名規則による自動検出を使うため空にしている。
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [];

    /**
     * 認証・認可のサービスを登録する。
     */
    public function boot(): void {}
}
