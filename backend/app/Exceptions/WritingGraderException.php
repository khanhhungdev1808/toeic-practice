<?php

namespace App\Exceptions;

use RuntimeException;

/** Lỗi khi chấm bằng AI (chưa cấu hình khoá, API lỗi, model từ chối...). Thông báo hiển thị được cho người dùng. */
class WritingGraderException extends RuntimeException {}
