<?php

require_once __DIR__ . '/session.php';

/**
 * Gửi một JSON response theo cấu trúc thống nhất.
 */
function sendJsonResponse(array $payload, int $statusCode = 200): void
{
    if ($statusCode < 100 || $statusCode > 599) {
        throw new InvalidArgumentException('HTTP status code không hợp lệ.');
    }

    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
}

/**
 * Trả về JSON thành công rồi kết thúc request.
 *
 * @return never
 */
function jsonSuccess(mixed $data = null, string $message = 'Thành công', int $statusCode = 200): void
{
    sendJsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data,
        'errors' => null,
    ], $statusCode);
    exit;
}

/**
 * Trả về JSON lỗi rồi kết thúc request.
 *
 * @return never
 */
function jsonError(string $message, int $statusCode = 400, mixed $errors = null): void
{
    sendJsonResponse([
        'success' => false,
        'message' => $message,
        'data' => null,
        'errors' => $errors,
    ], $statusCode);
    exit;
}

/**
 * Đọc dữ liệu form hoặc JSON object/array từ request body.
 *
 * @throws InvalidArgumentException Khi JSON sai cú pháp hoặc không phải object/array.
 */
function readInput(): array
{
    if ($_POST !== []) {
        return $_POST;
    }

    if (!isJsonRequestBody()) {
        return [];
    }

    $rawBody = file_get_contents('php://input');
    if ($rawBody === false || trim($rawBody) === '') {
        return [];
    }

    try {
        $data = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new InvalidArgumentException('Request body không phải JSON hợp lệ.', 0, $exception);
    }

    if (!is_array($data)) {
        throw new InvalidArgumentException('JSON body phải là object hoặc array.');
    }

    return $data;
}

/**
 * Kiểm tra request body có đúng media type application/json hay không.
 */
function isJsonRequestBody(): bool
{
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    $mediaType = strtolower(trim(explode(';', $contentType, 2)[0]));

    return $mediaType === 'application/json';
}

/**
 * Lấy hoặc tạo CSRF token ngẫu nhiên trong session hiện tại.
 */
function csrfToken(): string
{
    startSecureSession();
    if (
        !isset($_SESSION['_csrf_token'])
        || !is_string($_SESSION['_csrf_token'])
        || preg_match('/^[a-f0-9]{64}$/D', $_SESSION['_csrf_token']) !== 1
    ) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/**
 * Tạo input ẩn để gửi CSRF token cùng các form HTML.
 */
function csrfHiddenInput(): string
{
    return '<input type="hidden" name="_csrf_token" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8')
        . '">';
}

/**
 * Xác thực token lấy từ header hoặc body của request thay đổi dữ liệu.
 */
function hasValidCsrfToken(): bool
{
    $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!is_string($providedToken) || $providedToken === '') {
        $providedToken = $_POST['_csrf_token'] ?? null;
    }

    if (!is_string($providedToken) || $providedToken === '') {
        if (isJsonRequestBody()) {
            try {
                $input = readInput();
            } catch (InvalidArgumentException $exception) {
                return false;
            }
            $providedToken = $input['_csrf_token'] ?? null;
        }
    }

    return is_string($providedToken)
        && hash_equals(csrfToken(), $providedToken);
}

/**
 * Xác định request cần response JSON thay vì điều hướng trang.
 */
function isApiRequest(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    return stripos($accept, 'application/json') !== false
        || stripos($contentType, 'application/json') === 0
        || strtolower($requestedWith) === 'xmlhttprequest';
}

/**
 * Lưu thông báo hiển thị một lần sau khi chuyển hướng.
 */
function setFlashMessage(string $type, string $message): void
{
    if (!in_array($type, ['success', 'error', 'info'], true)) {
        throw new InvalidArgumentException('Loại flash message không hợp lệ.');
    }

    startSecureSession();
    $_SESSION['_flash_messages'][] = ['type' => $type, 'message' => $message];
}

/**
 * Lấy rồi xóa các flash message hiện tại.
 */
function getFlashMessages(): array
{
    startSecureSession();
    $messages = $_SESSION['_flash_messages'] ?? [];
    unset($_SESSION['_flash_messages']);

    return $messages;
}

/**
 * Chuyển hướng nội bộ sau khi lưu flash message.
 *
 * @return never
 */
function redirectWithFlash(string $url, string $type, string $message, int $statusCode = 303): void
{
    $parts = parse_url($url);
    if (
        $parts === false
        || isset($parts['scheme'])
        || isset($parts['host'])
        || strpos($url, '//') === 0
        || strpos($url, '\\') !== false
        || preg_match('/[\r\n]/', $url)
    ) {
        throw new InvalidArgumentException('URL chuyển hướng phải là đường dẫn nội bộ.');
    }

    if ($statusCode < 300 || $statusCode > 399) {
        throw new InvalidArgumentException('HTTP status code chuyển hướng không hợp lệ.');
    }

    setFlashMessage($type, $message);
    header('Location: ' . $url, true, $statusCode);
    exit;
}

/**
 * Kiểm tra một giá trị có được nhập hay không.
 */
function isRequiredValue(mixed $value): bool
{
    return $value !== null
        && !(is_string($value) && trim($value) === '')
        && !(is_array($value) && $value === []);
}

/**
 * Chấp nhận số nguyên dương, không chấp nhận số thập phân hoặc ký tự khác.
 */
function isPositiveInteger(mixed $value): bool
{
    if (is_int($value)) {
        return $value > 0;
    }

    if (!is_string($value) || !preg_match('/^[0-9]+$/D', $value)) {
        return false;
    }

    return filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]) !== false;
}

/**
 * Kiểm tra ngày chính xác theo định dạng Y-m-d.
 */
function isValidDateYmd(mixed $value): bool
{
    if (!is_string($value)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $parseErrors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && ($parseErrors === false || ($parseErrors['warning_count'] === 0 && $parseErrors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
}

/**
 * Chấp nhận giờ theo định dạng H:i hoặc H:i:s.
 */
function isValidTime(mixed $value): bool
{
    return is_string($value)
        && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $value) === 1;
}

/**
 * Chuẩn hóa và xác thực số điện thoại, cho phép khoảng trắng và dấu phân cách.
 */
function normalizePhone(mixed $value, string $errorMessage = 'Số điện thoại không hợp lệ.'): string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException($errorMessage);
    }

    $normalized = preg_replace('/[\s().-]+/', '', trim($value));
    if (
        !is_string($normalized)
        || preg_match('/^\+?[0-9]{7,15}$/D', $normalized) !== 1
        || strlen($normalized) > 15
    ) {
        throw new InvalidArgumentException($errorMessage);
    }

    return $normalized;
}

/**
 * Kiểm tra một số điện thoại bằng cùng quy tắc với normalizePhone().
 */
function isValidPhoneNumber(mixed $value): bool
{
    try {
        normalizePhone($value);
        return true;
    } catch (InvalidArgumentException $exception) {
        return false;
    }
}

function isStringValue(mixed $value): bool
{
    return is_string($value);
}

function isValidEmail(mixed $value): bool
{
    return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate theo từng trường; hỗ trợ required, string, email, positive_int,
 * date, time, phone, min:N và max:N (độ dài chuỗi theo ký tự UTF-8).
 *
 * @return array<string, string> Danh sách lỗi theo tên trường; rỗng nếu hợp lệ.
 */
function validateInput(array $input, array $rules): array
{
    $messages = [
        'required' => 'Trường này là bắt buộc.',
        'string' => 'Giá trị phải là chuỗi.',
        'email' => 'Địa chỉ email không hợp lệ.',
        'positive_int' => 'Giá trị phải là số nguyên dương.',
        'date' => 'Ngày phải đúng định dạng Y-m-d.',
        'time' => 'Giờ phải đúng định dạng H:i hoặc H:i:s.',
        'phone' => 'Số điện thoại không hợp lệ.',
    ];
    $validators = [
        'required' => 'isRequiredValue',
        'string' => 'isStringValue',
        'email' => 'isValidEmail',
        'positive_int' => 'isPositiveInteger',
        'date' => 'isValidDateYmd',
        'time' => 'isValidTime',
        'phone' => 'isValidPhoneNumber',
    ];
    $errors = [];

    foreach ($rules as $field => $fieldRules) {
        if (!is_array($fieldRules)) {
            $fieldRules = [$fieldRules];
        }

        $value = $input[$field] ?? null;
        foreach ($fieldRules as $rule) {
            if (!is_string($rule)) {
                throw new InvalidArgumentException('Luật validate phải là chuỗi.');
            }

            if (preg_match('/^(min|max):([0-9]+)$/D', $rule, $matches) === 1) {
                if (!is_string($value)) {
                    $errors[$field] = 'Giá trị phải là chuỗi.';
                    break;
                }

                $length = mb_strlen($value, 'UTF-8');
                $limit = (int) $matches[2];
                if (($matches[1] === 'min' && $length < $limit) || ($matches[1] === 'max' && $length > $limit)) {
                    $errors[$field] = $matches[1] === 'min'
                        ? 'Độ dài phải có ít nhất ' . $limit . ' ký tự.'
                        : 'Độ dài không được vượt quá ' . $limit . ' ký tự.';
                    break;
                }
                continue;
            }

            if (!isset($validators[$rule])) {
                throw new InvalidArgumentException('Luật validate không được hỗ trợ: ' . $rule);
            }

            if (!$validators[$rule]($value)) {
                $errors[$field] = $messages[$rule];
                break;
            }
        }
    }

    return $errors;
}
