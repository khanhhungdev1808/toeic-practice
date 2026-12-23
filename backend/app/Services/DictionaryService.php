<?php

namespace App\Services;

use App\Models\DictionaryEntry;
use App\Models\Topic;
use App\Models\User;
use App\Models\Word;

/**
 * Tra một từ tiếng Anh: ưu tiên kho từ TOEIC (bảng words, có chủ đề và ví dụ), kèm thêm từ điển lớn.
 * Từ trong bài thường bị chia (studies, stopped...) nên thử lần lượt các dạng gốc có thể có.
 */
class DictionaryService
{
    private const IRREGULAR = [
        'was' => 'be', 'were' => 'be', 'been' => 'be', 'am' => 'be', 'is' => 'be', 'are' => 'be', 'has' => 'have', 'had' => 'have',
        'did' => 'do', 'done' => 'do', 'went' => 'go', 'gone' => 'go', 'made' => 'make', 'said' => 'say', 'took' => 'take', 'taken' => 'take',
        'got' => 'get', 'gotten' => 'get', 'gave' => 'give', 'given' => 'give', 'came' => 'come', 'saw' => 'see', 'seen' => 'see',
        'knew' => 'know', 'known' => 'know', 'thought' => 'think', 'told' => 'tell', 'found' => 'find', 'left' => 'leave', 'kept' => 'keep',
        'held' => 'hold', 'brought' => 'bring', 'bought' => 'buy', 'built' => 'build', 'sent' => 'send', 'spent' => 'spend', 'paid' => 'pay',
        'met' => 'meet', 'ran' => 'run', 'wrote' => 'write', 'written' => 'write', 'chose' => 'choose', 'chosen' => 'choose',
        'sold' => 'sell', 'led' => 'lead', 'grew' => 'grow', 'grown' => 'grow', 'began' => 'begin', 'begun' => 'begin',
        'children' => 'child', 'men' => 'man', 'women' => 'woman', 'people' => 'person', 'better' => 'good', 'best' => 'good',
    ];

    /** Mỗi luật: đuôi => các phần thay thế, thử theo thứ tự */
    private const SUFFIXES = [
        "'s" => [''], 'ies' => ['y'], 'ied' => ['y'], 'es' => ['', 'e'], 's' => [''],
        'ed' => ['', 'e'], 'ing' => ['', 'e'], 'er' => ['', 'e'], 'est' => ['', 'e'],
    ];

    /** @return array{word:string, ipa:?string, senses:array, card:?Word} */
    public function lookup(string $input, ?User $user): array
    {
        $text = mb_strtolower(trim($input));
        $forms = $this->forms($text);
        $entries = DictionaryEntry::whereIn('word', $forms)->get()->keyBy('word');
        $cards = Word::with('topic:id,slug,name')->whereIn('word', array_merge($forms, array_map('ucfirst', $forms)))
            ->get()->keyBy(fn ($w) => mb_strtolower($w->word));

        // Dạng đầu tiên có trong một trong hai nguồn
        $base = collect($forms)->first(fn ($f) => $entries->has($f) || $cards->has($f));
        $entry = $base ? $entries->get($base) : null;
        $card = $base ? $cards->get($base) : null;
        if ($card && $user) {
            $card->my_status = $user->words()->where('word_id', $card->id)->first()?->pivot->status;
        }

        return ['word' => $base ?? $text, 'ipa' => $card?->ipa ?: $entry?->ipa, 'senses' => $entry?->senses ?? [], 'card' => $card];
    }

    /** Lưu từ vừa tra vào sổ flashcard. Chưa có trong kho TOEIC thì tạo từ nội dung từ điển (không nhận chữ người dùng gõ) */
    public function save(string $input, User $user): ?Word
    {
        $found = $this->lookup($input, $user);
        $card = $found['card'] ?? $this->createCard($found);
        if ($card && ! $user->words()->where('word_id', $card->id)->exists()) {
            // last_reviewed_at để trống: lưu từ chưa phải là đã ôn (không tính vào nhiệm vụ học từ trong ngày)
            $user->words()->attach($card->id, ['status' => 'learning', 'box' => 1, 'review_count' => 0, 'next_review_at' => now()]);
        }
        if ($card) {
            $card->my_status = $user->words()->where('word_id', $card->id)->first()->pivot->status;
        }

        return $card;
    }

    private function createCard(array $found): ?Word
    {
        if (! $sense = $found['senses'][0] ?? null) {
            return null;
        }
        $topic = Topic::firstOrCreate(['slug' => 'tu-da-tra'], ['name' => 'Từ bạn đã tra', 'name_en' => 'Looked up', 'sort_order' => 999]);

        return Word::create([
            'topic_id' => $topic->id,
            'word' => $found['word'],
            'ipa' => $found['ipa'] ? "/{$found['ipa']}/" : null,
            'pos' => $sense['pos'] ?: null,
            'meaning' => implode('; ', array_slice($sense['meanings'], 0, 2)),
            'example' => $sense['example'],
        ])->load('topic:id,slug,name');
    }

    private function forms(string $text): array
    {
        $forms = [$text];
        if (isset(self::IRREGULAR[$text])) {
            $forms[] = self::IRREGULAR[$text];
        }
        foreach (self::SUFFIXES as $suffix => $replacements) {
            if (! str_ends_with($text, $suffix) || strlen($text) - strlen($suffix) < 2) {
                continue;
            }
            $stem = substr($text, 0, -strlen($suffix));
            foreach ($replacements as $r) {
                $forms[] = $stem.$r;
            }
            // stopped -> stop, running -> run
            if (preg_match('/([b-df-hj-np-tv-z])\1$/', $stem)) {
                $forms[] = substr($stem, 0, -1);
            }
        }

        return array_values(array_unique($forms));
    }
}
