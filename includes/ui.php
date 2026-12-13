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
        'moon'       => '<path d="M20 14.2A8.3 8.3 0 0 1 9.8 4a8.3 8.3 0 1 0 10.2 10.2z"/>',
        'sun'        => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.5 1.5M17.2 17.2l1.5 1.5M5.3 18.7l1.5-1.5M17.2 6.8l1.5-1.5"/>',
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

// ---------- Small colour marks and the bridge drawing ----------

// The class that carries the colour for one kind of activity
function category_key(string $category): string
{
    return in_array($category, ['stem', 'education', 'mentorship', 'community', 'other'], true) ? $category : 'other';
}

// The thin bar beside one activity, so its kind can be spotted at a glance
function category_bar(string $category): string
{
    return '<span class="cat-bar art-' . category_key($category) . '" aria-hidden="true"></span>';
}

// The same colour as a short line above a heading
function category_rule(string $category): string
{
    return '<span class="cat-rule art-' . category_key($category) . '" aria-hidden="true"></span>';
}

// The drawing on the home and sign-in pages: an arched bridge with a woven deck
function bridge_art(): string
{
    $svg = '<svg class="cloth" viewBox="0 0 480 360" role="img" aria-label="A drawing of an arched bridge with a woven deck">'
        . '<rect class="art-ground" width="480" height="360" rx="16"/>'
        . '<g transform="translate(0 -46)">'
        . '<path class="art-water" d="M40 300h96M184 300h112M344 300h96M96 320h120M264 320h120"/>'
        . '<path class="art-hanger" d="M120 188V224M168 154V224M216 138V224M264 138V224M312 154V224M360 188V224"/>'
        . '<path class="art-arch" d="M64 282C130 88 350 88 416 282"/>';
    // The deck is one woven strip: short threads of gold, green and red
    $threads = ['gold', 'green', 'gold', 'red'];
    for ($i = 0; $i < 16; $i++) {
        $svg .= '<rect class="art-' . $threads[$i % 4] . '" x="' . (40 + $i * 25) . '" y="224" width="22" height="14" rx="2"/>';
    }
    return $svg . '</g></svg>';
}
