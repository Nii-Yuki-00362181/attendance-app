<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * ログイン済みでログイン・会員登録画面に来た場合、管理者は日次勤怠一覧、一般ユーザーは勤怠登録画面へ遷移させる。
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                return Auth::guard($guard)->user()->admin_status
                    ? redirect('/admin/attendance/list')
                    : redirect('/attendance');
            }
        }

        return $next($request);
    }
}
