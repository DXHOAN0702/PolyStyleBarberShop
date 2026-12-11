<?php

/**
 * Tạo URL dùng để hiển thị ảnh từ đường dẫn lưu trong cơ sở dữ liệu.
 */
function publicMediaUrl(?string $path): ?string
{
    if ($path === null || trim($path) === '') {
        return null;
    }

    $path = trim($path);
    if (preg_match('~^https?://~i', $path) === 1) {
        return $path;
    }

    return (defined('BASE_URL') ? BASE_URL : '/') . ltrim($path, '/');
}

/**
 * Lưu ảnh đã tải lên và trả về đường dẫn tương đối để lưu trong cơ sở dữ liệu.
 */
function storeUploadedImage(string $field, string $category): ?string
{
    if (!in_array($category, ['services', 'staff'], true)) {
        throw new InvalidArgumentException('Thư mục ảnh không hợp lệ.');
    }

    $file = $_FILES[$field] ?? null;
    if ($file === null) {
        return null;
    }
    if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'])) {
        throw new InvalidArgumentException('Tệp ảnh tải lên không hợp lệ.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ảnh vượt quá dung lượng máy chủ cho phép.',
            UPLOAD_ERR_PARTIAL => 'Ảnh tải lên chưa hoàn tất. Vui lòng thử lại.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Máy chủ không thể lưu ảnh tải lên.',
            UPLOAD_ERR_EXTENSION => 'Máy chủ đã từ chối ảnh tải lên.',
            default => 'Không thể nhận ảnh tải lên.',
        };
        throw new InvalidArgumentException($message);
    }

    $maxBytes = 5 * 1024 * 1024;
    if (!is_uploaded_file($file['tmp_name']) || $file['size'] < 1 || $file['size'] > $maxBytes) {
        throw new InvalidArgumentException('Ảnh phải có dung lượng tối đa 5 MB.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensionsByMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (
        $imageInfo === false
        || $mimeType === false
        || !isset($extensionsByMime[$mimeType])
        || ($imageInfo['mime'] ?? null) !== $mimeType
    ) {
        throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
    }
    if ($imageInfo[0] > 6000 || $imageInfo[1] > 6000) {
        throw new InvalidArgumentException('Kích thước ảnh không được vượt quá 6000 × 6000 pixel.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $category;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensionsByMime[$mimeType];
    if (!move_uploaded_file($file['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Không thể lưu ảnh trên máy chủ.');
    }

    return 'uploads/' . $category . '/' . $filename;
}

/**
 * Xóa ảnh do hệ thống tạo, không nhận đường dẫn tùy ý từ request.
 */
function deleteUploadedImage(?string $path, ?string $category = null): void
{
    if (
        $path === null
        || !in_array($category, ['services', 'staff'], true)
        || preg_match('~^uploads/' . preg_quote($category, '~') . '/[a-f0-9]{32}\.(?:jpg|png|webp)$~', $path) !== 1
    ) {
        return;
    }

    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Unable to remove replaced upload: ' . $absolutePath);
    }
}
