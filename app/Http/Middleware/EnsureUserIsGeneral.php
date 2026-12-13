<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsGeneral
{
    /**
     * 一般ユーザー専用ルートに管理者が来た場合は、日次勤怠一覧へ戻す。
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->admin_status) {
            return redirect('/admin/attendance/list');
        }

        return $next($request);
    }
}
