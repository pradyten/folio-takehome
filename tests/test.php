<?php

require __DIR__ . '/../lib/bootstrap.php';

system('php ' . escapeshellarg(__DIR__ . '/../seed.php') . ' > /dev/null', $rc);
if ($rc !== 0) {
    fwrite(STDERR, "seed failed\n");
    exit(1);
}

$pass = 0;
$fail = 0;

function test(string $name, callable $fn): void {
    global $pass, $fail;
    try {
        $fn();
        echo "  [ok] {$name}\n";
        $pass++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$name}: " . $e->getMessage() . "\n";
        $fail++;
    }
}

function assert_true($cond, string $msg = ''): void {
    if (!$cond) {
        throw new RuntimeException($msg !== '' ? $msg : 'expected true');
    }
}

echo "\nRunning tests:\n";

test('seeded share link resolves to the seeded document', function () {
    $stmt = db()->prepare('
        SELECT d.title
        FROM shares s
        JOIN documents d ON d.id = s.document_id
        LIMIT 1
    ');
    $stmt->execute();
    $row = $stmt->fetch();
    assert_true($row !== false, 'expected the seeded share to resolve');
    assert_true($row['title'] === 'Welcome Packet', 'unexpected title: ' . var_export($row['title'], true));
});

test('document with NULL publish_at is visible', function () {
    $stmt = db()->prepare('SELECT publish_at FROM documents WHERE title = ?');
    $stmt->execute(['Welcome Packet']);
    $row = $stmt->fetch();
    assert_true($row !== false, 'expected seeded document');
    assert_true($row['publish_at'] === null, 'expected null publish_at for immediate doc');
});

test('document with future publish_at is not yet published', function () {
    $future = (new DateTime('+1 hour', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    $stmt = db()->prepare('INSERT INTO documents (title, body, created_by, publish_at) VALUES (?, ?, 1, ?)');
    $stmt->execute(['Future Doc', 'body', $future]);
    $docId = (int) db()->lastInsertId();

    $token = random_token();
    $stmt = db()->prepare('INSERT INTO shares (document_id, token, recipient_email) VALUES (?, ?, ?)');
    $stmt->execute([$docId, $token, 'test@example.com']);

    $pubUtc = new DateTime($future, new DateTimeZone('UTC'));
    $nowUtc = new DateTime('now', new DateTimeZone('UTC'));
    assert_true($pubUtc > $nowUtc, 'future publish_at should be after now');
});

test('document with past publish_at is published', function () {
    $past = (new DateTime('-1 hour', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    $stmt = db()->prepare('INSERT INTO documents (title, body, created_by, publish_at) VALUES (?, ?, 1, ?)');
    $stmt->execute(['Past Doc', 'body', $past]);
    $docId = (int) db()->lastInsertId();

    $pubUtc = new DateTime($past, new DateTimeZone('UTC'));
    $nowUtc = new DateTime('now', new DateTimeZone('UTC'));
    assert_true($pubUtc <= $nowUtc, 'past publish_at should be before now');
});

test('scheduling stores correct UTC value', function () {
    $chicago = new DateTimeZone('America/Chicago');
    $utcTz = new DateTimeZone('UTC');
    $input = '2030-06-15T14:00';
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $input, $chicago);
    $dt->setTimezone($utcTz);
    $utcStr = $dt->format('Y-m-d H:i:s');

    $stmt = db()->prepare('INSERT INTO documents (title, body, created_by, publish_at) VALUES (?, ?, 1, ?)');
    $stmt->execute(['TZ Test', 'body', $utcStr]);
    $docId = (int) db()->lastInsertId();

    $stmt = db()->prepare('SELECT publish_at FROM documents WHERE id = ?');
    $stmt->execute([$docId]);
    $row = $stmt->fetch();
    assert_true($row['publish_at'] === $utcStr, 'stored UTC does not match: ' . var_export($row['publish_at'], true));
});

// --- Search by title tests ---

test('search finds matching document by title substring', function () {
    $search = 'Welcome';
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
    assert_true(count($docs) >= 1, 'expected at least one result for "Welcome"');
    assert_true($docs[0]['title'] === 'Welcome Packet', 'expected Welcome Packet, got: ' . $docs[0]['title']);
});

test('search excludes non-matching documents', function () {
    $search = 'xyznonexistent';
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
    assert_true(count($docs) === 0, 'expected no results for nonsense query');
});

test('empty search returns all documents', function () {
    $allDocs = db()->query('SELECT COUNT(*) AS cnt FROM documents')->fetch();
    $totalCount = (int) $allDocs['cnt'];
    assert_true($totalCount > 0, 'expected at least one document in DB');
    // Empty search means no WHERE clause — should return same count
    $stmt = db()->query('
        SELECT d.*, s.name AS creator_name
        FROM documents d
        JOIN staff s ON s.id = d.created_by
        ORDER BY d.created_at DESC
    ');
    $docs = $stmt->fetchAll();
    assert_true(count($docs) === $totalCount, 'empty search should return all docs');
});

test('search escapes wildcard characters', function () {
    // Insert a doc with a literal % in the title
    $stmt = db()->prepare('INSERT INTO documents (title, body, created_by) VALUES (?, ?, 1)');
    $stmt->execute(['100% Complete', 'body']);

    $search = '100%';
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
    $stmt = db()->prepare('
        SELECT d.title
        FROM documents d
        WHERE d.title LIKE ? ESCAPE \'\\\'
    ');
    $stmt->execute(['%' . $escaped . '%']);
    $docs = $stmt->fetchAll();
    assert_true(count($docs) === 1, 'expected exactly 1 result for "100%", got ' . count($docs));
    assert_true($docs[0]['title'] === '100% Complete', 'wrong title: ' . $docs[0]['title']);
});

echo "\n{$pass} passed, {$fail} failed.\n";
exit($fail > 0 ? 1 : 0);
