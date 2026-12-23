<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminWordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['id', 'topic_id', 'word', 'ipa', 'pos', 'meaning', 'band', 'example']);
    }
}
