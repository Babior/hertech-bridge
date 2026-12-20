<?php
// includes/identity.php
// Helpers for Ronald's module: registration, login, profiles, search, follow and block.
// bootstrap.php loads this file once, after functions.php.

// ---------------------------------------------------------------
// Text checks
// ---------------------------------------------------------------

// Trimmed text from a form field, or an empty string if it was missing or an array
function clean_text($value): string
{
    return is_string($value) ? trim($value) : '';
}

// True if the text has hidden control characters (new lines are allowed only if you say so)
function has_control_characters(string $text, bool $allow_new_lines = false): bool
{
    $pattern = $allow_new_lines ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    return preg_match($pattern, $text) === 1;
}

// Runs a query with the right type for every value, and returns the statement.
// Integers are bound as integers, so they also work inside LIMIT.
function identity_query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $position = 1;
    foreach ($params as $value) {
        $statement->bindValue($position, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $position++;
    }
    $statement->execute();
    return $statement;
}

// ---------------------------------------------------------------
// Keeping what the visitor typed after a validation error
// ---------------------------------------------------------------

// Sets an error flash and also remembers the typed (non-secret) values.
// They live inside the flash, so they disappear after one page view.
function flash_error_with_input(string $message, array $old_values): void
{
    flash('error', $message);
    $_SESSION['flash']['old'] = $old_values;
}

// Reads the remembered values. Call this BEFORE including header.php,
// because the header shows and clears the flash.
function old_input_values(): array
{
    $old = $_SESSION['flash']['old'] ?? [];
    return is_array($old) ? $old : [];
}

// ---------------------------------------------------------------
// Registration rules (master guide, section 14)
// ---------------------------------------------------------------

// True if the text is a real calendar date written as YYYY-MM-DD
function parse_birth_date(string $text): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $text);
    if ($date === false || $date->format('Y-m-d') !== $text) {
        return null;
    }
    return $date;
}

// Checks the registration form. Returns [clean values, list of error messages].
// It never reads a role or account type from the form, the server decides those.
function validate_registration(array $post): array
{
    $errors = [];

    $full_name = clean_text($post['full_name'] ?? '');
    $email = strtolower(clean_text($post['email'] ?? ''));
    $password = is_string($post['password'] ?? null) ? $post['password'] : '';
    $password_confirm = is_string($post['password_confirm'] ?? null) ? $post['password_confirm'] : '';
    $birth_date = clean_text($post['birth_date'] ?? '');
    $accept_terms = $post['accept_terms'] ?? '';

    // Name: 1 to 100 characters
    if ($full_name === '' || mb_strlen($full_name) > 100 || has_control_characters($full_name)) {
        $errors[] = 'Enter your full name (1 to 100 characters).';
    }

    // Email: valid, 254 characters at most
    if ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Enter a valid email address.';
    }

    // Password: 8 to 72 bytes, and the confirmation must match
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Your password must be 8 to 72 characters long.';
    } elseif ($password !== $password_confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    // Birth date: a real date, not in the future, at least 18 years ago
    $birth = parse_birth_date($birth_date);
    $today = new DateTimeImmutable('today');
    if ($birth === null || $birth < new DateTimeImmutable('1900-01-01')) {
        $errors[] = 'Enter your birth date as a real date.';
    } elseif ($birth > $today) {
        $errors[] = 'Your birth date cannot be in the future.';
    } elseif ($birth > $today->modify('-18 years')) {
        $errors[] = 'HerTech Bridge is for adults. You must be at least 18 years old to register.';
    }

    // Terms: the box must be ticked (value exactly 1)
    if ($accept_terms !== '1') {
        $errors[] = 'Please accept the terms to create an account.';
    }

    $clean = [
        'full_name'  => $full_name,
        'email'      => $email,
        'password'   => $password,
        'birth_date' => $birth_date,
    ];
    return [$clean, $errors];
}

// Checks the profile edit form. Returns [clean values, list of error messages].
function validate_profile(array $post): array
{
    $errors = [];

    $clean = [
        'full_name'   => clean_text($post['full_name'] ?? ''),
        'headline'    => clean_text($post['headline'] ?? ''),
        'bio'         => str_replace("\r\n", "\n", clean_text($post['bio'] ?? '')),
        'skills'      => clean_text($post['skills'] ?? ''),
        'affiliation' => clean_text($post['affiliation'] ?? ''),
        'location'    => clean_text($post['location'] ?? ''),
    ];

    if ($clean['full_name'] === '' || mb_strlen($clean['full_name']) > 100) {
        $errors[] = 'Your name must be 1 to 100 characters.';
    }
    if (mb_strlen($clean['headline']) > 120) {
        $errors[] = 'The headline can be at most 120 characters.';
    }
    if (mb_strlen($clean['bio']) > 1000) {
        $errors[] = 'The bio can be at most 1000 characters.';
    }
    if (mb_strlen($clean['skills']) > 255) {
        $errors[] = 'Skills can be at most 255 characters.';
    }
    if (mb_strlen($clean['affiliation']) > 120) {
        $errors[] = 'The affiliation can be at most 120 characters.';
    }
    if (mb_strlen($clean['location']) > 100) {
        $errors[] = 'The location can be at most 100 characters (city or region only).';
    }

    // No hidden control characters (the bio may have new lines)
    foreach ($clean as $field => $text) {
        if (has_control_characters($text, $field === 'bio')) {
            $errors[] = 'Please remove special control characters from your text.';
            break;
        }
    }

    return [$clean, $errors];
}

// ---------------------------------------------------------------
// Finding users
// ---------------------------------------------------------------

// Used by login only: the one place that needs password_hash
function find_user_for_login(string $email): ?array
{
    $row = identity_query('SELECT id, password_hash, status FROM users WHERE email = ? LIMIT 1', [$email])->fetch();
    return $row ?: null;
}

// Everything the profile page may show (never the email, birth date or password hash)
function get_profile_user(int $user_id): ?array
{
    $row = identity_query(
        'SELECT id, full_name, headline, bio, skills, affiliation, location, account_type, role, status, created_at
         FROM users WHERE id = ? LIMIT 1',
        [$user_id]
    )->fetch();
    return $row ?: null;
}

// Splits "php, teaching ,  mentoring" into a clean list
function split_skills(?string $skills): array
{
    $list = [];
    foreach (explode(',', (string) $skills) as $skill) {
        $skill = trim($skill);
        if ($skill !== '') {
            $list[] = $skill;
        }
    }
    return $list;
}

// Verified hours and completed activities from Jamal's helper.
// Returns null while his module is not merged yet, so the page can say so honestly.
function get_profile_impact(int $user_id): ?array
{
    if (!function_exists('get_user_impact')) {
        return null;
    }
    try {
        return get_user_impact($user_id);
    } catch (Throwable $error) {
        error_log('get_user_impact failed: ' . $error->getMessage());
        return null;
    }
}

// ---------------------------------------------------------------
// Search, follow lists and block list
// ---------------------------------------------------------------

// Prepares the text for a LIKE search. The % signs are added by us, not the visitor.
function search_pattern(string $query): string
{
    $query = mb_substr($query, 0, 100);
    $query = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query);
    return '%' . $query . '%';
}

// Active adults, never the viewer, never anyone in a block pair with the viewer
function search_people(int $viewer_id, string $query, int $limit = 50): array
{
    $sql = "SELECT u.id, u.full_name, u.headline, u.affiliation, u.location, u.skills,
                   EXISTS (SELECT 1 FROM follows f WHERE f.follower_id = ? AND f.followed_id = u.id) AS is_following
            FROM users u
            WHERE u.status = 'active' AND u.account_type = 'adult' AND u.id <> ?
              AND NOT EXISTS (SELECT 1 FROM blocks b
                              WHERE (b.blocker_id = ? AND b.blocked_id = u.id)
                                 OR (b.blocker_id = u.id AND b.blocked_id = ?))";
    $params = [$viewer_id, $viewer_id, $viewer_id, $viewer_id];

    if ($query !== '') {
        $sql .= " AND (u.full_name LIKE ? ESCAPE '!' OR u.headline LIKE ? ESCAPE '!'
                       OR u.skills LIKE ? ESCAPE '!' OR u.affiliation LIKE ? ESCAPE '!'
                       OR u.location LIKE ? ESCAPE '!')";
        $pattern = search_pattern($query);
        array_push($params, $pattern, $pattern, $pattern, $pattern, $pattern);
    }

    $sql .= ' ORDER BY u.created_at DESC, u.id DESC LIMIT ?';
    $params[] = $limit;
    return identity_query($sql, $params)->fetchAll();
}

// Verified organizations whose owner is an active adult and not in a block pair with the viewer
function search_organizations(int $viewer_id, string $query, int $limit = 50): array
{
    $sql = "SELECT o.id, o.name, o.type, o.description, o.location,
                   EXISTS (SELECT 1 FROM organization_follows x WHERE x.user_id = ? AND x.organization_id = o.id) AS is_following
            FROM organizations o
            JOIN users owner ON owner.id = o.owner_user_id
            WHERE o.status = 'verified' AND owner.status = 'active' AND owner.account_type = 'adult'
              AND NOT EXISTS (SELECT 1 FROM blocks b
                              WHERE (b.blocker_id = ? AND b.blocked_id = owner.id)
                                 OR (b.blocker_id = owner.id AND b.blocked_id = ?))";
    $params = [$viewer_id, $viewer_id, $viewer_id];

    if ($query !== '') {
        $sql .= " AND (o.name LIKE ? ESCAPE '!' OR o.description LIKE ? ESCAPE '!' OR o.location LIKE ? ESCAPE '!')";
        $pattern = search_pattern($query);
        array_push($params, $pattern, $pattern, $pattern);
    }

    $sql .= ' ORDER BY o.created_at DESC, o.id DESC LIMIT ?';
    $params[] = $limit;
    return identity_query($sql, $params)->fetchAll();
}

// People the viewer follows (only those still visible to the viewer)
function get_followed_people(int $viewer_id, int $limit = 50): array
{
    return identity_query(
        "SELECT u.id, u.full_name, u.headline
         FROM follows f
         JOIN users u ON u.id = f.followed_id
         WHERE f.follower_id = ? AND u.status = 'active' AND u.account_type = 'adult'
           AND NOT EXISTS (SELECT 1 FROM blocks b
                           WHERE (b.blocker_id = ? AND b.blocked_id = u.id)
                              OR (b.blocker_id = u.id AND b.blocked_id = ?))
         ORDER BY f.created_at DESC, u.id DESC
         LIMIT ?",
        [$viewer_id, $viewer_id, $viewer_id, $limit]
    )->fetchAll();
}

// Organizations the viewer follows (verified, active owner, no block with the owner)
function get_followed_organizations(int $viewer_id, int $limit = 50): array
{
    return identity_query(
        "SELECT o.id, o.name, o.type
         FROM organization_follows x
         JOIN organizations o ON o.id = x.organization_id
         JOIN users owner ON owner.id = o.owner_user_id
         WHERE x.user_id = ? AND o.status = 'verified' AND owner.status = 'active'
           AND NOT EXISTS (SELECT 1 FROM blocks b
                           WHERE (b.blocker_id = ? AND b.blocked_id = owner.id)
                              OR (b.blocker_id = owner.id AND b.blocked_id = ?))
         ORDER BY x.created_at DESC, o.id DESC
         LIMIT ?",
        [$viewer_id, $viewer_id, $viewer_id, $limit]
    )->fetchAll();
}

// People the viewer has blocked, so they can be unblocked later
function get_blocked_people(int $viewer_id, int $limit = 50): array
{
    return identity_query(
        'SELECT u.id, u.full_name
         FROM blocks b
         JOIN users u ON u.id = b.blocked_id
         WHERE b.blocker_id = ?
         ORDER BY b.created_at DESC, u.id DESC
         LIMIT ?',
        [$viewer_id, $limit]
    )->fetchAll();
}

// ---------------------------------------------------------------
// Small HTML helpers for the follow and block buttons (used on profile and network pages)
// ---------------------------------------------------------------

// Prints a Follow or Unfollow button. $target_type is 'user' or 'organization'.
function print_follow_button(string $target_type, int $target_id, bool $is_following, string $name): void
{
    $intent = $is_following ? 'unfollow' : 'follow';
    $label = $is_following ? 'Unfollow' : 'Follow';
    $class = $is_following ? 'btn btn-secondary' : 'btn btn-primary';
    ?>
    <form method="post" action="<?php echo e(url('actions/identity/follow.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="target_type" value="<?php echo e($target_type); ?>">
        <input type="hidden" name="target_id" value="<?php echo e((string) $target_id); ?>">
        <input type="hidden" name="intent" value="<?php echo e($intent); ?>">
        <button type="submit" class="<?php echo e($class); ?>"><?php echo e($label); ?><span class="visually-hidden"> <?php echo e($name); ?></span></button>
    </form>
    <?php
}

// Prints a Block or Unblock button for another adult
function print_block_button(int $target_user_id, bool $is_blocked_by_me, string $name): void
{
    $intent = $is_blocked_by_me ? 'unblock' : 'block';
    $label = $is_blocked_by_me ? 'Unblock' : 'Block';
    $class = $is_blocked_by_me ? 'btn btn-secondary' : 'btn btn-danger';
    $confirm = 'Block ' . $name . '? You will not see each other, and any follows between you will be removed.';
    ?>
    <form method="post" action="<?php echo e(url('actions/identity/block.php')); ?>"<?php echo $is_blocked_by_me ? '' : ' data-confirm="' . e($confirm) . '"'; ?>>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="target_user_id" value="<?php echo e((string) $target_user_id); ?>">
        <input type="hidden" name="intent" value="<?php echo e($intent); ?>">
        <button type="submit" class="<?php echo e($class); ?>"><?php echo e($label); ?><span class="visually-hidden"> <?php echo e($name); ?></span></button>
    </form>
    <?php
}

// Does the viewer follow this person?
function is_following_user(int $follower_id, int $followed_id): bool
{
    return (bool) identity_query(
        'SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ? LIMIT 1',
        [$follower_id, $followed_id]
    )->fetchColumn();
}
