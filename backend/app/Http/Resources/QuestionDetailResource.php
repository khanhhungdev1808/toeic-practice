<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Câu hỏi KÈM đáp án và lời giải: dùng khi xem lại bài, ngân hàng câu hỏi */
class QuestionDetailResource extends QuestionResource
{
    protected bool $withSolution = true;

    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'group_id' => $this->question_group_id,
            'answer' => $this->answer,
            'transcript' => $this->transcript,
            'translation' => $this->translation,
            'explanation' => $this->explanation,
            'tip' => $this->tip,
            'vocabulary' => $this->vocabulary,
        ];
    }
}
