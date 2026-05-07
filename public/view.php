<?php

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

$token = $_GET['token'] ?? '';

$stmt = db()->prepare('
    SELECT d.*, s.recipient_email
    FROM shares s
    JOIN documents d ON d.id = s.document_id
    WHERE s.token = ?
');
$stmt->execute([$token]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    render_header('Not found');
    ?>
    <div class="centered-message">
        <h1>Share link not found</h1>
        <p>The link you used is invalid or has been removed.</p>
    </div>
    <?php
    render_footer();
    exit;
}

$isPublished = true;
if ($doc['publish_at'] !== null) {
    $pubUtc = new DateTime($doc['publish_at'], new DateTimeZone('UTC'));
    $nowUtc = new DateTime('now', new DateTimeZone('UTC'));
    if ($pubUtc > $nowUtc) {
        $isPublished = false;
    }
}

if (!$isPublished) {
    render_header($doc['title']);
    $pubUtc->setTimezone(new DateTimeZone('America/Chicago'));
    ?>
    <div class="centered-message">
        <h1><?= h($doc['title']) ?></h1>
        <p>This document is not yet available. It will be published on <?= h($pubUtc->format('M j, Y g:i A')) ?> (Chicago time).</p>
    </div>
    <?php
    render_footer();
    exit;
}

render_header($doc['title']);
?>

<h1 class="page-title"><?= h($doc['title']) ?></h1>
<p class="meta">Shared with <?= h($doc['recipient_email']) ?></p>

<pre class="doc-body"><?= h($doc['body']) ?></pre>

<p class="doc-ref">Document ID: <code><?= h($doc['readable_id']) ?></code></p>

<?php render_footer(); ?>
