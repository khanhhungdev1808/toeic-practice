<?php

/*
 * Chặn test chạy trên database thật.
 * RefreshDatabase XÓA SẠCH database đang dùng. Trong container dev, biến DB_* của docker-compose
 * được ưu tiên hơn phpunit.xml, nên nếu không chặn, `php artisan test` sẽ xóa dữ liệu đang học.
 * Chỉ cho dùng database tên kết thúc bằng "_test" (như CI); còn lại ép về SQLite trong bộ nhớ.
 */
$database = (string) getenv('DB_DATABASE');

if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
    foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => ''] as $key => $value) {
        putenv("$key=$value");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}

require __DIR__.'/../vendor/autoload.php';
