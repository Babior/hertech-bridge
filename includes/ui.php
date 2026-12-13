<?php
// includes/ui.php
// The shared pieces of the look: icons, drawings, avatars, stat tiles and empty states.
// Shapes are fixed in this file. Any text passed in is escaped before it is printed.

// The inside of each 24 x 24 line icon
function icon_path(string $name): string
{
    static $paths = [
        'home'       => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9.5h13V10"/><path d="M10 19.5v-5h4v5"/>',
        'compass'    => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        'users'      => '<circle cx="9" cy="8.5" r="3.2"/><path d="M3.5 19c.6-3 2.8-4.6 5.5-4.6s4.9 1.6 5.5 4.6"/><path d="M15.5 5.8a3 3 0 0 1 0 5.4M17.5 14.8c1.8.7 2.8 2 3.1 4.2"/>',
        'user'       => '<circle cx="12" cy="8" r="3.8"/><path d="M4.5 20c.8-3.8 3.8-6 7.5-6s6.7 2.2 7.5 6"/>',
        'calendar'   => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'chart'      => '<path d="M4 4v16h16"/><path d="M8 16v-4M12.5 16V8M17 16v-6"/>',
        'search'     => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'sliders'    => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2.2"/><circle cx="10" cy="17" r="2.2"/>',
        'logout'     => '<path d="M9 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H9"/><path d="m15 8 4 4-4 4M19 12H9"/>',
        'pin'        => '<path d="M12 21s-6.5-5.7-6.5-11a6.5 6.5 0 0 1 13 0c0 5.3-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
        'clock'      => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'check'      => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'verified'   => '<path d="M12 3l2.2 1.8 2.9-.1.8 2.8 2.4 1.6-1 2.9 1 2.9-2.4 1.6-.8 2.8-2.9-.1L12 21l-2.2-1.8-2.9.1-.8-2.8-2.4-1.6 1-2.9-1-2.9 2.4-1.6.8-2.8 2.9.1z"/><path d="m8.8 12 2.2 2.2 4.2-4.2"/>',
        'building'   => '<path d="M4 20.5h16M6 20.5V5.5A1.5 1.5 0 0 1 7.5 4h9A1.5 1.5 0 0 1 18 5.5v15"/><path d="M9.5 8h1.4M13.1 8h1.4M9.5 11.5h1.4M13.1 11.5h1.4M10.5 20.5v-4h3v4"/>',
        'heart'      => '<path d="M12 20s-7.5-4.4-7.5-10.2A4.1 4.1 0 0 1 12 7.4a4.1 4.1 0 0 1 7.5 2.4C19.5 15.6 12 20 12 20z"/>',
        'message'    => '<path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v7a2.5 2.5 0 0 1-2.5 2.5H11l-5 4v-4a2 2 0 0 1-2-2z"/>',
        'flag'       => '<path d="M5.5 21V4.5M5.5 5h11l-2 3.5 2 3.5h-11"/>',
        'plus'       => '<path d="M12 5v14M5 12h14"/>',
        'download'   => '<path d="M12 4v11M7.5 11l4.5 4.5 4.5-4.5M5 20h14"/>',
        'printer'    => '<path d="M7 9V4h10v5M7 17H5a1.5 1.5 0 0 1-1.5-1.5v-5A1.5 1.5 0 0 1 5 9h14a1.5 1.5 0 0 1 1.5 1.5v5A1.5 1.5 0 0 1 19 17h-2"/><path d="M7 14h10v6H7z"/>',
        'shield'     => '<path d="M12 3.5 19 6v5.5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'lock'       => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5M12 14.5v2"/>',
        'globe'      => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.3 2.4 3.4 5.3 3.4 8.5s-1.1 6.1-3.4 8.5c-2.3-2.4-3.4-5.3-3.4-8.5s1.1-6.1 3.4-8.5z"/>',
        'code'       => '<path d="m8.5 7-5 5 5 5M15.5 7l5 5-5 5M13.5 5l-3 14"/>',
        'book'       => '<path d="M12 6.5C10 5 7 4.5 4 5v13.5c3-.5 6 0 8 1.5 2-1.5 5-2 8-1.5V5c-3-.5-6 0-8 1.5zM12 6.5V20"/>',
        'bulb'       => '<path d="M9.5 17.5h5M10.5 20.5h3M12 3.5a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3.5z"/>',
        'handshake'  => '<path d="M3 8.5 7 6l4 1.5-3 3c-.7.8 0 2 1.2 1.8l3.3-1.3 6 5.5-2 2-2-1.5-1.5 1.5-2-1.2-1 .7-6-4.5H3"/><path d="m11 7.500 3.5-1.5L21 8.500v7.5h-2.500"/>',
        'sparkles'   => '<path d="m11 4 1.7 4.6L17.5 10.5l-4.8 1.9L11 17l-1.7-4.6L4.5 10.5l4.8-1.9z"/><path d="m18 15 .8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/>',
        'arrow'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back'       => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'edit'       => '<path d="M4 20h4L19 9a2.1 2.1 0 0 0-3-3L5 17zM14 8l3 3"/>',
        'file'       => '<path d="M7 3.5h7l4 4v13H7zM14 3.5v4h4M9.5 12h6M9.5 15.5h6"/>',
        'image'      => '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><circle cx="9" cy="10" r="1.7"/><path d="m4.5 17.5 5-5 4 4 2.5-2.5 4 4"/>',
        'clipboard'  => '<rect x="5.5" y="5" width="13" height="16" rx="2"/><path d="M9 5V3.5h6V5M9 11h6M9 15h4"/>',
        'award'      => '<circle cx="12" cy="9" r="5.5"/><path d="m8.5 13.5-1.5 7 5-2.5 5 2.5-1.5-7"/>',
        'cap'        => '<path d="M3 9.5 12 5l9 4.5-9 4.5zM7 12v4.5c1.5 1.3 3.200 2 5 2s3.500-.7 5-2V12M21 9.500V15"/>',
        'x'          => '<path d="M6 6l12 12M18 6 6 18"/>',
        'chevron'    => '<path d="m7 10 5 5 5-5"/>',
    ];
    return $paths[$name] ?? $paths['sparkles'];
}

function icon(string $name, string $class = 'icon'): string
{
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . icon_path($name) . '</svg>';
}

// The logo: an H whose crossbar is a bridge. The arch passes in front of one post and
// behind the other, the way threads cross in woven cloth.
function brand_mark(): string
{
    return '<svg class="brand-mark" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
        . '<path class="mark-bg" d="M0 0h48v48H0z"/>'
        . '<path class="mark-post-a" d="M10 6h8v36h-8z"/>'
        . '<path class="mark-arch" d="M4 42.8V29.6A30 30 0 0 1 44 29.6V42.8A22 22 0 0 0 4 42.8Z"/>'
        . '<path class="mark-post-b" d="M30 6h8v36h-8z"/>'
        . '</svg>';
}

// Initials in a circle. The colour depends on the name, so each person keeps the same one.
function avatar(string $name, string $extra = ''): string
{
    $tone = abs(crc32($name)) % 6;
    return '<span class="avatar tone-' . $tone . ($extra !== '' ? ' ' . e($extra) : '') . '" aria-hidden="true">'
        . e(user_initials($name)) . '</span>';
}

// A small tick shown beside verified organisations
function verified_mark(): string
{
    return '<span class="verified-mark" title="Verified organisation">' . icon('verified', 'icon icon-sm')
        . '<span class="visually-hidden">Verified</span></span>';
}

function empty_state(string $icon, string $title, string $text = '', string $href = '', string $label = ''): string
{
    $html = '<div class="empty-state"><p class="empty-title">' . e($title) . '</p>';
    if ($text !== '') {
        $html .= '<p>' . e($text) . '</p>';
    }
    if ($href !== '') {
        $html .= '<p><a class="btn btn-secondary btn-sm" href="' . e(url($href)) . '">' . e($label) . '</a></p>';
    }
    return $html . '</div>';
}

// A large number with its label. $icon is accepted so older calls keep working.
function stat_tile(string $icon, string $number, string $label): string
{
    return '<div class="card stat-card"><div class="stat-number">' . e($number) . '</div>'
        . '<div class="stat-label">' . e($label) . '</div></div>';
}

// "3 hours ago" for recent times, a date for older ones. The database stores UTC.
function time_ago(string $utc): string
{
    $then = strtotime($utc . ' UTC');
    if ($then === false) {
        return '';
    }
    $seconds = max(0, time() - $then);
    if ($seconds < 60) {
        return 'just now';
    }
    if ($seconds < 3600) {
        return intdiv($seconds, 60) . ' min ago';
    }
    if ($seconds < 86400) {
        $hours = intdiv($seconds, 3600);
        return $hours . ($hours === 1 ? ' hour ago' : ' hours ago');
    }
    if ($seconds < 172800) {
        return 'yesterday';
    }
    if ($seconds < 604800) {
        return intdiv($seconds, 86400) . ' days ago';
    }
    return date('j M Y', $then);
}

// The next hour goal for a volunteer: [goal in hours, percent of the way there]
function hours_milestone(int $minutes): array
{
    $hours = $minutes / 60;
    foreach ([5, 10, 25, 50, 100, 250, 500, 1000] as $goal) {
        if ($hours < $goal) {
            return [$goal, (int) floor($hours * 100 / $goal)];
        }
    }
    return [(int) (ceil(($hours + 1) / 500) * 500), 99];
}

// ---------- Woven patterns ----------
// Strip-woven cloth alternates squares of upright threads with squares of level patterns.
// The same number always gives the same cloth, so every activity keeps its own.

function weave_picker(int $seed): Closure
{
    $state = crc32('weave-' . $seed);
    return function (int $count) use (&$state): int {
        $state = ($state * 1103515245 + 12345) % 2147483648;
        return intdiv($state, 65536) % $count;
    };
}

// One square of cloth. Kinds: 0 upright threads, 1 level bars, 2 checks, 3 steps, 4 diamond.
// The colours are the class names used in app.css (cat, gold, green, red, indigo, ink, paper).
function weave_cell(int $x, int $y, int $size, int $kind, string $base, string $second, string $third): string
{
    $box = function (float $left, float $top, float $wide, float $high, string $colour) use ($x, $y, $size): string {
        $width = round($wide * $size, 1);
        return '<path class="w-' . $colour . '" d="M' . ($x + round($left * $size, 1)) . ' ' . ($y + round($top * $size, 1))
            . 'h' . $width . 'v' . round($high * $size, 1) . 'h-' . $width . 'z"/>';
    };
    $svg = $box(0, 0, 1, 1, $base);
    if ($kind === 0) {
        foreach ([0.1, 0.28, 0.64, 0.82] as $left) {
            $svg .= $box($left, 0, 0.08, 1, $second);
        }
        $svg .= $box(0.46, 0, 0.08, 1, $third);
    } elseif ($kind === 1) {
        $svg .= $box(0, 0.12, 1, 0.14, $second) . $box(0, 0.43, 1, 0.14, $third) . $box(0, 0.74, 1, 0.14, $second);
    } elseif ($kind === 2) {
        for ($row = 0; $row < 4; $row++) {
            for ($col = $row % 2; $col < 4; $col += 2) {
                $svg .= $box($col / 4, $row / 4, 0.25, 0.25, $second);
            }
        }
    } elseif ($kind === 3) {
        foreach ([0.25, 0.5, 0.75, 1.0] as $row => $wide) {
            $svg .= $box((1 - $wide) / 2, $row * 0.25, $wide, 0.25, $second);
        }
    } else {
        $svg .= $box(0.375, 0.08, 0.25, 0.21, $second) . $box(0.125, 0.29, 0.75, 0.42, $second)
            . $box(0.375, 0.71, 0.25, 0.21, $second) . $box(0.375, 0.375, 0.25, 0.25, $third);
    }
    return $svg;
}

function weave_key(string $category): string
{
    return in_array($category, ['stem', 'education', 'mentorship', 'community', 'other'], true) ? $category : 'other';
}

// The narrow strip down the side of one activity
function weave_strip(string $category, int $seed): string
{
    $pick = weave_picker($seed);
    $accent = ['gold', 'paper', 'gold', 'ink'][$pick(4)];
    $other = $accent === 'gold' ? 'ink' : 'gold';
    $kinds = [1 + $pick(4), 1 + $pick(4)];
    $svg = '<svg class="weave art-' . weave_key($category) . '" viewBox="0 0 24 240" preserveAspectRatio="xMinYMin slice" aria-hidden="true" focusable="false">';
    for ($row = 0; $row < 10; $row++) {
        $svg .= $row % 2 === 0
            ? weave_cell(0, $row * 24, 24, 0, 'cat', $accent, $other)
            : weave_cell(0, $row * 24, 24, $kinds[intdiv($row, 2) % 2], $accent, 'cat', $other);
    }
    return $svg . '</svg>';
}

// A wide band of cloth for one kind of activity
function category_art(string $category, int $seed = 0): string
{
    $pick = weave_picker($seed + crc32($category));
    $svg = '<svg class="art art-' . weave_key($category) . '" viewBox="0 0 960 120" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">';
    for ($col = 0; $col < 16; $col++) {
        $kind = 1 + $pick(4);
        for ($row = 0; $row < 2; $row++) {
            $svg .= ($row + $col) % 2 === 0
                ? weave_cell($col * 60, $row * 60, 60, 0, 'cat', 'gold', 'ink')
                : weave_cell($col * 60, $row * 60, 60, $kind, $col % 4 < 2 ? 'gold' : 'paper', 'cat', 'ink');
        }
    }
    return $svg . '</svg>';
}

// The banner behind an organisation or a profile
function cover_art(int $seed): string
{
    $pick = weave_picker($seed);
    $strips = [['green', 'gold', 'ink'], ['gold', 'red', 'ink'], ['red', 'gold', 'ink'], ['indigo', 'gold', 'paper'], ['ink', 'gold', 'green']];
    $shift = $pick(count($strips));
    $svg = '<svg class="cover-art" viewBox="0 0 960 96" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">';
    for ($col = 0; $col < 20; $col++) {
        [$main, $second, $third] = $strips[($col + $shift) % count($strips)];
        $kind = 1 + $pick(4);
        for ($row = 0; $row < 2; $row++) {
            $svg .= ($row + $col) % 2 === 0
                ? weave_cell($col * 48, $row * 48, 48, 0, $main, $second, $third)
                : weave_cell($col * 48, $row * 48, 48, $kind, $second, $main, $third);
        }
    }
    return $svg . '</svg>';
}

// The large cloth on the home and sign in pages, with a bridge woven across its strips
function bridge_art(): string
{
    $strips = [['green', 'gold', 'ink'], ['gold', 'red', 'ink'], ['ink', 'gold', 'paper'], ['red', 'gold', 'ink'], ['gold', 'green', 'ink'], ['indigo', 'gold', 'paper']];
    $svg = '<svg class="cloth" viewBox="0 0 480 480" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Strips of woven cloth with a bridge woven across them">';
    foreach ($strips as $col => [$main, $second, $third]) {
        $svg .= '<g class="strip">';
        for ($row = 0; $row < 6; $row++) {
            $svg .= ($row + $col) % 2 === 0
                ? weave_cell($col * 80, $row * 80, 80, 0, $main, $second, $third)
                : weave_cell($col * 80, $row * 80, 80, 1 + ($row * 3 + $col) % 4, $second, $main, $third);
        }
        $svg .= '<path class="seam" d="M' . ($col * 80) . ' 0v480"/></g>';
    }
    // Five hangers, a stepped arch and the deck
    return $svg . '<g class="span">'
        . '<path class="bridge" d="M134 264h8v80h-8zM202 200h8v144h-8zM236 200h8v144h-8zM270 200h8v144h-8zM338 264h8v80h-8z"/>'
        . '<path class="bridge" d="M-6 312H80V232H160V168H320V232H400V312H486V344H368V264H288V200H192V264H112V344H-6z"/>'
        . '<path class="bridge" d="M-6 344H486V372H-6z"/>'
        . '</g></svg>';
}
