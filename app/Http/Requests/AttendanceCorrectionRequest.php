<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

class AttendanceCorrectionRequest extends FormRequest
{
    private const CLOCK_ERROR = '出勤時間もしくは退勤時間が不適切な値です';

    private const BREAK_IN_ERROR = '休憩時間が不適切な値です';

    private const BREAK_OUT_ERROR = '休憩時間もしくは退勤時間が不適切な値です';

    /**
     * 誰でもリクエストできる（ログインの要否はルートのミドルウェアで判定する）。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 勤怠の修正（一般ユーザーの修正申請・管理者の直接修正）の入力のバリデーションルールを返す。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => ['nullable', 'string'],
            'new_clock_out' => ['nullable', 'string'],
            'new_break_in' => ['nullable', 'array'],
            'new_break_in.*' => ['nullable', 'string'],
            'new_break_out' => ['nullable', 'array'],
            'new_break_out.*' => ['nullable', 'string'],
            'comment' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * 勤怠の修正（一般ユーザーの修正申請・管理者の直接修正）のバリデーションエラーメッセージを返す。
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => '備考を記入してください',
            'comment.max' => '備考は255文字以内で入力してください',
        ];
    }

    /**
     * 出勤・退勤・休憩の時刻の形式と前後関係をまとめて検証する。
     * 出勤・退勤のエラーは画面で重複表示されないよう new_clock_in にだけ付ける。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $clockIn = self::normalizeTime($this->input('new_clock_in'));
            $clockOut = self::normalizeTime($this->input('new_clock_out'));
            $clockIsValid = $clockIn !== null && $clockOut !== null && $clockIn < $clockOut;

            if (! $clockIsValid) {
                $validator->errors()->add('new_clock_in', self::CLOCK_ERROR);
            }

            $this->breakInputs()->each(function (array $break, int $index) use ($validator, $clockIn, $clockOut, $clockIsValid): void {
                if ($break['in'] === '' && $break['out'] === '') {
                    return;
                }

                $breakIn = self::normalizeTime($break['in']);
                $breakOut = self::normalizeTime($break['out']);

                if ($break['out'] !== '' && $breakOut === null) {
                    $validator->errors()->add("new_break_out.{$index}", self::BREAK_OUT_ERROR);
                }

                if ($breakIn === null || $break['out'] === '') {
                    $validator->errors()->add("new_break_in.{$index}", self::BREAK_IN_ERROR);

                    return;
                }

                if ($clockIsValid && ($breakIn < $clockIn || $breakIn > $clockOut)) {
                    $validator->errors()->add("new_break_in.{$index}", self::BREAK_IN_ERROR);
                } elseif ($breakOut !== null && $breakOut <= $breakIn) {
                    $validator->errors()->add("new_break_in.{$index}", self::BREAK_IN_ERROR);
                }

                if ($clockIsValid && $breakOut !== null && $breakOut > $clockOut) {
                    $validator->errors()->add("new_break_out.{$index}", self::BREAK_OUT_ERROR);
                }
            });
        });
    }

    /**
     * 検証済みの入力を、保存に使う形（時刻は HH:MM）にそろえて返す。
     *
     * @return array{clock_in: string, clock_out: string, comment: string, breaks: array<int, array{break_in: string, break_out: string}>}
     */
    public function correction(): array
    {
        return [
            'clock_in' => self::normalizeTime($this->input('new_clock_in')),
            'clock_out' => self::normalizeTime($this->input('new_clock_out')),
            'comment' => $this->input('comment'),
            'breaks' => $this->breakInputs()
                ->reject(fn (array $break): bool => $break['in'] === '' && $break['out'] === '')
                ->map(fn (array $break): array => [
                    'break_in' => self::normalizeTime($break['in']),
                    'break_out' => self::normalizeTime($break['out']),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * 休憩の入力を行番号ごとに { in, out } の形で返す（未入力は空文字）。
     *
     * @return Collection<int, array{in: string, out: string}>
     */
    private function breakInputs(): Collection
    {
        $breakIns = (array) $this->input('new_break_in', []);
        $breakOuts = (array) $this->input('new_break_out', []);

        return collect(array_keys($breakIns + $breakOuts))
            ->sort()
            ->mapWithKeys(fn (int|string $index): array => [(int) $index => [
                'in' => trim((string) ($breakIns[$index] ?? '')),
                'out' => trim((string) ($breakOuts[$index] ?? '')),
            ]]);
    }

    /**
     * 「9:00」「09:00」のような時刻を HH:MM にそろえる。時刻として不正なら null。
     */
    private static function normalizeTime(?string $time): ?string
    {
        if ($time === null || ! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($time), $matches)) {
            return null;
        }

        return sprintf('%02d:%s', $matches[1], $matches[2]);
    }
}
