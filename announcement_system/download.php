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
$safeName = str_replace(["\r", "\n", '"'], '', $file['original_name']);
$encodedName = rawurlencode($file['original_name']);
header('Content-Type: ' . $file['mime_type']);
header('Content-Disposition: attachment; filename="' . $safeName . '"; filename*=UTF-8\'\'' . $encodedName);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
