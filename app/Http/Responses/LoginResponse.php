<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    /**
     * ログイン後、管理者は日次勤怠一覧、一般ユーザーは勤怠登録画面へ遷移させる。
     *
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return $request->user()->admin_status
            ? redirect('/admin/attendance/list')
            : redirect('/attendance');
    }
}
