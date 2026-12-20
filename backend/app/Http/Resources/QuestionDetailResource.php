<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Câu hỏi KÈM đáp án và lời giải: dùng khi xem lại bài, ngân hàng câu hỏi */
class QuestionDetailResource extends QuestionResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'answer' => $this->answer,
            'translation' => $this->translation,
            'explanation' => $this->explanation,
            'tip' => $this->tip,
            'vocabulary' => $this->vocabulary,
        ];
    }
}
