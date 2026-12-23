<?php

use App\Http\Controllers\Api;
use App\Http\Controllers\Api\Admin;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

/*
| Tất cả route ở đây có tiền tố /api.
| Route công khai: ai cũng gọi được (có thể kèm token để lấy thêm dữ liệu cá nhân).
| Route trong nhóm auth:sanctum: bắt buộc gửi header Authorization: Bearer <token>.
*/

// --- Xác thực ---
Route::post('/register', [Api\AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [Api\AuthController::class, 'login'])->middleware('throttle:10,1');

// --- Công khai ---
Route::get('/questions', [Api\QuestionController::class, 'index']);
Route::get('/questions/categories', [Api\QuestionController::class, 'categories']);
Route::get('/questions/{question}', [Api\QuestionController::class, 'show']);
// Luyện Viết: xem đề và tự kiểm tra không cần đăng nhập
Route::get('/writing/tasks', [Api\WritingController::class, 'index']);
Route::get('/writing/tasks/{task}', [Api\WritingController::class, 'show']);
Route::post('/writing/tasks/{task}/check', [Api\WritingController::class, 'check']);
Route::get('/writing/translations', [Api\WritingController::class, 'translations']);
Route::post('/writing/translations/{translation}/check', [Api\WritingController::class, 'checkTranslation']);
Route::get('/score/accuracy', [Api\ActualScoreController::class, 'publicAccuracy']);
Route::get('/score/target', [Api\ScoreController::class, 'target']);
Route::get('/practice/daily', [Api\PracticeController::class, 'daily']);
Route::get('/practice/part/{part}', [Api\PracticeController::class, 'part'])->whereNumber('part');
Route::post('/practice/check', [Api\PracticeController::class, 'check']);
Route::get('/practice/dictation/{question}', [Api\PracticeController::class, 'dictation']);
Route::get('/practice/dictation/group/{group}', [Api\PracticeController::class, 'dialogue']);
Route::get('/words', [Api\WordController::class, 'index']);
Route::get('/words/random', [Api\WordController::class, 'random']);
Route::get('/words/session', [Api\WordController::class, 'session']);
Route::post('/words/lookup', [Api\WordController::class, 'lookup']);
Route::get('/dictionary', [Api\DictionaryController::class, 'show']);
Route::get('/tests', [Api\TestController::class, 'index']);
Route::get('/tests/{test:slug}', [Api\TestController::class, 'show']);
Route::get('/topics', [Api\TopicController::class, 'index']);
Route::get('/topics/{topic:slug}/words', [Api\TopicController::class, 'words']);

// --- Cần đăng nhập ---
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [Api\AuthController::class, 'me']);
    Route::post('/logout', [Api\AuthController::class, 'logout']);
    Route::put('/me', [Api\ProfileController::class, 'update']);
    Route::get('/me/stats', [Api\StatsController::class, 'show']);
    Route::get('/me/study-plan', [Api\StudyPlanController::class, 'show']);
    Route::put('/me/study-plan', [Api\StudyPlanController::class, 'update']);
    Route::post('/me/study-plan/reset', [Api\StudyPlanController::class, 'reset']);
    Route::get('/me/mistakes', [Api\MistakeController::class, 'index']);
    Route::post('/me/mistakes/{question}/review', [Api\MistakeController::class, 'review']);
    Route::put('/me/mistakes/{question}', [Api\MistakeController::class, 'update']);
    Route::get('/me/actual-scores', [Api\ActualScoreController::class, 'index']);
    Route::post('/me/actual-scores', [Api\ActualScoreController::class, 'store']);
    Route::delete('/me/actual-scores/{actualScore}', [Api\ActualScoreController::class, 'destroy']);
    Route::get('/me/bookmarks', [Api\BookmarkController::class, 'index']);
    Route::put('/me/bookmarks/{question}', [Api\BookmarkController::class, 'update']);
    Route::get('/me/tips', [Api\TipProgressController::class, 'index']);
    Route::put('/me/tips/{question}', [Api\TipProgressController::class, 'update']);

    Route::post('/tests/{test:slug}/attempts', [Api\AttemptController::class, 'store']);
    Route::get('/attempts', [Api\AttemptController::class, 'index']);
    Route::get('/attempts/{attempt}', [Api\AttemptController::class, 'show']);
    Route::post('/attempts/{attempt}/submit', [Api\AttemptController::class, 'submit']);

    Route::post('/writing/tasks/{task}/submissions', [Api\WritingController::class, 'store']);
    Route::get('/writing/submissions', [Api\WritingController::class, 'submissions']);
    Route::get('/writing/submissions/{submission}', [Api\WritingController::class, 'submission']);
    // Chấm AI tốn tiền theo token: giới hạn 10 lần/phút mỗi người
    Route::post('/writing/submissions/{submission}/grade', [Api\WritingController::class, 'grade'])->middleware('throttle:10,1');
    Route::put('/words/{word}/progress', [Api\WordProgressController::class, 'update']);
    Route::post('/words/{word}/review', [Api\WordProgressController::class, 'review']);
    Route::post('/dictionary/save', [Api\DictionaryController::class, 'save']);
    Route::delete('/words/{word}/progress', [Api\WordProgressController::class, 'destroy']);

    // Người học báo câu hỏi có lỗi
    Route::post('/questions/{question}/report', [Api\QuestionReportController::class, 'store'])->middleware('throttle:30,1');

    // --- Quản trị ---
    Route::prefix('admin')->name('admin.')->middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::apiResource('questions', Admin\QuestionController::class);
        Route::apiResource('tests', Admin\TestController::class);
        Route::get('overview', Admin\OverviewController::class);
        Route::get('quality', [Admin\QualityController::class, 'index']);
        Route::put('reports/{report}/resolve', [Admin\QualityController::class, 'resolve']);
        Route::apiResource('topics', Admin\TopicController::class)->only(['store', 'update', 'destroy']);
        Route::post('topics/{topic}/import', [Admin\TopicController::class, 'import']);
        Route::apiResource('words', Admin\WordController::class)->except('show');
        Route::get('users', [Admin\UserController::class, 'index']);
        Route::get('users/{user}', [Admin\UserController::class, 'show']);
        Route::put('users/{user}/lock', [Admin\UserController::class, 'lock']);
        Route::post('users/{user}/reset-password', [Admin\UserController::class, 'resetPassword']);
        Route::get('question-bank', Admin\QuestionBankController::class);
        Route::get('groups/{group}', [Admin\QuestionGroupController::class, 'show']);
        // POST (kèm _method=PUT) để upload được file
        Route::put('groups/{group}', [Admin\QuestionGroupController::class, 'update']);
    });
});
