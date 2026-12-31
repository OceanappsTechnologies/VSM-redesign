<?php
require_once __DIR__ . '/../functions.php';
require_admin();
$adminIndex = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/index.php';
$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $category = $_POST['category'] ?? 'general';
        $allowedCategories = ['general', 'exam_cell', 'notification'];
        if (!in_array($category, $allowedCategories, true)) $category = 'general';
        $publishAtInput = trim($_POST['publish_at'] ?? '');
        $publishAt = null;
        if ($publishAtInput !== '') {
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $publishAtInput);
            if (!$dt) redirect_with_message($adminIndex . ($id ? '?edit=' . $id : ''), 'Please enter a valid publish date and time.');
            $publishAt = $dt->format('Y-m-d H:i:s');
        }
        if ($title === '' || $message === '') redirect_with_message($adminIndex . ($id ? '?edit=' . $id : ''), 'Title and message are required.');
        if ($id) {
            $stmt = $pdo->prepare('UPDATE announcements SET title=?, message=?, category=?, publish_at=? WHERE id=?');
            $stmt->execute([$title, $message, $category, $publishAt, $id]);
            $savedId = $id;
            $successMessage = 'Announcement updated successfully.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO announcements (title,message,category,publish_at,created_by) VALUES (?,?,?,?,?)');
            $stmt->execute([$title, $message, $category, $publishAt, $_SESSION['admin_id']]);
            $savedId = (int)$pdo->lastInsertId();
            $successMessage = 'Announcement created successfully.';
        }
        $uploadErrors = [];
        if (isset($_FILES['attachments']) && is_array($_FILES['attachments'])) {
            $uploadErrors = store_uploaded_files($_FILES['attachments'], $savedId, $pdo);
        }
        if ($uploadErrors) $successMessage .= ' Attachment upload errors: ' . implode(' ', $uploadErrors);
        redirect_with_message($adminIndex, $successMessage);
    }
    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            delete_announcement_files($pdo, $id);
            $stmt = $pdo->prepare('DELETE FROM announcements WHERE id=?');
            $stmt->execute([$id]);
        }
        redirect_with_message($adminIndex, 'Announcement deleted.');
    }
    if ($action === 'toggle') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare("UPDATE announcements SET status = IF(status='published','draft','published') WHERE id=?");
            $stmt->execute([$id]);
        }
        redirect_with_message($adminIndex, 'Announcement status changed.');
    }
    if ($action === 'delete_file') {
        $fileId = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);
        if ($fileId) delete_announcement_file($pdo, $fileId);
        redirect_with_message($adminIndex, 'Attachment deleted.');
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM announcements WHERE id=?'); $stmt->execute([(int)$_GET['edit']]); $edit = $stmt->fetch();
}
$announcements = $pdo->query('SELECT a.*, ad.username FROM announcements a JOIN admins ad ON ad.id=a.created_by ORDER BY a.created_at DESC')->fetchAll();
$filesByAnnouncement = [];
foreach ($pdo->query('SELECT * FROM announcement_files ORDER BY id')->fetchAll() as $file) {
    $filesByAnnouncement[(int)$file['announcement_id']][] = $file;
}
$stats = $pdo->query("SELECT COUNT(*) total, SUM(status='published') published, SUM(status='draft') drafts FROM announcements")->fetch();
$flash = get_flash();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Announcement Dashboard</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<header class="topbar"><a class="logo" href="index.php">Announcement Admin</a><div class="top-actions"><span>Welcome, <?= e($_SESSION['admin_username']) ?></span><form method="post" action="../logout.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="btn light small">Logout</button></form></div></header>
<main class="container"><div class="page-heading"><div><p class="eyebrow">ADMIN PANEL</p><h1>Dashboard</h1><p class="muted">Create, update and publish announcements.</p></div><a class="btn light" href="../user/index.php" target="_blank">View user page ↗</a></div>
<?php if ($flash): ?><div class="alert success"><?= e($flash) ?></div><?php endif; ?>
<div class="stats"><div class="stat"><span>Total announcements</span><strong><?= (int)($stats['total'] ?? 0) ?></strong></div><div class="stat"><span>Published</span><strong><?= (int)($stats['published'] ?? 0) ?></strong></div><div class="stat"><span>Drafts</span><strong><?= (int)($stats['drafts'] ?? 0) ?></strong></div></div>
<section class="panel" id="editor"><div class="panel-heading"><h2><?= $edit ? 'Edit announcement' : 'Create announcement' ?></h2><?php if ($edit): ?><a href="index.php">Cancel edit</a><?php endif; ?></div>
<form method="post" action="<?= e($adminIndex) ?>" enctype="multipart/form-data" class="editor-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<label>Announcement title *</label><input name="title" maxlength="200" required value="<?= e($edit['title'] ?? '') ?>" placeholder="Enter announcement title">
<label>Announcement message *</label><textarea name="message" rows="6" required placeholder="Write announcement details..."><?= e($edit['message'] ?? '') ?></textarea>
<div class="form-row"><div><label>Category</label><select name="category"><option value="general" <?= (($edit['category'] ?? 'general')==='general')?'selected':'' ?>>General</option><option value="exam_cell" <?= (($edit['category'] ?? '')==='exam_cell')?'selected':'' ?>>Exam Cell</option><option value="notification" <?= (($edit['category'] ?? '')==='notification')?'selected':'' ?>>Notification</option></select><small class="hint">Use the Publish/Unpublish action in the list to control visibility.</small></div><div><label>Publish date/time (optional)</label><input type="datetime-local" name="publish_at" value="<?= !empty($edit['publish_at']) ? e(date('Y-m-d\TH:i', strtotime($edit['publish_at']))) : '' ?>"><small class="hint">If set, users see it at this time or later.</small></div></div>
<label>Attach files (optional)</label><input type="file" name="attachments[]" multiple><small class="hint">Common file types accepted. Server scripts and server configuration files are blocked. Maximum 25 MB per file.</small>
<?php if ($edit && !empty($filesByAnnouncement[(int)$edit['id']])): ?><div class="existing-attachments"><strong>Existing attachments</strong><?php foreach ($filesByAnnouncement[(int)$edit['id']] as $file): ?><div class="attachment-row"><a href="../download.php?id=<?= (int)$file['id'] ?>" target="_blank"><?= e($file['original_name']) ?></a><form method="post" onsubmit="return confirm('Delete this attachment?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_file"><input type="hidden" name="file_id" value="<?= (int)$file['id'] ?>"><button class="btn danger tiny" type="submit">Delete</button></form></div><?php endforeach; ?></div><?php endif; ?>
<button class="btn primary" type="submit"><?= $edit ? 'Save changes' : 'Create announcement' ?></button></form></section>
<section class="panel"><div class="panel-heading"><h2>Manage announcements</h2><span class="muted"><?= count($announcements) ?> records</span></div><div class="table-wrap"><table><thead><tr><th>Title</th><th>Status</th><th>Created</th><th>Publish time</th><th>Actions</th></tr></thead><tbody>
<?php if (!$announcements): ?><tr><td colspan="5" class="empty">No announcements yet. Create your first announcement above.</td></tr><?php endif; ?>
<?php foreach ($announcements as $a): ?><tr><td><strong><?= e($a['title']) ?></strong><div class="table-sub"><?= e(mb_strimwidth($a['message'],0,90,'…')) ?></div><div class="table-sub"><?= count($filesByAnnouncement[(int)$a['id']] ?? []) ?> attachment(s)</div></td><td><span class="status <?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td><td><?= e(date('d M Y', strtotime($a['created_at']))) ?></td><td><?= $a['publish_at'] ? e(date('d M Y H:i', strtotime($a['publish_at']))) : 'Immediately' ?></td><td><div class="actions"><a class="btn light tiny" href="index.php?edit=<?= (int)$a['id'] ?>#editor">Edit</a><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn light tiny" type="submit"><?= $a['status']==='published'?'Unpublish':'Publish' ?></button></form><form method="post" onsubmit="return confirm('Delete this announcement permanently?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn danger tiny" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></section></main></body></html>
