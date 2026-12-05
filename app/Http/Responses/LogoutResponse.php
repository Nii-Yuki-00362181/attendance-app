<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

class LogoutResponse implements LogoutResponseContract
{
    /**
     * ログアウト後、管理者画面からなら管理者ログイン画面、それ以外はログイン画面へ遷移させる。
     *
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return $request->is('admin/*')
            ? redirect('/admin/login')
            : redirect('/login');
    }
}
