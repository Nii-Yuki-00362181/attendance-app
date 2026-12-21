<?php

namespace App\Http\Resources;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * 修正申請を JSON にする。時刻は保存されている HH:MM:SS のまま返す。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'new_date' => $this->new_date->format('Y-m-d'),
            'new_clock_in' => $this->getRawOriginal('new_clock_in'),
            'new_clock_out' => $this->getRawOriginal('new_clock_out'),
            'comment' => $this->comment,
            'approved_at' => $this->approved_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
