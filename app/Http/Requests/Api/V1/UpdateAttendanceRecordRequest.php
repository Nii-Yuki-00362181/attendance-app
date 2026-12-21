<?php

namespace App\Http\Requests\Api\V1;

use App\Models\AttendanceRecord;
use Illuminate\Validation\Rule;

class UpdateAttendanceRecordRequest extends StoreAttendanceRecordRequest
{
    /**
     * 他ユーザーの勤怠には、入力内容に関わらず先に 403 を返すため、検証の前に Policy で認可する。
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('attendanceRecord'));
    }

    /**
     * 部分更新のため、date・clock_in は送信されたときだけ検証する。
     * date の重複は対象の勤怠自身を除き、その勤怠の持ち主の中で判定する。
     * clock_in を送信しない場合、clock_out は既存の出勤時刻と比べる。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $attendanceRecord = $this->route('attendanceRecord');

        return [
            ...parent::rules(),
            'date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
                Rule::unique('attendance_records', 'date')
                    ->ignore($attendanceRecord->id)
                    ->where('user_id', $attendanceRecord->user_id),
            ],
            'clock_in' => ['sometimes', 'required', 'date_format:H:i:s'],
            'clock_out' => ['nullable', 'date_format:H:i:s', 'after:'.$this->comparisonClockIn($attendanceRecord)],
        ];
    }

    /**
     * clock_out の after ルールで比べる相手を返す。clock_in を送信した場合はその値、しない場合は既存の出勤時刻。
     */
    private function comparisonClockIn(AttendanceRecord $attendanceRecord): string
    {
        return $this->has('clock_in') ? 'clock_in' : $attendanceRecord->clock_in;
    }
}
