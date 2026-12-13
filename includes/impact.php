<?php
// includes/impact.php
// Attendance, hours, anonymous surveys and impact totals (workstream: impact and administration).

const IMPACT_QUESTIONS = [
    'q1' => 'I am interested in learning how to code.',
    'q2' => 'I believe girls can succeed in technology careers.',
    'q3' => 'I know about careers that involve technology.',
    'q4' => 'I feel confident that I can learn technology skills.',
    'q5' => 'I would consider studying technology in the future.',
];

const IMPACT_SCALE = [1 => 'Strongly disagree', 2 => 'Disagree', 3 => 'Not sure', 4 => 'Agree', 5 => 'Strongly agree'];

// ---------- Shared functions (names fixed by the master guide) ----------

function get_user_impact(int $user_id): array
{
    $row = identity_query(
        "SELECT COUNT(*) AS activities,
                COALESCE(SUM(CASE WHEN a.hours_status = 'verified' THEN a.verified_minutes ELSE 0 END), 0) AS minutes
         FROM applications a JOIN opportunities p ON p.id = a.opportunity_id
         WHERE a.user_id = ? AND a.status = 'attended' AND p.status = 'completed'",
        [$user_id]
    )->fetch();
    return ['verified_minutes' => (int) $row['minutes'], 'completed_activities' => (int) $row['activities']];
}

function get_platform_impact(): array
{
    // Attendance counts come from the activity rows, never summed once per application
    $events = identity_query(
        "SELECT COUNT(*) AS completed,
                COUNT(DISTINCT CASE WHEN o.type = 'school' THEN p.organization_id END) AS schools,
                COALESCE(SUM(p.actual_participants), 0) AS participants,
                COALESCE(SUM(p.actual_girls), 0) AS girls
         FROM opportunities p JOIN organizations o ON o.id = p.organization_id
         WHERE p.status = 'completed'"
    )->fetch();
    $people = identity_query(
        "SELECT COALESCE(SUM(CASE WHEN a.hours_status = 'verified' THEN a.verified_minutes ELSE 0 END), 0) AS minutes,
                COUNT(DISTINCT a.user_id) AS volunteers
         FROM applications a JOIN opportunities p ON p.id = a.opportunity_id
         WHERE a.status = 'attended' AND p.status = 'completed'"
    )->fetch();
    $repeat = identity_query(
        "SELECT COUNT(*) FROM (
             SELECT p.organization_id FROM opportunities p JOIN organizations o ON o.id = p.organization_id
             WHERE p.status = 'completed' AND o.type = 'school'
             GROUP BY p.organization_id HAVING COUNT(*) >= 2
         ) repeated"
    )->fetchColumn();

    // Surveys: only activities that have both rounds with at least 5 answers each
    $rounds = identity_query(
        "SELECT r.opportunity_id, r.phase, COUNT(s.id) AS answers, COALESCE(SUM(s.q5 >= 4), 0) AS positive
         FROM survey_rounds r LEFT JOIN survey_responses s ON s.survey_round_id = r.id
         GROUP BY r.id, r.opportunity_id, r.phase"
    )->fetchAll();
    $by_activity = [];
    foreach ($rounds as $round) {
        $by_activity[$round['opportunity_id']][$round['phase']] = [(int) $round['answers'], (int) $round['positive']];
    }
    $totals = ['baseline' => [0, 0], 'followup' => [0, 0]];
    foreach ($by_activity as $phases) {
        if (!isset($phases['baseline'], $phases['followup'])
            || $phases['baseline'][0] < 5 || $phases['followup'][0] < 5) {
            continue;
        }
        foreach (['baseline', 'followup'] as $phase) {
            $totals[$phase][0] += $phases[$phase][0];
            $totals[$phase][1] += $phases[$phase][1];
        }
    }
    $percent = fn(array $t): ?float => $t[0] > 0 ? round($t[1] * 100 / $t[0], 1) : null;

    return [
        'completed_activities'    => (int) $events['completed'],
        'schools_reached'         => (int) $events['schools'],
        'participant_attendances' => (int) $events['participants'],
        'girls_attendances'       => (int) $events['girls'],
        'verified_minutes'        => (int) $people['minutes'],
        'active_volunteers'       => (int) $people['volunteers'],
        'repeat_schools'          => (int) $repeat,
        'baseline_count'          => $totals['baseline'][0],
        'followup_count'          => $totals['followup'][0],
        'baseline_interest_pct'   => $percent($totals['baseline']),
        'followup_interest_pct'   => $percent($totals['followup']),
    ];
}

// ---------- Helpers ----------

// Minutes shown as hours, for example 150 becomes "2.5"
function impact_hours(int $minutes): string
{
    return rtrim(rtrim(number_format($minutes / 60, 1), '0'), '.');
}

function impact_duration_minutes(array $opportunity): int
{
    $seconds = strtotime($opportunity['ends_at'] . ' UTC') - strtotime($opportunity['starts_at'] . ' UTC');
    return max(1, min(1440, intdiv($seconds, 60)));
}

// The follow-up survey opens three calendar months after the end (31 May becomes 31 August,
// 30 November becomes the last day of February) and stays open for 30 days.
function impact_followup_window(string $ends_at): array
{
    $end = new DateTimeImmutable($ends_at, new DateTimeZone('UTC'));
    $month = $end->modify('first day of this month')->modify('+3 months');
    $day = min((int) $end->format('j'), (int) $month->format('t'));
    $opens = $month->setDate((int) $month->format('Y'), (int) $month->format('n'), $day);
    return [$opens->format('Y-m-d H:i:s'), $opens->modify('+30 days')->format('Y-m-d H:i:s')];
}

// Finds an open survey round for a typed code, or null. Only the hash is stored.
function impact_find_open_round(string $code): ?array
{
    if (!preg_match('/^[0-9a-f]{32}$/', $code)) {
        return null;
    }
    $row = identity_query(
        "SELECT r.id, r.phase, r.closes_at, p.title, o.name AS organization_name
         FROM survey_rounds r
         JOIN opportunities p ON p.id = r.opportunity_id
         JOIN organizations o ON o.id = p.organization_id
         JOIN users u ON u.id = o.owner_user_id
         WHERE r.code_hash = ? AND r.opens_at <= UTC_TIMESTAMP() AND r.closes_at > UTC_TIMESTAMP()
           AND p.status <> 'cancelled' AND o.status = 'verified' AND u.status = 'active'",
        [hash('sha256', $code)]
    )->fetch();
    return $row ?: null;
}

// Slows down code guessing: at most 10 wrong codes in 15 minutes per browser session.
// Correct codes do not count, so a whole class can share one device.
function impact_survey_rate_limited(): bool
{
    $_SESSION['survey_failures'] = array_values(array_filter(
        $_SESSION['survey_failures'] ?? [],
        fn(int $time): bool => $time > time() - 900
    ));
    return count($_SESSION['survey_failures']) >= 10;
}

function impact_survey_note_failure(): void
{
    $_SESSION['survey_failures'][] = time();
}

// Loads an activity for its verified owner inside a transaction, or shows 404
function impact_lock_owned_opportunity(int $opportunity_id, int $user_id): array
{
    $opportunity = opp_lock_opportunity($opportunity_id);
    if ($opportunity === null || !can_manage_organization($user_id, (int) $opportunity['organization_id'])) {
        db()->rollBack();
        show_error_page(404, 'This activity is not available.');
    }
    return $opportunity;
}

function impact_post_id(string $field): int
{
    return (int) filter_var($_POST[$field] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 0]]);
}
