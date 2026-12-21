<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportRequest extends FormRequest
{
    /**
     * 誰でもリクエストできる（ログインの要否はルートのミドルウェアで判定する）。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * CSV 出力の入力のバリデーションルールを返す。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('admin_status', false)],
            'year_month' => ['required', 'date_format:Y-m'],
        ];
    }

    /**
     * CSV 出力のバリデーションエラーメッセージを返す。
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'スタッフを指定してください',
            'user_id.integer' => 'スタッフの指定が不正です',
            'user_id.exists' => '指定したスタッフが見つかりません',
            'year_month.required' => '出力する年月を指定してください',
            'year_month.date_format' => '出力する年月はYYYY-MM形式で指定してください',
        ];
    }
}
