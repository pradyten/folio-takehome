<?php

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

$staff = current_staff();
$error = null;
$title = '';
$body = '';
$publishMode = 'now';
$publishAtInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $publishMode = $_POST['publish_mode'] ?? 'now';
    $publishAtInput = trim($_POST['publish_at'] ?? '');

    if ($title === '' || $body === '') {
        $error = 'Title and body are required.';
    } else {
        $publishAt = null;
        if ($publishMode === 'schedule') {
            if ($publishAtInput === '') {
                $error = 'Scheduled time is required when scheduling.';
            } else {
                $chicago = new DateTimeZone('America/Chicago');
                $utcTz = new DateTimeZone('UTC');
                $dt = DateTime::createFromFormat('Y-m-d\TH:i', $publishAtInput, $chicago);
                if (!$dt) {
                    $error = 'Invalid date/time format.';
                } else {
                    $dt->setTimezone($utcTz);
                    $now = new DateTime('now', $utcTz);
                    if ($dt <= $now) {
                        $error = 'Scheduled time must be in the future.';
                    } else {
                        $publishAt = $dt->format('Y-m-d H:i:s');
                    }
                }
            }
        }

        if (!$error) {
            $readableId = generate_readable_id($title);
            $stmt = db()->prepare('
                INSERT INTO documents (title, body, created_by, publish_at, readable_id)
                VALUES (?, ?, ?, ?, ?)
            ');
            $stmt->execute([$title, $body, $staff['id'], $publishAt, $readableId]);
            $docId = (int) db()->lastInsertId();

            $auditDetails = ['title' => $title, 'readable_id' => $readableId];
            if ($publishAt) {
                $auditDetails['publish_at'] = $publishAt;
            }
            audit_log('create', 'document', $docId, $auditDetails);

            header('Location: /admin.php?created=' . $docId);
            exit;
        }
    }
}

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
    $stmt = db()->prepare('
        SELECT d.*, s.name AS creator_name
        FROM documents d
        JOIN staff s ON s.id = d.created_by
        WHERE d.title LIKE ? ESCAPE \'\\\'
        ORDER BY d.created_at DESC
    ');
    $stmt->execute(['%' . $escaped . '%']);
    $docs = $stmt->fetchAll();
} else {
    $docs = db()->query('
        SELECT d.*, s.name AS creator_name
        FROM documents d
        JOIN staff s ON s.id = d.created_by
        ORDER BY d.created_at DESC
    ')->fetchAll();
}

render_header('Admin', $staff);
?>

<h1 class="page-title">Admin</h1>
<p class="page-subtitle">Create documents and generate share links for recipients.</p>

<?php if (!empty($_GET['created'])): ?>
    <?php
        $createdId = (int) $_GET['created'];
        $cStmt = db()->prepare('SELECT readable_id FROM documents WHERE id = ?');
        $cStmt->execute([$createdId]);
        $cDoc = $cStmt->fetch();
    ?>
    <div class="banner banner-success">Document <code><?= h($cDoc ? $cDoc['readable_id'] : '#' . $createdId) ?></code> created.</div>
<?php endif ?>

<?php if ($error): ?>
    <div class="banner banner-error"><?= h($error) ?></div>
<?php endif ?>

<section class="card">
    <h2 class="card-title">New document</h2>
    <form method="post">
        <div class="form-field">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= h($title) ?>" required>
        </div>
        <div class="form-field">
            <label for="body">Body</label>
            <textarea id="body" name="body" required><?= h($body) ?></textarea>
        </div>
        <div class="form-field">
            <label>Publishing</label>
            <label><input type="radio" name="publish_mode" value="now" <?= $publishMode === 'now' ? 'checked' : '' ?>> Publish now</label>
            <label><input type="radio" name="publish_mode" value="schedule" <?= $publishMode === 'schedule' ? 'checked' : '' ?>> Schedule for later</label>
        </div>
        <div class="form-field" id="publish-at-field" style="<?= $publishMode === 'schedule' ? '' : 'display:none' ?>">
            <label for="publish_at">Publish date/time (Chicago)</label>
            <input type="datetime-local" id="publish_at" name="publish_at" value="<?= h($publishAtInput) ?>">
        </div>
        <script>
        document.querySelectorAll('[name="publish_mode"]').forEach(function(r) {
            r.addEventListener('change', function() {
                document.getElementById('publish-at-field').style.display =
                    this.value === 'schedule' ? '' : 'none';
            });
        });
        </script>
        <button type="submit" class="btn">Create document</button>
    </form>
</section>

<section class="card">
    <h2 class="card-title">Documents</h2>
    <form method="get" action="admin.php" style="margin-bottom: 1rem;">
        <div class="form-field" style="margin-bottom: 0; display: flex; gap: 0.5rem; align-items: end;">
            <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search by title…">
            <button type="submit" class="btn">Search</button>
            <?php if ($search !== ''): ?>
                <a href="admin.php" class="btn-link">Clear</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if (empty($docs) && $search !== ''): ?>
        <p class="empty">No documents matching "<?= h($search) ?>". <a href="admin.php" class="btn-link">Clear search</a></p>
    <?php elseif (empty($docs)): ?>
        <p class="empty">No documents yet.</p>
    <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Creator</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($docs as $d): ?>
                    <tr>
                        <td class="id">#<?= (int) $d['id'] ?></td>
                        <td><?= h($d['title']) ?><br><span class="readable-id"><?= h($d['readable_id']) ?></span></td>
                        <td><?= h($d['creator_name']) ?></td>
                        <td><?= h($d['created_at']) ?></td>
                        <td><?php
                            if ($d['publish_at'] === null) {
                                echo 'Published';
                            } else {
                                $pubUtc = new DateTime($d['publish_at'], new DateTimeZone('UTC'));
                                $nowUtc = new DateTime('now', new DateTimeZone('UTC'));
                                if ($pubUtc <= $nowUtc) {
                                    echo 'Published';
                                } else {
                                    $pubUtc->setTimezone(new DateTimeZone('America/Chicago'));
                                    echo 'Scheduled – ' . h($pubUtc->format('M j, Y g:i A'));
                                }
                            }
                        ?></td>
                        <td><a href="/share.php?doc=<?= (int) $d['id'] ?>" class="btn-link">Create share →</a></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
</section>

<?php render_footer(); ?>
