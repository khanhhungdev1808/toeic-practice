<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuestionGroupRequest;
use App\Http\Resources\QuestionGroupResource;
use App\Models\QuestionGroup;
use Illuminate\Support\Facades\Storage;

/** Đoạn văn, lời thoại, audio và ảnh dùng chung của Part 3, 4, 6, 7 */
class QuestionGroupController extends Controller
{
    public function show(QuestionGroup $group): QuestionGroupResource
    {
        return new QuestionGroupResource($group);
    }

    public function update(QuestionGroupRequest $request, QuestionGroup $group): QuestionGroupResource
    {
        $group->fill($request->safe()->only(['passage', 'transcript', 'translation']));

        foreach (['audio' => 'audio_path', 'image' => 'image_path'] as $input => $column) {
            if ($request->hasFile($input)) {
                $old = $group->$column;
                $group->$column = $request->file($input)->store("questions/$input", 'public');
                // chỉ xóa file cũ khi không còn nhóm nào khác dùng
                if ($old && ! QuestionGroup::where($column, $old)->whereKeyNot($group->id)->exists()) {
                    Storage::disk('public')->delete($old);
                }
            }
        }
        $group->save();

        return new QuestionGroupResource($group);
    }
}
