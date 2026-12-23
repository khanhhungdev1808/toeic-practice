<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LookupWordRequest;
use App\Http\Resources\WordResource;
use App\Models\DictionaryEntry;
use App\Services\DictionaryService;
use Illuminate\Http\JsonResponse;

/** Nhấp đúp tra từ: khách tra được, đăng nhập mới lưu được */
class DictionaryController extends Controller
{
    public function __construct(private DictionaryService $dictionary) {}

    public function show(LookupWordRequest $request): JsonResponse
    {
        $found = $this->dictionary->lookup($request->validated('word'), $request->user('sanctum'));

        return response()->json(['data' => [
            'word' => $found['word'],
            'ipa' => $found['ipa'] ? trim($found['ipa'], '/') : null,
            'senses' => $found['senses'],
            'card' => $found['card'] ? new WordResource($found['card']) : null,
            // để giao diện nhắc chạy lệnh nạp từ điển thay vì báo "không tìm thấy"
            'ready' => $found['senses'] !== [] || DictionaryEntry::query()->exists(),
        ]]);
    }

    public function save(LookupWordRequest $request): JsonResponse
    {
        $card = $this->dictionary->save($request->validated('word'), $request->user());
        abort_unless($card !== null, 404, 'Không tìm thấy từ này trong từ điển.');

        return response()->json(['data' => new WordResource($card)]);
    }
}
