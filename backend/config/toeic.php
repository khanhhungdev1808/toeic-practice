<?php

/* Cấu hình riêng của app. Đọc qua config('toeic.*') để vẫn đúng sau khi `php artisan config:cache`. */
return [
    // Tắt khi đưa lên mạng mà không muốn người lạ tự tạo tài khoản
    'allow_registration' => (bool) env('ALLOW_REGISTRATION', true),

    // AI chấm bài tính tiền theo token: giới hạn số lượt mỗi người trong 24 giờ
    'ai_daily_limit' => (int) env('AI_DAILY_LIMIT', 5),

    // Số request API mỗi phút cho một người (hoặc một IP nếu chưa đăng nhập)
    'api_rate_limit' => (int) env('API_RATE_LIMIT', 240),
];
