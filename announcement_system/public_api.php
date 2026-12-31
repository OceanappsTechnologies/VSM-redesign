<?php
// Public, read-only feed used by the existing VSM announcements sections.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

try {
    require_once __DIR__ . '/config.php';
    $stmt = $pdo->query("SELECT id, title, message, category, created_at, publish_at
        FROM announcements
        WHERE status = 'published' AND (publish_at IS NULL OR publish_at <= NOW())
        ORDER BY COALESCE(publish_at, created_at) DESC, created_at DESC");
    $projectBase = dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/announcement_system/public_api.php'));
    if ($projectBase === DIRECTORY_SEPARATOR || $projectBase === '.') $projectBase = '';
    $announcements = array_map(static function (array $announcement) use ($projectBase): array {
        return [
            'id' => (int)$announcement['id'],
            'title' => $announcement['title'],
            'description' => $announcement['message'],
            'category' => ['general' => 'General', 'exam_cell' => 'Exam Cell', 'notification' => 'Notification'][$announcement['category']] ?? 'General',
            'date' => $announcement['publish_at'] ?: $announcement['created_at'],
            'link_url' => $projectBase . '/announcement_system/user/index.php?view=' . (int)$announcement['id'],
            'link_label' => 'View details'
        ];
    }, $stmt->fetchAll());
    echo json_encode($announcements, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    http_response_code(503);
    echo json_encode(['error' => 'Announcements are temporarily unavailable.']);
}
