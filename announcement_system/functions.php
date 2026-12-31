<?php
require_once __DIR__ . '/config.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function is_admin_logged_in(): bool {
    if (!isset($_SESSION['admin_id'])) return false;
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, username FROM admins WHERE id=? LIMIT 1');
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username']);
        return false;
    }
    $_SESSION['admin_username'] = $admin['username'];
    return true;
}
function require_admin(): void {
    if (!is_admin_logged_in()) {
        header('Location: ../login.php');
        exit;
    }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request token. Please go back and try again.');
    }
}
function redirect_with_message(string $url, string $message): void {
    $_SESSION['flash'] = $message;
    header('Location: ' . $url);
    exit;
}
function get_flash(): ?string {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

define('MAX_UPLOAD_SIZE', 25 * 1024 * 1024);

function blocked_server_file(string $name): bool {
    $lowerName = strtolower(basename($name));
    $serverConfigs = ['.htaccess', '.user.ini', '.env', '.htpasswd', 'web.config', 'php.ini'];
    if (in_array($lowerName, $serverConfigs, true)) return true;
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $serverScripts = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar', 'phps',
        'asp', 'asa', 'aspx', 'ashx', 'asmx', 'jsp', 'jspx', 'cgi', 'fcgi',
        'pl', 'py', 'pyw', 'rb', 'sh', 'bash', 'zsh', 'csh', 'ksh',
        'ps1', 'ps2', 'bat', 'cmd', 'vbs', 'vbe', 'jse', 'ws', 'wsf', 'wsh'
    ];
    return in_array($extension, $serverScripts, true);
}

function upload_error_message(int $code): string {
    $messages = [
        UPLOAD_ERR_INI_SIZE => 'The file exceeds the server upload limit.',
        UPLOAD_ERR_FORM_SIZE => 'The file exceeds the form upload limit.',
        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server upload temporary folder is missing.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file.',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload.'
    ];
    return $messages[$code] ?? 'The upload failed with an unknown error.';
}

function store_uploaded_files(array $files, int $announcementId, PDO $pdo): array {
    $errors = [];
    $names = $files['name'] ?? [];
    $tmpNames = $files['tmp_name'] ?? [];
    $sizes = $files['size'] ?? [];
    $errorCodes = $files['error'] ?? [];
    $count = is_array($names) ? count($names) : 0;
    $uploadDir = __DIR__ . '/uploads/announcements';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Could not create the announcement upload directory.');
    }
    for ($i = 0; $i < $count; $i++) {
        $originalName = (string)($names[$i] ?? '');
        $errorCode = (int)($errorCodes[$i] ?? UPLOAD_ERR_NO_FILE);
        if ($originalName === '' && $errorCode === UPLOAD_ERR_NO_FILE) continue;
        if ($errorCode !== UPLOAD_ERR_OK) {
            $errors[] = $originalName . ': ' . upload_error_message($errorCode);
            continue;
        }
        if (blocked_server_file($originalName)) {
            $errors[] = $originalName . ': server scripts and server configuration files are not allowed.';
            continue;
        }
        $size = (int)($sizes[$i] ?? 0);
        if ($size <= 0) {
            $errors[] = $originalName . ': the file is empty.';
            continue;
        }
        if ($size > MAX_UPLOAD_SIZE) {
            $errors[] = $originalName . ': the file exceeds 25 MB.';
            continue;
        }
        $tmpName = (string)($tmpNames[$i] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            $errors[] = $originalName . ': the upload is not a valid PHP upload.';
            continue;
        }
        $extension = strtolower(preg_replace('/[^a-z0-9]+/i', '', pathinfo($originalName, PATHINFO_EXTENSION)));
        $storedName = bin2hex(random_bytes(16)) . ($extension !== '' ? '.' . $extension : '');
        $destination = $uploadDir . '/' . $storedName;
        if (!move_uploaded_file($tmpName, $destination)) {
            $errors[] = $originalName . ': the server could not store the file.';
            continue;
        }
        $mimeType = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedMime = finfo_file($finfo, $destination);
                finfo_close($finfo);
                if (is_string($detectedMime) && $detectedMime !== '') $mimeType = $detectedMime;
            }
        }
        try {
            $stmt = $pdo->prepare('INSERT INTO announcement_files (announcement_id,original_name,stored_name,mime_type,file_size) VALUES (?,?,?,?,?)');
            $stmt->execute([$announcementId, basename($originalName), $storedName, $mimeType, $size]);
        } catch (Throwable $e) {
            @unlink($destination);
            throw $e;
        }
    }
    return $errors;
}

function delete_announcement_file(PDO $pdo, int $fileId): void {
    $stmt = $pdo->prepare('SELECT stored_name FROM announcement_files WHERE id=?');
    $stmt->execute([$fileId]);
    $file = $stmt->fetch();
    if (!$file) return;
    $path = __DIR__ . '/uploads/announcements/' . $file['stored_name'];
    if (is_file($path) && !unlink($path)) throw new RuntimeException('Could not delete the uploaded file.');
    $stmt = $pdo->prepare('DELETE FROM announcement_files WHERE id=?');
    $stmt->execute([$fileId]);
}

function delete_announcement_files(PDO $pdo, int $announcementId): void {
    $stmt = $pdo->prepare('SELECT stored_name FROM announcement_files WHERE announcement_id=?');
    $stmt->execute([$announcementId]);
    foreach ($stmt->fetchAll() as $file) {
        $path = __DIR__ . '/uploads/announcements/' . $file['stored_name'];
        if (is_file($path) && !unlink($path)) throw new RuntimeException('Could not delete an uploaded announcement file.');
    }
}
