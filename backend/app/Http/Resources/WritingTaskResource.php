<?php

namespace App\Http\Resources;

use App\Models\WritingTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Đề Viết KHÔNG kèm bài mẫu (giống QuestionResource không kèm đáp án).
 * Bài mẫu chỉ trả về sau khi kiểm tra / nộp bài (WritingController::sample).
 */
class WritingTaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var WritingTask $task */
        $task = $this->resource;
        $c = $task->content;

        if ($task->type === 'sentence') {
            $c['items'] = array_map(fn ($item) => [
                'image_url' => self::url($item['image_path'] ?? null),
                'words' => array_column($item['words'], 'text'),
            ], $c['items'] ?? []);
        }

        return [
            'slug' => $task->slug,
            'type' => $task->type,
            'title' => $task->title,
            'level' => $task->level,
            'focus' => $task->focus,
            'rules' => $task->rules(),
            'max_total' => $task->maxTotal(),
            'content' => $c,
        ];
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
