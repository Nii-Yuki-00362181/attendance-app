<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class AttendanceRecordController extends Controller
{
    private const DEFAULT_PER_PAGE = 20;

    /**
     * 勤怠一覧を、user_id・date・month で絞り込み、日付の新しい順にページネーションして返す。
     */
    public function index(IndexAttendanceRecordRequest $request): AnonymousResourceCollection
    {
        $month = $request->validated('month');

        $attendanceRecords = AttendanceRecord::with(['user', 'breaks'])
            ->when($request->validated('user_id'), fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($request->validated('date'), fn ($query, $date) => $query->whereDate('date', $date))
            ->when($month, function ($query, string $month) {
                $firstDay = Carbon::createFromFormat('Y-m-d', $month.'-01');

                return $query->whereBetween('date', [$firstDay->toDateString(), $firstDay->copy()->endOfMonth()->toDateString()]);
            })
            ->latest('date')
            ->orderByDesc('id')
            ->paginate($request->validated('per_page', self::DEFAULT_PER_PAGE))
            ->withQueryString();

        return AttendanceRecordResource::collection($attendanceRecords);
    }

    /**
     * 勤怠詳細を、ユーザー・休憩・修正申請とあわせて返す。
     */
    public function show(AttendanceRecord $attendanceRecord): AttendanceRecordResource
    {
        return new AttendanceRecordResource($attendanceRecord->load(['user', 'breaks', 'applications']));
    }

    /**
     * 認証ユーザーの勤怠を登録し、201 で返す。
     */
    public function store(StoreAttendanceRecordRequest $request): JsonResponse
    {
        $attendanceRecord = $request->user()->attendanceRecords()->create($request->validated());

        return (new AttendanceRecordResource($attendanceRecord->load(['user', 'breaks'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * 勤怠を更新する（送信された項目のみ）。本人または管理者のみ操作できる。
     */
    public function update(UpdateAttendanceRecordRequest $request, AttendanceRecord $attendanceRecord): AttendanceRecordResource
    {
        $this->authorize('update', $attendanceRecord);

        $attendanceRecord->update($request->validated());

        return new AttendanceRecordResource($attendanceRecord->load(['user', 'breaks']));
    }

    /**
     * 勤怠を削除し、204 を返す。休憩・修正申請は外部キーの ON DELETE CASCADE で削除される。
     */
    public function destroy(AttendanceRecord $attendanceRecord): Response
    {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }
}
