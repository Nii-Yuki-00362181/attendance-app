<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StampRequest extends FormRequest
{
    /**
     * 誰でもリクエストできる（ログインの要否はルートのミドルウェアで判定する）。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 打刻の入力のバリデーションルールを返す。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'in:clock_in,clock_out,break_in,break_out'],
        ];
    }
}
