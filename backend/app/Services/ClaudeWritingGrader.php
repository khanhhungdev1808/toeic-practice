<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Contracts\WritingGrader;
use App\Exceptions\WritingGraderException;
use App\Models\WritingTask;
use Illuminate\Support\Facades\Storage;

/**
 * Chấm bài TOEIC Writing bằng Claude (SDK chính thức anthropic-ai/sdk).
 *
 * - Structured outputs (output_config.format = json_schema): Claude buộc phải trả đúng khuôn JSON
 *   bên dưới, backend chỉ việc json_decode, không phải đoán định dạng.
 * - Với dạng viết câu theo tranh, gửi kèm ẢNH để Claude kiểm tra câu có tả đúng tranh không.
 * - fallbacks "default": nếu model chính từ chối (stop_reason = refusal), server tự chạy lại bằng model dự phòng.
 * - Khoá API đọc từ ANTHROPIC_API_KEY trong .env (config/services.php). Mỗi lần chấm tốn một ít tiền theo token.
 */
class ClaudeWritingGrader implements WritingGrader
{
    public function __construct(private ?string $apiKey, private string $model) {}

    public function grade(WritingTask $task, array $answers): array
    {
        if (! $this->apiKey) {
            throw new WritingGraderException('Chưa cấu hình ANTHROPIC_API_KEY trong backend/.env nên chưa chấm bằng AI được.');
        }

        try {
            $message = (new Client(apiKey: $this->apiKey))->beta->messages->create(
                model: $this->model,
                maxTokens: 16000,
                system: $this->systemPrompt(),
                messages: [['role' => 'user', 'content' => $this->userContent($task, $answers)]],
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => self::schema()]],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException) {
            throw new WritingGraderException('ANTHROPIC_API_KEY không hợp lệ.');
        } catch (RateLimitException) {
            throw new WritingGraderException('Đang gửi quá nhiều yêu cầu chấm, thử lại sau ít phút.');
        } catch (APIStatusException $e) {
            throw new WritingGraderException('API chấm bài báo lỗi: '.$e->getMessage());
        } catch (APIConnectionException) {
            throw new WritingGraderException('Không kết nối được tới API chấm bài.');
        }

        if ($message->stopReason === 'refusal') {
            throw new WritingGraderException('AI từ chối chấm bài này.');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);
                if (is_array($data)) {
                    $data['max'] = $task->maxTotal(); // thang điểm do mình quyết định, không tin số AI tự ghi

                    $data['score'] = max(0, min($data['max'], (int) $data['score']));

                    return $data;
                }
            }
        }

        throw new WritingGraderException('Không đọc được kết quả chấm từ AI.');
    }

    private function systemPrompt(): string
    {
        return <<<'TXT'
        You are an experienced TOEIC Writing rater. Score strictly by the official ETS TOEIC Writing scoring guidelines:
        - Write a sentence based on a picture (questions 1-5), 0-3 points each: 3 = one sentence, uses BOTH given words correctly, grammatical, relevant to the picture; 2 = one or more grammar errors that do not hide meaning; 1 = omits a word, or not relevant to the picture; 0 = blank, not English, or unrelated.
        - Respond to a written request (email, questions 6-7), 0-4: 4 = addresses every task in the request with effective organization, appropriate tone and register, few errors; lower scores when tasks are missing or errors obscure meaning.
        - Write an opinion essay (question 8), 0-5: 5 = clear opinion, well developed with relevant reasons and examples, well organized, consistent and varied language, minor errors only.
        The learner is Vietnamese. Write "summary", "comment", "note", "tip" and "level" in Vietnamese; keep "before", "after" and "corrected" in English.
        "score" is the total for the whole task (for questions 1-5, the sum of the five sentence scores).
        "items": for questions 1-5 one entry per sentence (index starts at 1) with its 0-3 score and a corrected version; for email and essay return an empty array.
        "fixes": up to 4 of the most useful corrections, quoting the learner's sentence in "before".
        "level": one of "Tốt", "Khá", "Trung bình", "Cần cố gắng".
        TXT;
    }

    /** Nội dung gửi cho Claude: đề bài (kèm ảnh nếu là viết câu theo tranh) + bài làm */
    private function userContent(WritingTask $task, array $answers): array
    {
        $c = $task->content;
        $blocks = [];

        if ($task->type === 'sentence') {
            $blocks[] = ['type' => 'text', 'text' => "Task: Write ONE sentence about each picture using BOTH given words (word forms may change).\n"];
            foreach ($c['items'] as $i => $item) {
                $n = $i + 1;
                if (! empty($item['image_path']) && Storage::disk('public')->exists($item['image_path'])) {
                    $blocks[] = ['type' => 'image', 'source' => [
                        'type' => 'base64',
                        'mediaType' => Storage::disk('public')->mimeType($item['image_path']) ?: 'image/jpeg',
                        'data' => base64_encode(Storage::disk('public')->get($item['image_path'])),
                    ]];
                }
                $words = implode(' / ', array_column($item['words'], 'text'));
                $blocks[] = ['type' => 'text', 'text' => "Picture {$n}. Given words: {$words}\nLearner's sentence {$n}: ".trim($answers[$i] ?? '')."\n"];
            }

            return $blocks;
        }

        $prompt = $task->type === 'email'
            ? "Task: Respond to the e-mail below, completing every request in the directions.\n\nFrom: {$c['email']['from']}\nTo: {$c['email']['to']}\nSubject: {$c['email']['subject']}\n\n{$c['email']['body']}\n\nDirections: ".($c['directions'] ?? 'Respond to the e-mail.')
            : "Task: Write an opinion essay (at least 300 words).\n\nQuestion: {$c['question']}";

        return [['type' => 'text', 'text' => $prompt."\n\nLearner's answer:\n".trim($answers[0] ?? '')]];
    }

    /** Khuôn JSON bắt buộc cho kết quả chấm */
    public static function schema(): array
    {
        $str = ['type' => 'string'];

        return [
            'type' => 'object',
            'properties' => [
                'score' => ['type' => 'integer'],
                'level' => $str,
                'summary' => $str,
                'items' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['index' => ['type' => 'integer'], 'score' => ['type' => 'integer'], 'corrected' => $str, 'comment' => $str],
                    'required' => ['index', 'score', 'corrected', 'comment'],
                    'additionalProperties' => false,
                ]],
                'fixes' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['before' => $str, 'after' => $str, 'note' => $str],
                    'required' => ['before', 'after', 'note'],
                    'additionalProperties' => false,
                ]],
                'tip' => $str,
            ],
            'required' => ['score', 'level', 'summary', 'items', 'fixes', 'tip'],
            'additionalProperties' => false,
        ];
    }
}
