<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** Một dòng trong danh sách chọn câu của admin (cần nạp sẵn quan hệ group) */
class QuestionSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'part' => $this->part,
            'group_id' => $this->question_group_id,
            'stem' => Str::limit($this->stem ?? '', 110),
            'issues' => $this->issues(),
        ];
    }
}
