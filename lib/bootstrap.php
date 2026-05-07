<?php

date_default_timezone_set('America/Chicago');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $path = __DIR__ . '/../db.sqlite';
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function current_staff(): array {
    $stmt = db()->prepare('SELECT * FROM staff WHERE id = 1');
    $stmt->execute();
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('No staff row #1 found. Did you run `php seed.php`?');
    }
    return $row;
}

function audit_log(string $action, string $entity_type, int $entity_id, array $details = []): void {
    $staff = current_staff();
    $stmt = db()->prepare('
        INSERT INTO audit_log (staff_id, action, entity_type, entity_id, details)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $staff['id'],
        $action,
        $entity_type,
        $entity_id,
        json_encode($details),
    ]);
}

function random_token(int $bytes = 16): string {
    return bin2hex(random_bytes($bytes));
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function generate_readable_id(string $title): string {
    $charset = 'abcdefghjkmnpqrstuvwxyz23456789';

    // Slugify: lowercase, strip non-alphanumeric, collapse whitespace
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9\s]/', '', $slug);
    $slug = trim(preg_replace('/\s+/', ' ', $slug));

    // Take up to 3 words
    if ($slug !== '') {
        $words = explode(' ', $slug);
        $slug = implode('-', array_slice($words, 0, 3));
    } else {
        $slug = 'doc';
    }

    // Try suffix lengths 2, then 3 on collision
    for ($len = 2; $len <= 3; $len++) {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < $len; $i++) {
                $suffix .= $charset[random_int(0, strlen($charset) - 1)];
            }
            $candidate = $slug . '-' . $suffix;

            $stmt = db()->prepare('SELECT COUNT(*) FROM documents WHERE readable_id = ?');
            $stmt->execute([$candidate]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $candidate;
            }
        }
    }

    // Extremely unlikely fallback: use random token
    return $slug . '-' . substr(random_token(4), 0, 6);
}
