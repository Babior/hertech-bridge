<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../includes/bootstrap.php';

if (!defined('APP_ENV') || APP_ENV !== 'local') {
    fwrite(STDERR, "Seeding is allowed only in the local environment.\n");
    exit(1);
}

$password = getenv('DEMO_PASSWORD');
if ($password === false || strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Set a local DEMO_PASSWORD of 8–72 bytes first.\n");
    exit(1);
}

$pdo = db();
$tables = [
    'users', 'organizations', 'follows', 'organization_follows', 'blocks',
    'posts', 'comments', 'post_likes', 'opportunities', 'applications',
    'survey_rounds', 'survey_responses', 'reports', 'audit_logs'
];

$now = new DateTimeImmutable('now', new DateTimeZone('Africa/Accra'));
$past = $now->modify('first day of this month')->modify('-6 months')->modify('+14 days')->setTime(9, 0);
$past_end = $past->modify('+2 hours');
$future = $now->modify('+10 days')->setTime(9, 0);
$draft = $future->modify('+7 days');
$joined = $past->modify('-30 days');
$baseline_open = $past->modify('-7 days');
$followup_open = $past_end->modify('+3 months');
$followup_close = $followup_open->modify('+30 days');
$fmt = static fn(DateTimeImmutable $date): string => $date->format('Y-m-d H:i:s');

try {
    $actual_tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    sort($actual_tables);
    $expected_tables = $tables;
    sort($expected_tables);
    if ($actual_tables !== $expected_tables) {
        throw new RuntimeException('Import the revised 14-table schema into a fresh database first.');
    }
    $pdo->beginTransaction();
    foreach ($tables as $table) {
        if ((int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn() !== 0) {
            throw new RuntimeException('Seed refused: the database is not empty.');
        }
    }

    $users = [
        [1, 'Demo Super Admin', 'super@test.example', 'super_admin'],
        [2, 'Demo Admin', 'admin@test.example', 'admin'],
        [3, 'Demo Moderator', 'mod@test.example', 'moderator'],
        [4, 'Demo Organizer', 'owner@test.example', 'member'],
        [5, 'Demo Volunteer One', 'volunteer1@test.example', 'member'],
        [6, 'Demo Volunteer Two', 'volunteer2@test.example', 'member'],
        [7, 'Demo Youth', 'youth@test.example', 'member'],
    ];
    $stmt = $pdo->prepare('INSERT INTO users (id, full_name, email, password_hash, birth_date, account_type, `role`, terms_accepted_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($users as [$id, $name, $email, $role]) {
        $youth = $id === 7;
        $stmt->execute([$id, $name, $email, password_hash($password, PASSWORD_DEFAULT), $youth ? null : '1998-06-15', $youth ? 'youth' : 'adult', $role, $fmt($joined), $fmt($joined), $fmt($joined)]);
    }

    $stmt = $pdo->prepare('INSERT INTO organizations (id, owner_user_id, name, type, description, location, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([1, 4, 'Demo Bridge School', 'school', 'Fictional school for classroom testing.', 'Berekuso', 'verified', $fmt($joined), $fmt($joined)]);
    $stmt->execute([2, 5, 'Demo STEM NGO', 'ngo', 'Fictional pending organisation.', 'Accra', 'pending', $fmt($now), $fmt($now)]);

    $stmt = $pdo->prepare('INSERT INTO opportunities (id, organization_id, title, description, category, location, mode, starts_at, ends_at, capacity, status, child_facing, actual_participants, actual_girls, created_at, updated_at) VALUES (?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([1, 'Demo coding workshop', 'Fictional upcoming activity.', 'stem', 'Berekuso', 'in_person', $fmt($future), $fmt($future->modify('+2 hours')), 2, 'open', 1, null, null, $fmt($now), $fmt($now)]);
    $stmt->execute([2, 'Demo past workshop', 'Fictional completed activity.', 'stem', 'Berekuso', 'in_person', $fmt($past), $fmt($past_end), 2, 'completed', 1, 40, 40, $fmt($joined), $fmt($past_end)]);
    $stmt->execute([3, 'Demo draft workshop', 'Fictional unpublished activity.', 'stem', 'Berekuso', 'in_person', $fmt($draft), $fmt($draft->modify('+2 hours')), 2, 'draft', 1, null, null, $fmt($now), $fmt($now)]);

    $stmt = $pdo->prepare("INSERT INTO applications (id, opportunity_id, user_id, status, claimed_minutes, verified_minutes, hours_status, verified_by, verified_at, created_at, updated_at) VALUES (?, 2, ?, 'attended', ?, ?, 'verified', 4, ?, ?, ?)");
    foreach ([[1, 5, 120], [2, 6, 90]] as [$id, $user_id, $minutes]) {
        $stmt->execute([$id, $user_id, $minutes, $minutes, $fmt($past_end), $fmt($joined->modify('+1 day')), $fmt($past_end)]);
    }

    $stmt = $pdo->prepare('INSERT INTO posts (id, author_user_id, organization_id, body, audience, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([1, 5, null, 'Demo: excited to volunteer at a future workshop.', 'adult', 'published', $fmt($now), $fmt($now)]);
    $stmt->execute([2, 4, 1, 'Demo: learning to code takes curiosity and practice.', 'youth_safe', 'published', $fmt($now), $fmt($now)]);
    $stmt->execute([3, 4, 1, 'Demo: a STEM learning tip awaiting moderation.', 'youth_safe', 'pending', $fmt($now), $fmt($now)]);

    $stmt = $pdo->prepare('INSERT INTO survey_rounds (id, opportunity_id, phase, code_hash, opens_at, closes_at, created_at) VALUES (?, 2, ?, ?, ?, ?, ?)');
    $stmt->execute([1, 'baseline', hash('sha256', bin2hex(random_bytes(16))), $fmt($baseline_open), $fmt($past), $fmt($baseline_open)]);
    $stmt->execute([2, 'followup', hash('sha256', bin2hex(random_bytes(16))), $fmt($followup_open), $fmt($followup_close), $fmt($past_end)]);

    $responses = [
        1 => [[2,3,2,2,2], [3,4,3,3,3], [4,4,3,4,4], [2,3,2,3,2], [4,5,4,4,4]],
        2 => [[4,4,4,4,4], [5,5,4,4,5], [4,5,4,5,4], [3,4,3,3,3], [5,5,5,4,5]],
    ];
    $stmt = $pdo->prepare('INSERT INTO survey_responses (id, survey_round_id, q1, q2, q3, q4, q5, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $id = 1;
    foreach ($responses as $round_id => $answers) {
        $submitted = ($round_id === 1 ? $baseline_open : $followup_open)->modify('+1 day');
        foreach ($answers as $answer) {
            $stmt->execute(array_merge([$id++, $round_id], $answer, [$fmt($submitted)]));
        }
    }

    $pdo->commit();
    echo "Synthetic demo fixtures created.\n";
    echo "7 users, 2 organizations, 3 opportunities, 2 applications, 3 posts, 2 survey rounds, 10 responses.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e instanceof PDOException) {
        fwrite(STDERR, "Seed failed; no fixtures committed. Check local database configuration and schema.\n");
    } else {
        fwrite(STDERR, $e->getMessage() . "\n");
    }
    exit(1);
}
