<?php
require_once __DIR__ . '/../functions.php';
$viewId = filter_input(INPUT_GET, 'view', FILTER_VALIDATE_INT);
$detail = null;
$detailFiles = [];
if ($viewId) {
    $stmt = $pdo->prepare("SELECT id,title,message,created_at,publish_at FROM announcements WHERE id=? AND status='published' AND (publish_at IS NULL OR publish_at <= NOW())");
    $stmt->execute([$viewId]);
    $detail = $stmt->fetch();
    if ($detail) {
        $stmt = $pdo->prepare('SELECT id,original_name,mime_type,file_size FROM announcement_files WHERE announcement_id=? ORDER BY id');
        $stmt->execute([$viewId]);
        $detailFiles = $stmt->fetchAll();
    }
}
$stmt = $pdo->query("SELECT id,title,created_at,publish_at FROM announcements WHERE status='published' AND (publish_at IS NULL OR publish_at <= NOW()) ORDER BY COALESCE(publish_at,created_at) DESC, created_at DESC");
$announcements = $stmt->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Announcements | VSM College</title><link rel="stylesheet" href="../../css/style.css"><link rel="stylesheet" href="../../css/responsive.css"><link rel="stylesheet" href="../../css/animations.css"></head><body class="antialiased bg-page text-default tracking-tight vsm-public-announcements"><header class="vsm-public-header"><div class="vsm-public-header-inner"><p class="vsm-public-eyebrow">CAMPUS UPDATES</p><h1>Announcements</h1><p>Latest admissions, academic and student service updates.</p></div></header><main class="vsm-public-main">
<?php if ($viewId): ?>
<?php if (!$detail): ?><div class="vsm-public-empty"><div class="vsm-public-empty-icon">!</div><h2>Announcement not found</h2><p>This announcement is unavailable or has not been published.</p><a class="btn-primary" href="index.php">Back to announcements</a></div>
<?php else: ?><a class="vsm-public-back" href="../../pages/announcements.html">← Back to announcements</a><article class="vsm-public-detail"><div class="vsm-public-meta"><span>Announcement</span><span><?= e(date('d M Y', strtotime($detail['publish_at'] ?: $detail['created_at']))) ?></span></div><h1><?= e($detail['title']) ?></h1><div class="vsm-public-message"><?= nl2br(e($detail['message'])) ?></div>
<?php if ($detailFiles): ?><div class="vsm-public-files"><h2>Attached files</h2><?php foreach ($detailFiles as $file): ?><div class="vsm-public-file"><div><strong><?= e($file['original_name']) ?></strong><small><?= e($file['mime_type']) ?> · <?= round($file['file_size']/1024,1) ?> KB</small></div><div class="vsm-public-file-actions"><a class="vsm-public-view" href="../view.php?id=<?= (int)$file['id'] ?>" target="_blank">View</a><a class="btn-primary" href="../download.php?id=<?= (int)$file['id'] ?>">Download</a></div></div><?php endforeach; ?></div><?php else: ?><p class="vsm-public-no-files">No files are attached to this announcement.</p><?php endif; ?>
</article><?php endif; ?>
<?php elseif (!$announcements): ?><div class="vsm-public-empty"><div class="vsm-public-empty-icon">!</div><h2>No announcements available</h2><p>New announcements will appear here when published.</p></div><?php else: ?><div class="vsm-public-list"><?php foreach ($announcements as $a): ?><article class="vsm-public-card"><div class="vsm-public-meta"><span>Announcement</span><span><?= e(date('d M Y', strtotime($a['publish_at'] ?: $a['created_at']))) ?></span></div><h2><?= e($a['title']) ?></h2><a class="vsm-public-link" href="index.php?view=<?= (int)$a['id'] ?>">View more details →</a></article><?php endforeach; ?></div><?php endif; ?>
</main><footer class="vsm-public-footer">VSM College of Engineering · Announcement Portal</footer></body></html>
