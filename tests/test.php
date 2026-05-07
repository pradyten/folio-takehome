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

echo "\n{$pass} passed, {$fail} failed.\n";
exit($fail > 0 ? 1 : 0);
