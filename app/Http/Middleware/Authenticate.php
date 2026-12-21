<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * 未ログイン時の遷移先。管理者画面なら管理者ログイン画面、それ以外はログイン画面。公開API はリダイレクトせず 401 を返す。
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return null;
        }

        return $request->is('admin/*') ? '/admin/login' : '/login';
    }
}
