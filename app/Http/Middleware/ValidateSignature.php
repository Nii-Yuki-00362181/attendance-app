<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ValidateSignature as Middleware;

class ValidateSignature extends Middleware
{
    /**
     * 署名の検証で無視するクエリパラメータ名。
     *
     * @var array<int, string>
     */
    protected $except = [];
}
