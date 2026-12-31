<?php
require_once __DIR__ . '/functions.php';
$fileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$fileId) { http_response_code(404); exit('File not found.'); }
$sql = 'SELECT af.*, a.status, a.publish_at FROM announcement_files af JOIN announcements a ON a.id=af.announcement_id WHERE af.id=?';
$params = [$fileId];
if (!is_admin_logged_in()) {
    $sql .= " AND a.status='published' AND (a.publish_at IS NULL OR a.publish_at <= NOW())";
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$file = $stmt->fetch();
if (!$file) { http_response_code(404); exit('File not found.'); }
$path = __DIR__ . '/uploads/announcements/' . $file['stored_name'];
if (!is_file($path)) { http_response_code(404); exit('File not found.'); }
$mime = strtolower($file['mime_type']);
$inlineTypes = [
    'application/pdf',
    'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/tiff',
    'audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/webm',
    'video/mp4', 'video/mpeg', 'video/ogg', 'video/webm',
    'text/plain', 'text/csv'
];
if (!in_array($mime, $inlineTypes, true)) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Preview unavailable | VSM College</title><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/responsive.css"><link rel="stylesheet" href="../css/animations.css"></head><body class="antialiased bg-page text-default tracking-tight">
    <main class="vsm-preview-page"><section class="vsm-preview-card"><div class="vsm-preview-icon">↧</div><p class="vsm-preview-eyebrow">VSM COLLEGE OF ENGINEERING</p>
    <h1 class="vsm-preview-title">Preview unavailable</h1><p class="text-muted">This file type cannot be safely previewed in the browser. Download it to open it with the appropriate application.</p>
    <p class="vsm-preview-file"><strong>' . e($file['original_name']) . '</strong></p><div class="vsm-preview-actions"><a class="btn-primary" href="download.php?id=' . (int)$file['id'] . '">Download this file</a><a class="vsm-preview-back" href="user/index.php">Back to announcements</a></div></section></main></body></html>';
    exit;
}
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . str_replace(["\r", "\n", '"'], '', $file['original_name']) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: sandbox');
readfile($path);
