<?php
// database/demo-data.php: invented people, organisations and activities so the site looks lived in.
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

// ---------- People ----------

// Friendlier names for the seeded accounts: id => [name, headline, skills, affiliation, location]
$names = [
    1 => ['Kwame Asante', 'Platform super administrator', '', '', 'Accra'],
    2 => ['Akosua Frimpong', 'Platform administrator', '', '', 'Accra'],
    3 => ['Yaw Darko', 'Community moderator', '', '', 'Tema'],
    4 => ['Ama Mensah', 'STEM club coordinator', 'Teaching, Planning', 'Sunbird Junior High', 'Berekuso'],
    5 => ['Kojo Boateng', 'Computer science student and volunteer mentor', 'PHP, Mentoring, Robotics', 'Adinkra University', 'Accra'],
    6 => ['Esi Owusu', 'Engineering student', 'Electronics, Public speaking', 'Adinkra University', 'Kumasi'],
    7 => ['Yaa Student', '', '', '', ''],
];
foreach ($names as $id => $person) {
    identity_query('UPDATE users SET full_name = ?, headline = ?, skills = ?, affiliation = ?, location = ? WHERE id = ?', array_merge($person, [$id]));
}
identity_query("UPDATE users SET bio = 'I run the after school STEM club and look for volunteers who enjoy explaining things.' WHERE id = 4");
identity_query("UPDATE users SET bio = 'I like helping beginners write their first program. Ask me about web pages, robots and how to read an error message without panic.' WHERE id = 5");
identity_query("UPDATE users SET bio = 'Third year electrical engineering. I bring breadboards and a lot of spare batteries.' WHERE id = 6");

$add_user = db()->prepare(
    "INSERT INTO users (full_name, email, password_hash, birth_date, account_type, role, headline, bio, skills, affiliation, location, terms_accepted_at)
     VALUES (?, ?, ?, '2000-03-12', 'adult', 'member', ?, ?, ?, ?, ?, UTC_TIMESTAMP())"
);
$ids = [];
foreach ([
    'abena' => ['Abena Sarpong', 'abena@test.example', 'Data analyst who mentors girls in maths', 'I started a Saturday coding circle so beginners have somewhere to practise.', 'Statistics, Excel, Scratch', 'Kente Analytics', 'Accra'],
    'efua'  => ['Efua Quaye', 'efua@test.example', 'Product designer', 'I design lesson sheets that a nervous first time mentor can follow.', 'Design, Research, Writing', 'Sankofa Studio', 'Takoradi'],
    'nana'  => ['Nana Adjei', 'nana@test.example', 'Electrical engineer', 'Happy to show how the lights in a room are really wired.', 'Arduino, Soldering, Safety', 'Volta Power Works', 'Kumasi'],
] as $key => $m) {
    $add_user->execute([$m[0], $m[1], password_hash($password, PASSWORD_DEFAULT), $m[2], $m[3], $m[4], $m[5], $m[6]]);
    $ids[$key] = (int) db()->lastInsertId();
}
[$abena, $efua, $nana] = [$ids['abena'], $ids['efua'], $ids['nana']];
[$ama, $kojo, $esi] = [4, 5, 6];

// ---------- Organisations ----------

identity_query("UPDATE organizations SET name = 'Sunbird Junior High', description = 'A junior high school with an after school STEM club for girls. We welcome volunteers who enjoy explaining things and staying with a question until it makes sense.' WHERE id = 1");
identity_query("UPDATE organizations SET name = 'Circuit Sisters', description = 'Weekend electronics sessions for girls in upper primary.' WHERE id = 2");

$add_org = db()->prepare(
    "INSERT INTO organizations (owner_user_id, name, type, description, location, status, created_at) VALUES (?, ?, ?, ?, ?, 'verified', ?)"
);
$org = function (array $values) use ($add_org): int {
    $add_org->execute($values);
    return (int) db()->lastInsertId();
};
$circle = $org([$abena, 'Accra Code Circle', 'club', 'Volunteers who teach coding on Saturdays, with shared laptops and patient mentors. Beginners are the whole point.', 'Accra', $at('-130 days')]);
$baobab = $org([$efua, 'Baobab Reading Corner', 'community', 'A neighbourhood library corner that runs reading, puzzle and design afternoons.', 'Takoradi', $at('-120 days')]);
$harmattan = $org([$nana, 'Harmattan Community School', 'school', 'A community school building its first science and electronics club.', 'Kumasi', $at('-115 days')]);

// ---------- Activities ----------

identity_query(
    "UPDATE opportunities SET title = 'Intro to coding: build your first web page', capacity = 5,
     description = 'Help a small group of pupils write their first HTML page. Volunteers sit with two or three pupils each and answer questions. The school provides laptops. No teaching experience is needed, only patience.'
     WHERE id = 1"
);
identity_query("UPDATE opportunities SET title = 'Robotics taster day', description = 'Pupils built and programmed simple line following robots.' WHERE id = 2");
identity_query("UPDATE opportunities SET title = 'Career talk: women in technology', description = 'A panel where volunteers describe their jobs and answer questions.' WHERE id = 3");

$add_activity = db()->prepare(
    'INSERT INTO opportunities (organization_id, title, description, category, location, mode, starts_at, ends_at, capacity, status, child_facing, actual_participants, actual_girls)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$activity = function (array $values) use ($add_activity): int {
    $add_activity->execute($values);
    return (int) db()->lastInsertId();
};
$open = fn(int $o, string $title, string $text, string $category, string $place, string $mode, int $days, int $from, int $to, int $places, int $children): int =>
    $activity([$o, $title, $text, $category, $place, $mode, $day($days, $from), $day($days, $to), $places, 'open', $children, null, null]);
$done = fn(int $o, string $title, string $text, string $category, string $place, int $days, int $from, int $to, int $people, int $girls): int =>
    $activity([$o, $title, $text, $category, $place, 'in_person', $day($days, $from), $day($days, $to), 6, 'completed', 1, $people, $girls]);

$scratch = $open($circle, 'Saturday Scratch club', 'Guide beginners through making a short animated story in Scratch. You will help them plan it, build it and show it to the group at the end.', 'education', 'Osu, Accra', 'in_person', 5, 10, 13, 6, 1);
$maths = $open(1, 'Maths circle: patterns and puzzles', 'Work through number patterns and logic puzzles with a small group after school.', 'education', 'Berekuso', 'in_person', 8, 15, 17, 3, 1);
$online = $open($circle, 'Online mentoring hour', 'One hour video sessions for university students who want advice on getting into technology.', 'mentorship', 'Remote', 'remote', 12, 17, 18, 8, 0);
$nightlight = $open($harmattan, 'Build a night light: first electronics', 'Pupils wire a light sensor on a breadboard and take home what they learned. We bring the parts.', 'stem', 'Kumasi', 'in_person', 16, 9, 12, 5, 1);
$reading = $open($baobab, 'Reading and puzzles afternoon', 'Run logic puzzles and sit with pupils who want to practise reading aloud.', 'community', 'Takoradi', 'in_person', 21, 14, 16, 4, 1);
$posters = $open($baobab, 'Posters for science week', 'Design and write clear posters for a community science week, working from home.', 'other', 'Remote', 'remote', 25, 10, 12, 4, 0);

$spreadsheets = $done(1, 'Spreadsheet skills morning', 'Pupils learned to record and chart data from a science experiment.', 'stem', 'Berekuso', -45, 9, 12, 32, 21);
$html = $done($circle, 'Code and snacks: HTML basics', 'A first afternoon of tags, colours and pictures.', 'stem', 'Osu, Accra', -20, 13, 16, 18, 12);
$buddies = $done($baobab, 'Reading buddies', 'Volunteers paired with pupils to read and talk about a story.', 'community', 'Takoradi', -70, 14, 16, 25, 14);
$fair = $done($harmattan, 'Science fair mentoring', 'Mentors helped teams prepare and explain their experiments.', 'mentorship', 'Kumasi', -100, 9, 13, 60, 33);

// ---------- Applications and hours ----------

$apply = db()->prepare('INSERT INTO applications (opportunity_id, user_id, status) VALUES (?, ?, ?)');
foreach ([
    [1, $abena, 'accepted'], [1, $esi, 'accepted'], [1, $efua, 'pending'],
    [$scratch, $kojo, 'accepted'], [$scratch, $esi, 'accepted'], [$scratch, $nana, 'accepted'],
    [$maths, $abena, 'accepted'], [$maths, $nana, 'pending'],
    [$online, $esi, 'accepted'], [$online, $kojo, 'pending'],
    [$nightlight, $esi, 'accepted'],
] as $row) {
    $apply->execute($row);
}

$attended = db()->prepare(
    "INSERT INTO applications (opportunity_id, user_id, status, claimed_minutes, verified_minutes, hours_status, verified_by, verified_at)
     VALUES (?, ?, 'attended', ?, ?, 'verified', ?, ?)"
);
foreach ([
    [$spreadsheets, $kojo, 180, $ama, -40], [$html, $kojo, 150, $abena, -15], [$html, $esi, 150, $abena, -15],
    [$html, $efua, 150, $abena, -15], [$buddies, $kojo, 120, $efua, -65], [$buddies, $abena, 120, $efua, -65],
    [$fair, $esi, 240, $nana, -95], [$fair, $abena, 240, $nana, -95],
] as [$opportunity, $user, $minutes, $owner, $when]) {
    $attended->execute([$opportunity, $user, $minutes, $minutes, $owner, $at("$when days")]);
}
// One claim still waiting for the organiser to check
identity_query(
    "INSERT INTO applications (opportunity_id, user_id, status, claimed_minutes, hours_status) VALUES (?, ?, 'attended', 180, 'submitted')",
    [$spreadsheets, $nana]
);

// ---------- Feed ----------

identity_query("UPDATE posts SET body = 'Just signed up to help at the Saturday Scratch club. If you have never mentored before, come anyway. Sitting beside someone while they fix their first bug is the best part.', created_at = ? WHERE id = 1", [$at('-5 hours')]);
identity_query("UPDATE posts SET body = 'Coding is a skill you practise, like a sport or an instrument. Getting stuck is part of it. Ask a question and try again.', created_at = ? WHERE id = 2", [$at('-26 hours')]);
identity_query("UPDATE posts SET body = 'Study tip: after you write some code, explain it out loud line by line.', created_at = ? WHERE id = 3", [$at('-3 hours')]);

$add_post = db()->prepare(
    "INSERT INTO posts (author_user_id, organization_id, body, audience, status, created_at) VALUES (?, ?, ?, ?, 'published', ?)"
);
$post = function (int $author, ?int $organization, string $body, string $audience, string $when) use ($add_post, $at): int {
    $add_post->execute([$author, $organization, $body, $audience, $at($when)]);
    return (int) db()->lastInsertId();
};
$p_club = $post($abena, $circle, 'Our Saturday Scratch club has volunteer places open. Bring patience, we bring the laptops.', 'adult', '-2 hours');
$p_question = $post($esi, null, 'What is one thing you wish someone had told you before you studied engineering?', 'adult', '-20 hours');
$p_books = $post($efua, $baobab, 'The reading corner has a new shelf of science books. Come and help us read the first one out loud.', 'adult', '-2 days');
$post($nana, $harmattan, 'When your circuit does not light up, change one thing at a time and watch what happens. That is how engineers find faults.', 'youth_safe', '-3 days');
$post($efua, null, 'I made a one page lesson sheet for first time mentors. Happy to share it with any organiser who wants it.', 'adult', '-4 days');
$post($efua, $baobab, 'A good question is a sign that you are learning. Write yours down and bring it to the next session.', 'youth_safe', '-6 days');

$comment = db()->prepare('INSERT INTO comments (post_id, author_user_id, body, created_at) VALUES (?, ?, ?, ?)');
foreach ([
    [1, $ama, 'So glad to have you. The session starts with a short welcome.', '-4 hours'],
    [1, $esi, 'Seconded. My first time was much less scary than I expected.', '-3 hours'],
    [$p_club, $kojo, 'I will be there. Can I bring a friend who has never mentored?', '-90 minutes'],
    [$p_club, $abena, 'Yes please. They should apply on the activity page first so we can plan the seats.', '-60 minutes'],
    [$p_question, $kojo, 'That reading an error message slowly is a skill of its own.', '-18 hours'],
    [$p_question, $nana, 'Build small things often. A big project is just many small ones.', '-16 hours'],
    [$p_question, $abena, 'Ask the question even when you think it is obvious.', '-12 hours'],
] as [$post_id, $author, $body, $when]) {
    $comment->execute([$post_id, $author, $body, $at($when)]);
}

$like = db()->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)');
foreach ([
    1 => [$ama, $esi, $abena], 2 => [$kojo, $efua], $p_club => [$kojo, $esi, $efua, $nana],
    $p_question => [$kojo, $abena, $nana], $p_books => [$kojo, $abena],
] as $post_id => $people) {
    foreach ($people as $user) {
        $like->execute([$post_id, $user]);
    }
}

$follow = db()->prepare('INSERT INTO follows (follower_id, followed_id) VALUES (?, ?)');
foreach ([[$kojo, $ama], [$kojo, $esi], [$kojo, $abena], [$ama, $kojo], [$ama, $abena], [$esi, $kojo], [$esi, $nana],
          [$abena, $kojo], [$abena, $ama], [$efua, $abena], [$nana, $esi]] as $pair) {
    $follow->execute($pair);
}
$follow_org = db()->prepare('INSERT INTO organization_follows (user_id, organization_id) VALUES (?, ?)');
foreach ([[$kojo, 1], [$kojo, $circle], [$esi, 1], [$esi, $harmattan], [$efua, $circle], [$abena, $baobab], [$nana, 1]] as $pair) {
    $follow_org->execute($pair);
}

// ---------- A short history in the audit log ----------

$log = db()->prepare('INSERT INTO audit_logs (actor_user_id, action, target_type, target_id, details, created_at) VALUES (?, ?, ?, ?, ?, ?)');
foreach ([[1, '-200 days'], [$circle, '-129 days'], [$baobab, '-119 days'], [$harmattan, '-114 days']] as [$id, $when]) {
    $log->execute([2, 'organization_verify', 'organization', $id, '', $at($when)]);
}
foreach ([[$ama, $spreadsheets, '-44 days'], [$abena, $html, '-19 days'], [$efua, $buddies, '-69 days'], [$nana, $fair, '-99 days']] as [$owner, $id, $when]) {
    $log->execute([$owner, 'activity_complete', 'opportunity', $id, '', $at($when)]);
}

db()->commit();

// ---------- Two pictures for posts: woven patterns drawn here with GD, so there are no photos of people ----------

function demo_cloth(array $strips, array $words): ?string
{
    if (!extension_loaded('gd') || !is_dir(UPLOAD_DIR) || !is_writable(UPLOAD_DIR)) {
        return null;
    }
    $image = imagecreatetruecolor(1200, 600);
    $threads = ['gold' => 'f2b01e', 'green' => '0f7a52', 'red' => 'cf3620', 'indigo' => '24357a', 'ink' => '17130f', 'paper' => 'fffdf5'];
    $box = function (float $x, float $y, float $w, float $h, string $thread) use ($image, $threads): void {
        $colour = imagecolorallocate($image, ...sscanf($threads[$thread], '%02x%02x%02x'));
        imagefilledrectangle($image, (int) $x, (int) $y, (int) ($x + $w) - 1, (int) ($y + $h) - 1, $colour);
    };
    $size = 150;
    for ($col = 0; $col < 8; $col++) {
        [$main, $second, $third] = $strips[$col % count($strips)];
        for ($row = 0; $row < 4; $row++) {
            $x = $col * $size;
            $y = $row * $size;
            if (($row + $col) % 2 === 0) {                     // upright threads
                $box($x, $y, $size, $size, $main);
                foreach ([0.1, 0.28, 0.64, 0.82] as $left) {
                    $box($x + $left * $size, $y, 0.08 * $size, $size, $second);
                }
                $box($x + 0.46 * $size, $y, 0.08 * $size, $size, $third);
            } else {                                           // level patterns
                $box($x, $y, $size, $size, $second);
                if (($row + $col) % 4 === 1) {
                    foreach ([0.25, 0.5, 0.75, 1.0] as $step => $wide) {
                        $box($x + (1 - $wide) / 2 * $size, $y + $step * $size / 4, $wide * $size, $size / 4, $main);
                    }
                } else {
                    foreach ([0.12, 0.43, 0.74] as $i => $top) {
                        $box($x, $y + $top * $size, $size, 0.14 * $size, $i === 1 ? $third : $main);
                    }
                }
            }
        }
        $box($col * $size - 3, 0, 6, 600, 'paper');            // the seam between two strips
    }
    // A motif woven across the middle: a list of [column, row] squares on a 25 by 25 pixel grid
    foreach ($words as [$x, $y, $w, $h]) {
        $box($x - 8, $y - 8, $w + 16, $h + 16, 'ink');
    }
    foreach ($words as [$x, $y, $w, $h]) {
        $box($x, $y, $w, $h, 'paper');
    }
    $key = bin2hex(random_bytes(16)) . '.png';
    return imagepng($image, rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $key, 6) ? $key : null;
}

$pictures = [
    // Angle brackets and a slash: the Scratch club
    $p_club => demo_cloth(
        [['indigo', 'gold', 'paper'], ['green', 'gold', 'ink'], ['red', 'gold', 'ink'], ['gold', 'indigo', 'ink']],
        [[325, 275, 50, 50], [375, 225, 50, 50], [425, 175, 50, 50], [375, 325, 50, 50], [425, 375, 50, 50],
         [625, 175, 50, 75], [600, 250, 50, 100], [575, 350, 50, 75],
         [725, 175, 50, 50], [775, 225, 50, 50], [825, 275, 50, 50], [775, 325, 50, 50], [725, 375, 50, 50]]
    ),
    // Books on a shelf: the reading corner
    $p_books => demo_cloth(
        [['red', 'gold', 'ink'], ['green', 'gold', 'ink'], ['ink', 'gold', 'paper'], ['gold', 'green', 'ink']],
        [[350, 200, 75, 225], [450, 150, 50, 275], [525, 225, 100, 200], [650, 175, 50, 250], [725, 250, 75, 175], [300, 450, 600, 50]]
    ),
];
foreach ($pictures as $post_id => $key) {
    if ($key !== null) {
        identity_query('UPDATE posts SET image_key = ? WHERE id = ?', [$key, $post_id]);
    }
}
echo "Sample people, organisations and activities added.\n";
