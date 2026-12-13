<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * 管理者専用ルートに一般ユーザーが来た場合は、勤怠登録画面へ戻す。
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->admin_status) {
            return redirect('/attendance');
        }

        return $next($request);
    }
}
