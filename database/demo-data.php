<?php
// database/demo-data.php: extra fictional content so the demo looks lived in.
// Run once, after seed.php:   DEMO_PASSWORD=... php database/demo-data.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../includes/bootstrap.php';

$password = getenv('DEMO_PASSWORD');
if (APP_ENV !== 'local' || $password === false || strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Needs app_env local and a DEMO_PASSWORD of 8 to 72 characters.\n");
    exit(1);
}
if ((int) identity_query('SELECT COUNT(*) FROM users')->fetchColumn() !== 7) {
    fwrite(STDERR, "Run this once, straight after seed.php.\n");
    exit(1);
}

$at = fn(string $change): string => gmdate('Y-m-d H:i:s', strtotime($change));
// A date a number of days from today, at a set hour
$day = fn(int $days, int $hour): string => gmdate('Y-m-d', time() + $days * 86400) . sprintf(' %02d:00:00', $hour);

db()->beginTransaction();

// Friendlier names for the seeded accounts
$names = [
    4 => ['Ama Mensah', 'STEM club coordinator', 'Teaching, Planning', 'Demo Bridge School', 'Berekuso'],
    5 => ['Kojo Boateng', 'Computer science student and volunteer mentor', 'PHP, Mentoring, Robotics', 'Demo University', 'Accra'],
    6 => ['Esi Owusu', 'Engineering student', 'Electronics, Public speaking', 'Demo University', 'Kumasi'],
    7 => ['Yaa Student', '', '', '', ''],
];
foreach ($names as $id => $p) {
    identity_query('UPDATE users SET full_name = ?, headline = ?, skills = ?, affiliation = ?, location = ? WHERE id = ?', array_merge($p, [$id]));
}
identity_query("UPDATE users SET bio = 'I run the after school STEM club and look for volunteers who enjoy explaining things.' WHERE id = 4");
identity_query("UPDATE users SET bio = 'I like helping beginners write their first program.' WHERE id = 5");

$add_user = db()->prepare(
    "INSERT INTO users (full_name, email, password_hash, birth_date, account_type, role, headline, skills, affiliation, location, terms_accepted_at)
     VALUES (?, ?, ?, '2000-03-12', 'adult', 'member', ?, ?, ?, ?, UTC_TIMESTAMP())"
);
$members = [];
foreach ([
    ['Abena Sarpong', 'abena@test.example', 'Data analyst who mentors girls in maths', 'Statistics, Excel', 'Demo Analytics', 'Accra'],
    ['Efua Quaye', 'efua@test.example', 'Product designer', 'Design, Research', 'Demo Studio', 'Takoradi'],
    ['Nana Adjei', 'nana@test.example', 'Electrical engineer', 'Arduino, Soldering', 'Demo Power', 'Tema'],
] as $m) {
    $add_user->execute([$m[0], $m[1], password_hash($password, PASSWORD_DEFAULT), $m[2], $m[3], $m[4], $m[5]]);
    $members[] = (int) db()->lastInsertId();
}

identity_query("UPDATE organizations SET name = 'Demo Bridge School', description = 'A fictional junior high school with an after school STEM club for girls.' WHERE id = 1");
identity_query("UPDATE organizations SET name = 'Girls Who Build (Demo)', description = 'A fictional group running weekend electronics sessions.' WHERE id = 2");
identity_query(
    "INSERT INTO organizations (owner_user_id, name, type, description, location, status)
     VALUES (?, 'Accra Code Circle (Demo)', 'club', 'A fictional volunteer club that teaches coding on Saturdays.', 'Accra', 'verified')",
    [$members[0]]
);
$club = (int) db()->lastInsertId();

identity_query("UPDATE opportunities SET title = 'Intro to coding: build your first web page', description = 'Help a small group of pupils write their first HTML page. Volunteers sit with two or three pupils each and answer questions. Laptops are provided by the school.' WHERE id = 1");
identity_query("UPDATE opportunities SET title = 'Robotics taster day', description = 'Pupils built and programmed simple line following robots.' WHERE id = 2");
identity_query("UPDATE opportunities SET title = 'Career talk: women in technology', description = 'A panel where volunteers describe their jobs and answer questions.' WHERE id = 3");

$add_event = db()->prepare(
    'INSERT INTO opportunities (organization_id, title, description, category, location, mode, starts_at, ends_at, capacity, status, child_facing, actual_participants, actual_girls)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$add_event->execute([$club, 'Saturday Scratch club', 'Guide beginners through making a short animated story in Scratch.', 'education', 'Osu, Accra', 'in_person', $day(5, 10), $day(5, 13), 6, 'open', 1, null, null]);
$add_event->execute([$club, 'Online mentoring hour', 'One hour video sessions for university students who want advice on getting into technology.', 'mentorship', 'Remote', 'remote', $day(12, 17), $day(12, 18), 8, 'open', 0, null, null]);
$add_event->execute([1, 'Library reading and puzzles afternoon', 'Run logic puzzles and help pupils who want to practise reading.', 'community', 'Berekuso', 'in_person', $day(21, 14), $day(21, 16), 4, 'open', 1, null, null]);
$add_event->execute([1, 'Spreadsheet skills morning', 'Pupils learned to record and chart data from a science experiment.', 'stem', 'Berekuso', 'in_person', $day(-45, 9), $day(-45, 12), 5, 'completed', 1, 32, 21]);
$past_event = (int) db()->lastInsertId();
$done = db()->prepare(
    "INSERT INTO applications (opportunity_id, user_id, status, claimed_minutes, verified_minutes, hours_status, verified_by, verified_at)
     VALUES (?, ?, 'attended', ?, ?, ?, ?, ?)"
);
$done->execute([$past_event, 5, 180, 180, 'verified', 4, $at('-40 days')]);
$done->execute([$past_event, $members[2], 180, null, 'submitted', null, null]);
identity_query("INSERT INTO applications (opportunity_id, user_id, status) VALUES (1, ?, 'accepted'), (1, ?, 'pending')", [$members[0], $members[1]]);

identity_query("UPDATE posts SET body = 'Just signed up to help at the coding workshop. If you have never mentored before, come anyway. Sitting beside someone while they fix their first bug is the best part.' WHERE id = 1");
identity_query("UPDATE posts SET body = 'Coding is a skill you practise, like a sport or an instrument. Getting stuck is part of it. Ask a question and try again.' WHERE id = 2");
identity_query("UPDATE posts SET body = 'Study tip: after you write some code, explain it out loud line by line.' WHERE id = 3");
identity_query(
    "INSERT INTO posts (author_user_id, organization_id, body, audience, status, created_at) VALUES
     (?, ?, 'Our Saturday Scratch club has volunteer places open. Bring patience, we bring the laptops.', 'adult', 'published', ?),
     (?, NULL, 'What is one thing you wish someone had told you before you studied engineering?', 'adult', 'published', ?)",
    [$members[0], $club, $at('-2 hours'), 6, $at('-1 day')]
);
identity_query(
    "INSERT INTO comments (post_id, author_user_id, body) VALUES
     (1, 4, 'So glad to have you. The session starts with a short welcome.'),
     (1, 6, 'Seconded. My first time was much less scary than I expected.')"
);
identity_query('INSERT INTO post_likes (post_id, user_id) VALUES (1, 4), (1, 6), (1, ?), (2, 5), (2, ?)', [$members[0], $members[1]]);
identity_query('INSERT INTO follows (follower_id, followed_id) VALUES (5, 4), (5, 6), (4, 5), (6, 5), (?, 5)', [$members[0]]);
identity_query('INSERT INTO organization_follows (user_id, organization_id) VALUES (5, 1), (6, 1), (5, ?)', [$club]);

db()->commit();
echo "Extra demo content added.\n";
