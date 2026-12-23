# Image chạy Laravel cho môi trường dev (code được mount từ máy vào /app, sửa code là thấy ngay)
FROM php:8.4-cli

# Extension Laravel cần: pdo_mysql (MySQL), zip (composer), intl, bcmath. mbstring, pdo_sqlite có sẵn.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql zip intl bcmath \
    && rm -rf /var/lib/apt/lists/*

# PHP mặc định chỉ nhận file 2MB, trong khi admin được upload audio tới 20MB (QuestionRequest)
RUN printf 'upload_max_filesize=25M\npost_max_size=32M\n' > /usr/local/etc/php/conf.d/uploads.ini

# Lấy composer từ image chính thức thay vì tải script cài đặt
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

# HOME, COMPOSER_HOME ở /tmp vì container chạy bằng user của máy (uid 1000), không có thư mục home
ENV HOME=/tmp COMPOSER_HOME=/tmp/composer
WORKDIR /app
EXPOSE 8000
ENTRYPOINT ["entrypoint"]
# Không dùng "php artisan serve": lệnh đó chạy tiến trình con và bỏ các biến môi trường của docker-compose
# (DB_HOST, APP_URL...), khiến app đọc lại .env. Chạy thẳng PHP built-in server với router của Laravel
# (router tìm index.php theo thư mục hiện tại nên phải đứng trong public/).
CMD ["sh", "-c", "cd public && exec php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]
