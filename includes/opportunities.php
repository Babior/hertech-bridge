<?php
// includes/opportunities.php
// Organisations and volunteering (workstream: opportunities).
// Holds the three shared functions from the master guide plus small helpers that start with opp_.

const OPP_CATEGORIES = [
    'stem'       => 'STEM',
    'education'  => 'Education',
    'mentorship' => 'Mentorship',
    'community'  => 'Community',
    'other'      => 'Other',
];

const OPP_ORG_TYPES = [
    'school'     => 'School',
    'university' => 'University',
    'ngo'        => 'NGO',
    'club'       => 'Club',
    'company'    => 'Company',
    'community'  => 'Community group',
];

const OPP_MODES = ['in_person' => 'In person', 'remote' => 'Remote'];

// One SELECT used everywhere, so every opportunity row has the same columns.
// accepted_count includes attended and no_show because those people held a place.
const OPP_SELECT = "
    SELECT p.*, o.name AS organization_name, o.status AS organization_status,
           o.owner_user_id, u.status AS owner_status,
           (SELECT COUNT(*) FROM applications a
             WHERE a.opportunity_id = p.id AND a.status IN ('accepted', 'attended', 'no_show')) AS accepted_count
    FROM opportunities p
    JOIN organizations o ON o.id = p.organization_id
    JOIN users u ON u.id = o.owner_user_id
";

// ---------- Shared functions (names fixed by the master guide) ----------

function get_opportunity(int $opportunity_id): ?array
{
    $row = identity_query(OPP_SELECT . ' WHERE p.id = ?', [$opportunity_id])->fetch();
    return $row ?: null;
}

function can_view_opportunity(array $viewer, array $opportunity): bool
{
    if (($viewer['account_type'] ?? '') !== 'adult' || ($viewer['status'] ?? '') !== 'active') {
        return false;
    }
    // The organisation owner can always preview their own activity
    if ((int) $opportunity['owner_user_id'] === (int) $viewer['id']) {
        return true;
    }
    if ($opportunity['organization_status'] !== 'verified' || $opportunity['owner_status'] !== 'active'
        || is_blocked((int) $viewer['id'], (int) $opportunity['owner_user_id'])) {
        return false;
    }
    if ($opportunity['status'] === 'open' && !opp_has_started($opportunity)) {
        return true;
    }
    // People who were accepted can still look back at the activity
    $application = opp_get_application((int) $opportunity['id'], (int) $viewer['id']);
    return $application !== null && in_array($application['status'], ['accepted', 'attended'], true);
}

function get_open_opportunities(int $limit = 50): array
{
    return identity_query(
        OPP_SELECT . " WHERE p.status = 'open' AND p.starts_at > UTC_TIMESTAMP()
                        AND o.status = 'verified' AND u.status = 'active' AND u.account_type = 'adult'
                      ORDER BY p.starts_at ASC, p.id ASC LIMIT ?",
        [$limit]
    )->fetchAll();
}

// Upcoming activities this viewer may open, optionally narrowed by words and category.
// Organisations in a block pair with the viewer are left out. The SQL text is fixed.
function opp_search(int $viewer_id, string $query = '', string $category = '', int $limit = 50): array
{
    $sql = OPP_SELECT . " WHERE p.status = 'open' AND p.starts_at > UTC_TIMESTAMP()
        AND o.status = 'verified' AND u.status = 'active' AND u.account_type = 'adult'
        AND NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.blocker_id = ? AND b.blocked_id = o.owner_user_id)
                                                OR (b.blocked_id = ? AND b.blocker_id = o.owner_user_id))";
    $params = [$viewer_id, $viewer_id];
    if ($query !== '') {
        $pattern = search_pattern($query);
        $sql .= " AND (p.title LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!'
                       OR p.location LIKE ? ESCAPE '!' OR o.name LIKE ? ESCAPE '!')";
        array_push($params, $pattern, $pattern, $pattern, $pattern);
    }
    if ($category !== '' && array_key_exists($category, OPP_CATEGORIES)) {
        $sql .= ' AND p.category = ?';
        $params[] = $category;
    }
    $sql .= ' ORDER BY p.starts_at ASC, p.id ASC LIMIT ?';
    $params[] = $limit;
    return identity_query($sql, $params)->fetchAll();
}

// The viewer's own application status for each activity: [activity id => status]
function opp_my_statuses(int $user_id): array
{
    $mine = [];
    foreach (identity_query('SELECT opportunity_id, status FROM applications WHERE user_id = ?', [$user_id]) as $row) {
        $mine[(int) $row['opportunity_id']] = $row['status'];
    }
    return $mine;
}

// ---------- Organisations ----------

function opp_get_organization(int $organization_id): ?array
{
    $row = identity_query(
        'SELECT o.*, u.full_name AS owner_name, u.status AS owner_status
         FROM organizations o JOIN users u ON u.id = o.owner_user_id
         WHERE o.id = ?',
        [$organization_id]
    )->fetch();
    return $row ?: null;
}

function opp_can_view_organization(array $viewer, array $organization): bool
{
    if ((int) $organization['owner_user_id'] === (int) $viewer['id']) {
        return true;
    }
    return $organization['status'] === 'verified'
        && $organization['owner_status'] === 'active'
        && !is_blocked((int) $viewer['id'], (int) $organization['owner_user_id']);
}

// Verified organisations this person owns
function opp_owned_verified_organizations(int $user_id): array
{
    return identity_query(
        "SELECT id, name FROM organizations WHERE owner_user_id = ? AND status = 'verified' ORDER BY name, id",
        [$user_id]
    )->fetchAll();
}

// Returns [clean values, list of error messages]
function opp_validate_organization(array $post): array
{
    $values = [
        'name'        => clean_text($post['name'] ?? ''),
        'type'        => clean_text($post['type'] ?? ''),
        'description' => clean_text($post['description'] ?? ''),
        'location'    => clean_text($post['location'] ?? ''),
    ];
    $errors = [];
    if ($values['name'] === '' || mb_strlen($values['name']) > 120 || has_control_characters($values['name'])) {
        $errors[] = 'The name must be 1 to 120 characters.';
    }
    if (!array_key_exists($values['type'], OPP_ORG_TYPES)) {
        $errors[] = 'Choose a type of organisation.';
    }
    if ($values['description'] === '' || mb_strlen($values['description']) > 2000) {
        $errors[] = 'The description must be 1 to 2000 characters.';
    }
    if ($values['location'] === '' || mb_strlen($values['location']) > 100 || has_control_characters($values['location'])) {
        $errors[] = 'The location must be 1 to 100 characters.';
    }
    return [$values, $errors];
}

// ---------- Opportunities ----------

function opp_has_started(array $opportunity): bool
{
    return strtotime($opportunity['starts_at'] . ' UTC') <= time();
}

function opp_has_ended(array $opportunity): bool
{
    return strtotime($opportunity['ends_at'] . ' UTC') <= time();
}

function opp_spots_left(array $opportunity): int
{
    return max(0, (int) $opportunity['capacity'] - (int) $opportunity['accepted_count']);
}

function opp_get_application(int $opportunity_id, int $user_id): ?array
{
    $row = identity_query(
        'SELECT * FROM applications WHERE opportunity_id = ? AND user_id = ?',
        [$opportunity_id, $user_id]
    )->fetch();
    return $row ?: null;
}

// Locks the activity row. Every change to applications locks this first, always in the same order.
// Must be called inside a transaction.
function opp_lock_opportunity(int $opportunity_id): ?array
{
    identity_query('SELECT id FROM opportunities WHERE id = ? FOR UPDATE', [$opportunity_id])->fetch();
    return get_opportunity($opportunity_id);
}

// "Berekuso · In person", or just "Remote" when both would say the same thing
function opp_place(array $opportunity): string
{
    $mode = OPP_MODES[$opportunity['mode']];
    return strcasecmp($opportunity['location'], $mode) === 0 ? $mode : $opportunity['location'] . ' · ' . $mode;
}

// Turns "2026-12-20T09:00" from a datetime-local box into "2026-12-20 09:00:00" (Accra is UTC)
function opp_parse_datetime(string $text): ?string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $text, new DateTimeZone('Africa/Accra'));
    if ($date === false || $date->format('Y-m-d\TH:i') !== $text) {
        return null;
    }
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

// Returns [clean values, list of error messages]
function opp_validate_opportunity(array $post): array
{
    $values = [
        'title'        => clean_text($post['title'] ?? ''),
        'description'  => clean_text($post['description'] ?? ''),
        'category'     => clean_text($post['category'] ?? ''),
        'location'     => clean_text($post['location'] ?? ''),
        'mode'         => clean_text($post['mode'] ?? ''),
        'starts_at'    => opp_parse_datetime(clean_text($post['starts_at'] ?? '')),
        'ends_at'      => opp_parse_datetime(clean_text($post['ends_at'] ?? '')),
        'capacity'     => filter_var($post['capacity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]),
        'child_facing' => clean_text($post['child_facing'] ?? '0'),
    ];
    $errors = [];
    if ($values['title'] === '' || mb_strlen($values['title']) > 120 || has_control_characters($values['title'])) {
        $errors[] = 'The title must be 1 to 120 characters.';
    }
    if ($values['description'] === '' || mb_strlen($values['description']) > 2000) {
        $errors[] = 'The description must be 1 to 2000 characters.';
    }
    if (!array_key_exists($values['category'], OPP_CATEGORIES)) {
        $errors[] = 'Choose a category.';
    }
    if (!array_key_exists($values['mode'], OPP_MODES)) {
        $errors[] = 'Choose in person or remote.';
    }
    if ($values['mode'] === 'remote' && $values['location'] === '') {
        $values['location'] = 'Remote';
    }
    if ($values['location'] === '' || mb_strlen($values['location']) > 120 || has_control_characters($values['location'])) {
        $errors[] = 'The location must be 1 to 120 characters.';
    }
    if ($values['starts_at'] === null || $values['ends_at'] === null) {
        $errors[] = 'Enter a valid start and end time.';
    } elseif ($values['ends_at'] <= $values['starts_at']) {
        $errors[] = 'The end must be after the start.';
    } elseif (strtotime($values['ends_at']) - strtotime($values['starts_at']) > 86400) {
        $errors[] = 'An activity can last at most 24 hours.';
    } elseif (strtotime($values['starts_at'] . ' UTC') <= time()) {
        $errors[] = 'The start must be in the future.';
    }
    if ($values['capacity'] === false) {
        $errors[] = 'Volunteer places must be a number from 1 to 100.';
    }
    if ($values['child_facing'] !== '0' && $values['child_facing'] !== '1') {
        $errors[] = 'Say whether volunteers will work with children.';
    }
    return [$values, $errors];
}

// ---------- Small display helpers ----------

function opp_status_badge(string $status): string
{
    return '<span class="badge opp-status opp-status-' . e($status) . '">' . e(ucfirst(str_replace('_', ' ', $status))) . '</span>';
}

function opp_format_when(array $opportunity): string
{
    $start = strtotime($opportunity['starts_at'] . ' UTC');
    $end = strtotime($opportunity['ends_at'] . ' UTC');
    if (date('Y-m-d', $start) === date('Y-m-d', $end)) {
        return date('D j M Y, H:i', $start) . ' to ' . date('H:i', $end);
    }
    return date('j M Y, H:i', $start) . ' to ' . date('j M Y, H:i', $end);
}

// A day and short month in a small box, for lists and cards
function opp_date_parts(string $utc): array
{
    $time = strtotime($utc . ' UTC');
    return [date('j', $time), date('M', $time)];
}

// One activity card, used on the discover, search and organisation pages
function opp_print_card(array $opportunity, ?string $my_status = null, bool $show_status = false): void
{
    [$day, $month] = opp_date_parts($opportunity['starts_at']);
    $capacity = max(1, (int) $opportunity['capacity']);
    $left = opp_spots_left($opportunity);
    ?>
    <article class="opp-card">
        <div class="opp-card-art"><?php echo weave_strip($opportunity['category'], (int) $opportunity['id']); ?></div>
        <p class="opp-date" aria-hidden="true">
            <span class="opp-date-day"><?php echo e($day); ?></span>
            <span class="opp-date-month"><?php echo e($month); ?></span>
        </p>
        <div class="opp-card-body">
            <p class="row opp-tags">
                <span class="badge badge-quiet"><?php echo e(OPP_CATEGORIES[$opportunity['category']]); ?></span>
<?php if ($show_status) : ?>
                <?php echo opp_status_badge($opportunity['status']); ?>
<?php endif; ?>
<?php if ((int) $opportunity['child_facing'] === 1) : ?>
                <span class="badge badge-teal">With children</span>
<?php endif; ?>
            </p>
            <h3><a href="<?php echo e(url('opportunity.php?id=' . (int) $opportunity['id'])); ?>"><?php echo e($opportunity['title']); ?></a></h3>
            <p class="opp-meta"><strong><?php echo e($opportunity['organization_name']); ?></strong> &middot; <?php echo e(opp_place($opportunity)); ?></p>
            <p class="opp-meta"><?php echo e(opp_format_when($opportunity)); ?></p>
            <div class="opp-card-foot">
<?php if ($opportunity['status'] === 'completed') : ?>
                <span><?php echo (int) $opportunity['actual_participants']; ?> took part, <?php echo (int) $opportunity['actual_girls']; ?> girls</span>
<?php elseif ($opportunity['status'] === 'cancelled') : ?>
                <span>This activity was cancelled.</span>
<?php else : ?>
<?php if ($capacity <= 12) : ?>
                <span class="seats" aria-hidden="true"><?php echo str_repeat('<i class="taken"></i>', $capacity - $left) . str_repeat('<i></i>', $left); ?></span>
<?php else : ?>
                <progress class="meter" max="<?php echo $capacity; ?>" value="<?php echo $capacity - $left; ?>" aria-label="Volunteer places filled"></progress>
<?php endif; ?>
                <span><?php echo $left === 0 ? 'Full' : e($left . ' of ' . $capacity . ' places left'); ?></span>
<?php endif; ?>
<?php if ($my_status !== null) : ?>
                <span class="opp-mine">Your application: <?php echo opp_status_badge($my_status); ?></span>
<?php endif; ?>
            </div>
        </div>
    </article>
    <?php
}
