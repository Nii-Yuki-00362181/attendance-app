<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;

class PreventRequestsDuringMaintenance extends Middleware
{
    /**
     * メンテナンスモード中でもアクセスできる URI。
     *
     * @var array<int, string>
     */
    protected $except = [];
}
