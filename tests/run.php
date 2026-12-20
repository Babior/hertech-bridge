<?php
// tests/run.php: end to end checks of the whole platform over real HTTP.
//   php tests/run.php
// Uses the database named in config/local.php plus "_test". That test database is
// DROPPED and rebuilt on every run. Your normal database is not touched.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
$root = dirname(__DIR__);
$config_file = getenv('HERTECH_CONFIG') ?: $root . '/config/local.php';
if (!is_file($config_file)) {
    exit("Copy config/local.example.php to config/local.php first.\n");
}
$config = require $config_file;
if (($config['app_env'] ?? '') !== 'local') {
    exit("Tests only run when app_env is local.\n");
}
$config['db_name'] = preg_replace('/_test$/', '', $config['db_name']) . '_test';
if (!preg_match('/^[A-Za-z0-9_]+$/', $config['db_name'])) {
    exit("db_name may only use letters, numbers and underscores.\n");
}
$work = sys_get_temp_dir() . '/hertech-test-' . getmypid();
mkdir($work . '/uploads', 0700, true);
$config['base_url'] = '';
$config['upload_dir'] = $work . '/uploads';
file_put_contents($work . '/config.php', '<?php return ' . var_export($config, true) . ';');

$dsn = 'mysql:host=' . $config['db_host'] . ';port=' . (int) $config['db_port'] . ';charset=utf8mb4';
$db = new PDO($dsn, $config['db_user'], $config['db_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("DROP DATABASE IF EXISTS `{$config['db_name']}`");

$password = 'Test-' . bin2hex(random_bytes(8));   // new for every run, never saved
putenv('DEMO_PASSWORD=' . $password);
putenv('HERTECH_CONFIG=' . $work . '/config.php');
$setup = proc_open([PHP_BINARY, $root . '/database/setup.php'], [1 => ['file', $work . '/setup.log', 'w'], 2 => STDERR], $pipes);
if (proc_close($setup) !== 0) {
    exit("Setup failed.\n");
}
$db->exec("USE `{$config['db_name']}`");

$port = 8765;
if (PHP_OS_FAMILY !== 'Windows') {
    putenv('PHP_CLI_SERVER_WORKERS=4');
}
$server = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $root, $root . '/router.php'],
    [1 => ['file', $work . '/server.log', 'w'], 2 => ['file', $work . '/server.log', 'a']],
    $pipes
);
register_shutdown_function(function () use ($server, $work) {
    if (PHP_OS_FAMILY !== 'Windows') {
        exec('pkill -P ' . (int) proc_get_status($server)['pid']);   // the server's own workers
    }
    proc_terminate($server);
    foreach (glob($work . '/uploads/*') + glob($work . '/*') as $file) {
        is_file($file) && unlink($file);
    }
    @rmdir($work . '/uploads');
    @rmdir($work);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}

// ---------- A tiny browser ----------
final class Browser
{
    private CurlHandle $curl;
    public int $status = 0;
    public string $body = '';
    public string $location = '';

    public function __construct(private string $base)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_HEADER => true]);
    }

    private function send(string $path): self
    {
        curl_setopt($this->curl, CURLOPT_URL, $this->base . $path);
        $raw = (string) curl_exec($this->curl);
        $size = curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->body = substr($raw, $size);
        $this->location = preg_match('/^Location: (\S+)/mi', substr($raw, 0, $size), $m) ? $m[1] : '';
        return $this;
    }

    public function get(string $path): self
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($path);
    }

    public function token(): string
    {
        foreach (['/policies.php', '/survey.php'] as $page) {
            if (preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $this->get($page)->body, $m)) {
                return $m[1];
            }
        }
        return '';
    }

    // POSTs a form with the CSRF token, then follows one redirect so flash messages can be read
    public function post(string $path, array $fields, bool $with_token = true, bool $follow = true): self
    {
        if ($with_token) {
            $fields['csrf_token'] = $this->token();
        }
        $has_file = (bool) array_filter($fields, fn($v) => $v instanceof CURLFile);
        curl_setopt($this->curl, CURLOPT_POST, true);
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, $has_file ? $fields : http_build_query($fields));
        $this->send($path);
        if ($follow && $this->status === 303) {
            $status = $this->status;
            $this->get($this->location);
        }
        return $this;
    }

    // Sets up a POST without sending it, so several can be sent together
    public function prepare(string $path, array $fields): CurlHandle
    {
        curl_setopt($this->curl, CURLOPT_URL, $this->base . $path);
        curl_setopt($this->curl, CURLOPT_POST, true);
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($fields));
        return $this->curl;
    }

    public function sees(string $text): bool
    {
        return str_contains($this->body, $text);
    }
}

$passed = 0;
$failed = [];
function check(string $name, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed[] = $name;
    echo ($ok ? '  ok    ' : '  FAIL  ') . $name . "\n";
}
function value(string $sql, array $params = []): mixed
{
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement->fetchColumn();
}

$base = "http://127.0.0.1:$port";
$sign_in = function (string $email, ?string $with = null) use ($base, $password): Browser {
    $browser = new Browser($base);
    $browser->post('/actions/identity/login.php', ['email' => $email, 'password' => $with ?? $password]);
    return $browser;
};
// No page may show a PHP error
$clean = fn(Browser $b): bool => !preg_match('/(Fatal error|Warning<\/b>|Notice<\/b>|Deprecated<\/b>|Something went wrong)/', $b->body);

echo "Visitors\n";
$guest = new Browser($base);
foreach (['/index.php', '/about.php', '/policies.php', '/survey.php', '/login.php', '/register.php'] as $page) {
    check("guest can open $page", $guest->get($page)->status === 200 && $clean($guest));
}
foreach (['/feed.php', '/discover.php', '/admin.php', '/activity.php', '/network.php', '/search.php', '/record.php', '/calendar.php?id=1'] as $page) {
    check("guest is sent to log in from $page", $guest->get($page)->status === 303 && str_contains($guest->location, 'login.php'));
}
foreach (['/config/local.php', '/database/schema.sql', '/includes/functions.php', '/.git/config', '/README.md', '/tests/run.php'] as $page) {
    check("private file $page is blocked", $guest->get($page)->status === 404);
}

echo "Registration and sign in\n";
$fields = ['full_name' => 'Tess Tester', 'email' => 'tess@test.example', 'password' => $password,
           'password_confirm' => $password, 'birth_date' => '1999-01-01', 'accept_terms' => '1'];
(new Browser($base))->post('/actions/identity/register.php', ['birth_date' => date('Y-m-d', strtotime('-15 years'))] + $fields);
check('an under 18 cannot register', !value('SELECT 1 FROM users WHERE email = ?', ['tess@test.example']));
(new Browser($base))->post('/actions/identity/register.php', $fields + ['role' => 'super_admin', 'account_type' => 'youth']);
check('an adult can register', (bool) value('SELECT 1 FROM users WHERE email = ?', ['tess@test.example']));
check('a forged role is ignored', value('SELECT role FROM users WHERE email = ?', ['tess@test.example']) === 'member');
check('a wrong password is refused', $sign_in('tess@test.example', 'not-the-password')->get('/feed.php')->status === 303);

$tess = $sign_in('tess@test.example');
$ama = $sign_in('owner@test.example');
$kojo = $sign_in('volunteer1@test.example');
$esi = $sign_in('volunteer2@test.example');
$youth = $sign_in('youth@test.example');
$mod = $sign_in('mod@test.example');
$admin = $sign_in('admin@test.example');
$super = $sign_in('super@test.example');
$id = fn(string $email): int => (int) value('SELECT id FROM users WHERE email = ?', [$email]);

echo "Every page opens for the right people\n";
foreach (['/feed.php', '/discover.php', '/organizations.php', '/organization.php?id=1', '/opportunity.php?id=1', '/activity.php',
          '/network.php', '/profile.php', '/profile-edit.php', '/impact.php', '/organization-edit.php', '/post.php?id=1',
          '/search.php?q=coding', '/record.php', '/profile.php?id=4'] as $page) {
    check("member opens $page", $kojo->get($page)->status === 200 && $clean($kojo));
}
foreach (['/opportunity-edit.php?organization_id=1', '/manage-applications.php?id=1', '/manage-impact.php?id=2',
          '/opportunity-edit.php?id=1', '/organization-edit.php?id=1'] as $page) {
    check("owner opens $page", $ama->get($page)->status === 200 && $clean($ama));
}
check('moderator opens the queue', $mod->get('/moderation.php')->status === 200 && $clean($mod));
check('admin opens admin', $admin->get('/admin.php')->status === 200 && $clean($admin));
check('super admin opens the audit log', $super->get('/audit.php')->status === 200 && $clean($super));

echo "Permissions\n";
check('member cannot open admin', $kojo->get('/admin.php')->status === 403);
check('member cannot open moderation', $kojo->get('/moderation.php')->status === 403);
check('admin cannot open the audit log', $admin->get('/audit.php')->status === 403);
check('admin does not own other organisations', $admin->get('/manage-impact.php?id=2')->status === 404);
check('member cannot manage applications', $kojo->get('/manage-applications.php?id=1')->status === 404);
foreach (['/discover.php', '/activity.php', '/impact.php', '/organizations.php', '/network.php', '/opportunity.php?id=1',
          '/search.php?q=coding', '/record.php', '/calendar.php?id=1'] as $page) {
    check("youth account is refused $page", $youth->get($page)->status === 403);
}
check('youth feed shows the youth safe update', $youth->get('/feed.php')->status === 200 && $youth->sees('Coding is a skill you practise') && !$youth->sees('Just signed up'));
check('actions reject GET', $kojo->get('/actions/opportunities/apply.php')->status === 405);
check('actions reject a missing CSRF token', $kojo->post('/actions/opportunities/apply.php', ['opportunity_id' => 1], false)->status === 403);
check('youth cannot apply', $youth->post('/actions/opportunities/apply.php', ['opportunity_id' => 1])->status === 403);
check('admin cannot set roles', $admin->post('/actions/impact/set-user-role.php', ['user_id' => $id('tess@test.example'), 'role' => 'admin'])->status === 403);

echo "Record, calendar and search\n";
check('the record lists your own checked hours', $kojo->get('/record.php')->sees('Reading buddies') && $kojo->sees('Kojo Boateng'));
check('the record leaves out other people\'s hours', !$kojo->sees('Science fair mentoring'));
check('an activity downloads as a calendar file', $kojo->get('/calendar.php?id=1')->sees('BEGIN:VCALENDAR') && $kojo->sees('SUMMARY:Intro to coding'));
check('a draft has no calendar file for others', $kojo->get('/calendar.php?id=3')->status === 404);
$esi_link = 'profile.php?id=' . $id('volunteer2@test.example') . '"';
check('search finds a person', $kojo->get('/search.php?q=Esi')->sees($esi_link));
check('search survives SQL characters too', $kojo->get('/search.php?q=' . rawurlencode("%' OR 1=1 --"))->status === 200 && $clean($kojo) && !$kojo->sees($esi_link));
check('search never shows a youth account', !$kojo->get('/search.php?q=Yaa')->sees('profile.php?id=' . $id('youth@test.example') . '"'));

// The sample data already holds some history, so later checks count what changes
$completed_before = (int) value("SELECT COUNT(*) FROM opportunities WHERE status = 'completed'");
$audit_count = fn(): int => (int) value("SELECT COUNT(*) FROM audit_logs WHERE action IN ('organization_verify', 'activity_complete', 'hours_verify')");
$audit_before = $audit_count();

echo "Organisation and activity\n";
$org_fields = ['organization_id' => 0, 'name' => 'Tess Robotics', 'type' => 'club', 'description' => 'Fictional test club.', 'location' => 'Accra'];
$tess->post('/actions/opportunities/save-organization.php', $org_fields);
$org = (int) value('SELECT id FROM organizations WHERE name = ?', ['Tess Robotics']);
check('a member can request an organisation page', $org > 0 && value('SELECT status FROM organizations WHERE id = ?', [$org]) === 'pending');
check('a pending organisation is hidden from others', $kojo->get("/organization.php?id=$org")->status === 404);
check('a pending organisation cannot create activities', $tess->get("/opportunity-edit.php?organization_id=$org")->status === 403);
$admin->post('/actions/impact/review-organization.php', ['organization_id' => $org, 'decision' => 'verify']);
check('admin verifies the organisation', value('SELECT status FROM organizations WHERE id = ?', [$org]) === 'verified');
$tess->post('/actions/opportunities/save-organization.php', ['organization_id' => $org, 'name' => 'Renamed'] + $org_fields);
check('a verified name cannot be changed', value('SELECT name FROM organizations WHERE id = ?', [$org]) === 'Tess Robotics');

$when = fn(string $change): string => gmdate('Y-m-d\TH:i', strtotime($change));
$activity = ['opportunity_id' => 0, 'organization_id' => $org, 'title' => 'Robot <script>alert(1)</script> day',
    'description' => 'Fictional test activity.', 'category' => 'stem', 'location' => 'Accra', 'mode' => 'in_person',
    'starts_at' => $when('+9 days'), 'ends_at' => $when('+9 days +2 hours'), 'capacity' => 1, 'child_facing' => '1'];
$tess->post('/actions/opportunities/save-opportunity.php', ['ends_at' => $when('+8 days')] + $activity);
check('an end before the start is refused', !value('SELECT 1 FROM opportunities WHERE organization_id = ?', [$org]));
$tess->post('/actions/opportunities/save-opportunity.php', ['capacity' => 500] + $activity);
check('too many places are refused', !value('SELECT 1 FROM opportunities WHERE organization_id = ?', [$org]));
$kojo->post('/actions/opportunities/save-opportunity.php', $activity);
check('someone else cannot create for the organisation', !value('SELECT 1 FROM opportunities WHERE organization_id = ?', [$org]));
$tess->post('/actions/opportunities/save-opportunity.php', $activity);
$opp = (int) value('SELECT id FROM opportunities WHERE organization_id = ?', [$org]);
check('the owner saves a draft', $opp > 0);
check('a draft is hidden from others', $kojo->get("/opportunity.php?id=$opp")->status === 404);
$tess->post('/actions/opportunities/change-opportunity-status.php', ['opportunity_id' => $opp, 'decision' => 'publish']);
check('the owner publishes', value('SELECT status FROM opportunities WHERE id = ?', [$opp]) === 'open');
check('typed HTML is shown as text', $kojo->get("/opportunity.php?id=$opp")->sees('&lt;script&gt;') && !$kojo->sees('<script>alert'));
check('search survives SQL characters', $kojo->get('/discover.php?q=' . rawurlencode("' OR 1=1 --"))->status === 200 && $clean($kojo));
check('search finds the activity', $kojo->get('/discover.php?q=Robot&category=stem')->sees("opportunity.php?id=$opp\""));

echo "Applications and capacity\n";
$apply = fn(Browser $b) => $b->post('/actions/opportunities/apply.php', ['opportunity_id' => $opp]);
$apply($tess);
check('an owner cannot apply to their own activity', !value('SELECT 1 FROM applications WHERE opportunity_id = ?', [$opp]));
$apply($kojo);
$apply($kojo);
$apply($esi);
check('one application per person', (int) value('SELECT COUNT(*) FROM applications WHERE opportunity_id = ?', [$opp]) === 2);
$application = fn(string $email): int => (int) value('SELECT id FROM applications WHERE opportunity_id = ? AND user_id = ?', [$opp, $id($email)]);
$state = fn(int $a): string => (string) value('SELECT status FROM applications WHERE id = ?', [$a]);
$a1 = $application('volunteer1@test.example');
$a2 = $application('volunteer2@test.example');
$esi->post('/actions/opportunities/withdraw.php', ['application_id' => $a2]);
check('a volunteer can withdraw', $state($a2) === 'withdrawn');
$apply($esi);
check('and apply again', $state($a2) === 'pending');
check('one volunteer cannot withdraw another', $esi->post('/actions/opportunities/withdraw.php', ['application_id' => $a1])->status === 404);
check('a stranger cannot accept', $kojo->post('/actions/opportunities/review-application.php', ['application_id' => $a2, 'decision' => 'accept'])->status === 404);

echo "Survey\n";
$page = $tess->post('/actions/impact/create-survey-round.php', ['opportunity_id' => $opp, 'phase' => 'baseline']);
preg_match('/shown only once\): ([0-9a-f]{32})/', $page->body, $m);
$code = $m[1] ?? '';
check('the owner gets a code once', $code !== '' && !$tess->get("/manage-impact.php?id=$opp")->sees($code));
check('only a hash of the code is stored', value('SELECT code_hash FROM survey_rounds WHERE opportunity_id = ?', [$opp]) === hash('sha256', $code));
$pupil = new Browser($base);
check('the code opens the questions', $pupil->post('/survey.php', ['intent' => 'lookup', 'code' => $code])->sees('name="q5"'));
$answers = ['code' => $code, 'q1' => 4, 'q2' => 5, 'q3' => 3, 'q4' => 4, 'q5' => 4];
$responses = fn(): int => (int) value('SELECT COUNT(*) FROM survey_responses s JOIN survey_rounds r ON r.id = s.survey_round_id WHERE r.opportunity_id = ?', [$opp]);
$pupil->post('/actions/impact/submit-survey.php', ['q5' => 9] + $answers);
check('an answer outside 1 to 5 is refused', $responses() === 0);
$pupil->post('/actions/impact/submit-survey.php', $answers);
$pupil->post('/actions/impact/submit-survey.php', $answers);
check('one answer per browser', $responses() === 1);
$pupil->post('/survey.php', ['intent' => 'next_participant', 'code' => $code]);
$pupil->post('/actions/impact/submit-survey.php', $answers);
check('a shared device can take the next person', $responses() === 2);
check('a wrong code is refused', !$pupil->post('/survey.php', ['intent' => 'lookup', 'code' => str_repeat('0', 32)])->sees('name="q5"'));
$before = $responses();
for ($i = 0; $i < 12; $i++) {
    $pupil->post('/survey.php', ['intent' => 'next_participant', 'code' => $code]);
    $pupil->post('/actions/impact/submit-survey.php', $answers);
}
check('a class of 12 can share one device', $responses() === $before + 12);
$guesser = new Browser($base);
for ($i = 0; $i < 10; $i++) {
    $guesser->post('/survey.php', ['intent' => 'lookup', 'code' => bin2hex(random_bytes(16))]);
}
check('guessing codes is slowed down', $guesser->post('/survey.php', ['intent' => 'lookup', 'code' => $code])->sees('Too many tries'));

$db->prepare('UPDATE survey_rounds SET closes_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE, opens_at = UTC_TIMESTAMP() - INTERVAL 1 DAY WHERE opportunity_id = ?')->execute([$opp]);
check('an expired code is refused', !(new Browser($base))->post('/survey.php', ['intent' => 'lookup', 'code' => $code])->sees('name="q5"'));

echo "Accepting\n";
$review = fn(int $a) => $tess->post('/actions/opportunities/review-application.php', ['application_id' => $a, 'decision' => 'accept']);
$review($a1);
$review($a2);
check('the first volunteer is accepted', $state($a1) === 'accepted');
check('capacity is never exceeded', $state($a2) === 'pending');
$tess->post('/actions/opportunities/save-opportunity.php', ['opportunity_id' => $opp, 'capacity' => 5] + $activity);
check('details freeze after the first application', (int) value('SELECT capacity FROM opportunities WHERE id = ?', [$opp]) === 1);
$tess->post('/actions/opportunities/change-opportunity-status.php', ['opportunity_id' => $opp, 'decision' => 'close']);
check('closing rejects the waiting ones', $state($a2) === 'rejected');

echo "Two acceptances at the same moment\n";
$tess->post('/actions/opportunities/save-opportunity.php', ['title' => 'Race day'] + $activity);
$race = (int) value('SELECT id FROM opportunities WHERE title = ?', ['Race day']);
$tess->post('/actions/opportunities/change-opportunity-status.php', ['opportunity_id' => $race, 'decision' => 'publish']);
foreach ([$kojo, $esi] as $volunteer) {
    $volunteer->post('/actions/opportunities/apply.php', ['opportunity_id' => $race]);
}
$waiting = $db->query("SELECT id FROM applications WHERE opportunity_id = $race ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
// Two separate sessions for the same organiser, each accepting a different person
$requests = [];
$multi = curl_multi_init();
foreach ($waiting as $application_id) {
    $session = $sign_in('tess@test.example');
    $token = $session->token();
    $handle = $session->prepare('/actions/opportunities/review-application.php',
        ['csrf_token' => $token, 'application_id' => $application_id, 'decision' => 'accept']);
    curl_multi_add_handle($multi, $handle);
    $requests[] = $handle;
}
// The test holds the lock on the activity, so both requests have to queue behind it
$db->beginTransaction();
$db->query("SELECT id FROM opportunities WHERE id = $race FOR UPDATE");
$until = microtime(true) + 1;
do {
    curl_multi_exec($multi, $running);
    curl_multi_select($multi, 0.1);
} while (microtime(true) < $until);
check('both requests wait for the activity lock', $running === 2);
$db->commit();
do {
    curl_multi_exec($multi, $running);
    curl_multi_select($multi, 0.1);
} while ($running > 0);
check('only one of them gets the last place', (int) value("SELECT COUNT(*) FROM applications WHERE opportunity_id = ? AND status = 'accepted'", [$race]) === 1);
check('a rejected applicant is not sent to a closed door', $tess->post('/actions/opportunities/change-opportunity-status.php', ['opportunity_id' => $race, 'decision' => 'cancel'])->status === 200
    && !$esi->get('/activity.php')->sees("opportunity.php?id=$race\""));

echo "Attendance and hours\n";
$mark = fn() => $tess->post('/actions/impact/mark-attendance.php', ['application_id' => $a1, 'decision' => 'attended']);
$mark();
check('no attendance before the activity ends', $state($a1) === 'accepted');
// Move the activity into the past, as if the day has happened
$db->prepare('UPDATE opportunities SET starts_at = UTC_TIMESTAMP() - INTERVAL 3 HOUR, ends_at = UTC_TIMESTAMP() - INTERVAL 1 HOUR WHERE id = ?')->execute([$opp]);
$finish = fn(int $people, int $girls) => $tess->post('/actions/impact/complete-opportunity.php', ['opportunity_id' => $opp, 'actual_participants' => $people, 'actual_girls' => $girls]);
$status = fn(): string => (string) value('SELECT status FROM opportunities WHERE id = ?', [$opp]);
$finish(10, 8);
check('cannot complete with attendance unmarked', $status() === 'closed');
$mark();
check('attendance is recorded', $state($a1) === 'attended');
$finish(10, 11);
check('girls cannot exceed participants', $status() === 'closed');
$finish(10, 8);
$finish(99, 99);
check('the activity completes once', $status() === 'completed' && (int) value('SELECT actual_participants FROM opportunities WHERE id = ?', [$opp]) === 10);

$minutes_before = (int) value("SELECT COALESCE(SUM(verified_minutes), 0) FROM applications WHERE user_id = ?", [$id('volunteer1@test.example')]);
$claim = fn(int $minutes) => $kojo->post('/actions/impact/claim-hours.php', ['application_id' => $a1, 'claimed_minutes' => $minutes]);
$hours = fn(): string => (string) value('SELECT hours_status FROM applications WHERE id = ?', [$a1]);
$claim(600);
check('a claim longer than the activity is refused', $hours() === 'none');
$claim(120);
check('a volunteer claims hours', $hours() === 'submitted');
$verify = fn(Browser $b, int $minutes) => $b->post('/actions/impact/verify-hours.php', ['application_id' => $a1, 'decision' => 'verify', 'verified_minutes' => $minutes]);
check('a volunteer cannot verify their own hours', $verify($kojo, 120)->status === 404 && $hours() === 'submitted');
$verify($tess, 500);
check('verifying more than claimed is refused', $hours() === 'submitted');
$verify($tess, 90);
check('the owner verifies the hours', $hours() === 'verified');
check('the hours show on the volunteer activity page', (int) value("SELECT SUM(verified_minutes) FROM applications WHERE user_id = ?", [$id('volunteer1@test.example')]) === $minutes_before + 90 && $kojo->get('/activity.php')->sees('1.5 hours verified'));
check('the public impact totals count the event', $guest->get('/index.php')->sees('Activities completed') && (int) value("SELECT COUNT(*) FROM opportunities WHERE status = 'completed'") === $completed_before + 1);
check('the impact page compares the seeded surveys, 40% before and 80% after', $kojo->get('/impact.php')->sees('<strong>40%</strong>') && $kojo->sees('<strong>80%</strong>'));
check('decisions are in the audit log', $audit_count() === $audit_before + 3);

echo "Feed, images and moderation\n";
$kojo->post('/actions/community/save-post.php', ['post_id' => 0, 'body' => 'A test update from Kojo', 'organization_id' => 0, 'audience' => 'adult']);
$post = (int) value('SELECT id FROM posts WHERE body = ?', ['A test update from Kojo']);
check('a member can post', $post > 0 && $esi->get('/feed.php')->sees('A test update from Kojo'));
foreach ([1, 2] as $_) {
    $esi->post('/actions/community/like.php', ['post_id' => $post, 'intent' => 'like']);
}
check('a like counts once', (int) value('SELECT COUNT(*) FROM post_likes WHERE post_id = ?', [$post]) === 1);
$esi->post('/actions/community/comment.php', ['post_id' => $post, 'body' => 'Nice one']);
check('a member can comment', (bool) value('SELECT 1 FROM comments WHERE post_id = ?', [$post]));
$png = $work . '/photo.png';
$image = imagecreatetruecolor(40, 40);
imagepng($image, $png);
$fake = $work . '/fake.png';
file_put_contents($fake, '<?php echo 1;');
$upload = fn(string $file, string $body) => $kojo->post('/actions/community/save-post.php',
    ['post_id' => 0, 'body' => $body, 'organization_id' => 0, 'audience' => 'adult', 'image' => new CURLFile($file, 'image/png', 'photo.png')]);
$upload($fake, 'Fake picture');
check('a file that is not an image is refused', !value('SELECT 1 FROM posts WHERE body = ?', ['Fake picture']));
$upload($png, 'Real picture');
$picture = (int) value('SELECT id FROM posts WHERE body = ?', ['Real picture']);
check('an image post waits for review', value('SELECT status FROM posts WHERE id = ?', [$picture]) === 'pending');
check('others cannot fetch a waiting image', $esi->get("/image.php?post_id=$picture")->status === 404);
$mod->post('/actions/community/moderate-post.php', ['post_id' => $picture, 'decision' => 'approve']);
check('after approval the image is served', $esi->get("/image.php?post_id=$picture")->status === 200);

$edit = fn(Browser $b, string $body) => $b->post('/actions/community/save-post.php', ['post_id' => $post, 'body' => $body, 'organization_id' => 0, 'audience' => 'adult']);
$body = fn(): string => (string) value('SELECT body FROM posts WHERE id = ?', [$post]);
check('another member cannot edit the post', $edit($esi, 'Changed by someone else')->status === 404 && $body() === 'A test update from Kojo');
$edit($kojo, 'An edited update from Kojo');
check('the author can edit it', $body() === 'An edited update from Kojo');
file_put_contents($work . '/big.png', file_get_contents($png) . str_repeat('A', 3 * 1024 * 1024));
$upload($work . '/big.png', 'Too large');
check('an image over 2 MB is refused', !value('SELECT 1 FROM posts WHERE body = ?', ['Too large']));
$upload($png, 'Second picture');
$second = (int) value('SELECT id FROM posts WHERE body = ?', ['Second picture']);
$decide = fn(Browser $b, int $p, string $decision) => $b->post('/actions/community/moderate-post.php', ['post_id' => $p, 'decision' => $decision]);
$post_status = fn(int $p): string => (string) value('SELECT status FROM posts WHERE id = ?', [$p]);
check('a member cannot moderate', $decide($kojo, $second, 'approve')->status === 403 && $post_status($second) === 'pending');
$decide($mod, $second, 'reject');
check('a moderator can reject', $post_status($second) === 'rejected');
$decide($mod, $picture, 'remove');
check('a moderator can remove', $post_status($picture) === 'removed' && $esi->get("/image.php?post_id=$picture")->status === 404);

echo "Reports, blocking and suspension\n";
$esi->post('/actions/community/report.php', ['target_type' => 'user', 'target_id' => $id('tess@test.example'), 'reason' => 'spam', 'details' => 'Test report']);
$report = (int) value("SELECT id FROM reports WHERE target_type = 'user'");
check('a member can be reported', $report > 0);
$mod->post('/actions/community/resolve-report.php', ['report_id' => $report, 'decision' => 'escalate']);
check('the moderator escalates', $admin->get('/admin.php')->sees('Test report'));
$admin->post('/actions/impact/resolve-account-report.php', ['report_id' => $report, 'decision' => 'resolve']);
check('the admin closes it', value('SELECT status FROM reports WHERE id = ?', [$report]) === 'resolved');
$kojo->post('/actions/identity/block.php', ['target_user_id' => $id('tess@test.example'), 'intent' => 'block']);
check('blocking hides the organisation', $kojo->get("/organization.php?id=$org")->status === 404);
$review_org = fn(string $decision) => $admin->post('/actions/impact/review-organization.php', ['organization_id' => $org, 'decision' => $decision]);
$review_org('suspend');
check('a suspended organisation is hidden', $esi->get("/organization.php?id=$org")->status === 404 && $esi->get("/opportunity.php?id=$opp")->status === 404);
$review_org('restore');
check('and comes back when restored', $esi->get("/organization.php?id=$org")->status === 200);
$kojo->post('/actions/identity/block.php', ['target_user_id' => $id('volunteer2@test.example'), 'intent' => 'block']);
check('a blocked person leaves the search results', !$kojo->get('/search.php?q=Esi')->sees($esi_link));
check('a blocked person and their comment disappear', !$kojo->get("/post.php?id=$post")->sees('Nice one') && $esi->get("/post.php?id=$post")->status === 404);
$kojo->post('/actions/community/remove-post.php', ['post_id' => $post]);
check('the author can remove their post', $post_status($post) === 'removed');
$set_status = fn(Browser $b, string $email, string $to) => $b->post('/actions/impact/set-user-status.php', ['user_id' => $id($email), 'status' => $to]);
$is = fn(string $email): string => (string) value('SELECT status FROM users WHERE email = ?', [$email]);
$set_status($admin, 'super@test.example', 'suspended');
$set_status($admin, 'admin@test.example', 'suspended');
check('an admin cannot suspend staff or themselves', $is('super@test.example') === 'active' && $is('admin@test.example') === 'active');
$set_status($admin, 'tess@test.example', 'suspended');
check('a suspended member is signed out', $tess->get('/feed.php')->status === 303);
check('and their activities are hidden', $esi->get("/opportunity.php?id=$opp")->status === 404);
$set_status($admin, 'tess@test.example', 'active');
$super->post('/actions/impact/set-user-role.php', ['user_id' => $id('volunteer2@test.example'), 'role' => 'moderator']);
check('a super admin can change a role', $esi->get('/moderation.php')->status === 200);
$super->post('/actions/impact/set-user-role.php', ['user_id' => $id('youth@test.example'), 'role' => 'admin']);
check('a youth account cannot get a role', value('SELECT role FROM users WHERE email = ?', ['youth@test.example']) === 'member');

echo "Follow up survey dates\n";
require $root . '/includes/impact.php';
check('31 May opens 31 August', impact_followup_window('2026-05-31 12:00:00')[0] === '2026-08-31 12:00:00');
check('30 November opens at the end of February', impact_followup_window('2026-11-30 12:00:00')[0] === '2027-02-28 12:00:00');

$log = (string) file_get_contents($work . '/server.log');
check('the server log has no PHP errors', !preg_match('/PHP (Fatal|Warning|Notice|Deprecated)|HerTech Bridge error/', $log));
if ($failed) {
    preg_match_all('/.*(PHP |HerTech).*/', $log, $lines);
    echo implode("\n", array_slice($lines[0], -10)) . "\n";
}
echo "\n$passed passed, " . count($failed) . " failed\n";
exit($failed ? 1 : 0);
