<?php
// calendar.php?id=...: one activity as a calendar file (.ics) for phones and calendar apps.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$opportunity_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$opportunity = $opportunity_id ? get_opportunity($opportunity_id) : null;

// The same rule as the activity page, so this file never shows more than the page would
if ($opportunity === null || !can_view_opportunity($viewer, $opportunity) || $opportunity['status'] === 'cancelled') {
    show_error_page(404, 'This activity is not available.');
}

// Text inside a calendar file has its own escaping rules (RFC 5545)
$escape = fn(string $text): string => str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ["\\\\", '\;', '\,', '\n', '\n', ''], $text);
$stamp = fn(string $utc): string => gmdate('Ymd\THis\Z', strtotime($utc . ' UTC'));

// Lines longer than 75 bytes are folded, without cutting a letter in half
$fold = function (string $line): string {
    $out = '';
    while (strlen($line) > 73) {
        $piece = mb_strcut($line, 0, 73, 'UTF-8');
        $out .= $piece . "\r\n ";
        $line = substr($line, strlen($piece));
    }
    return $out . $line;
};

$lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//HerTech Bridge//Volunteering//EN',
    'BEGIN:VEVENT',
    'UID:opportunity-' . $opportunity_id . '@hertech-bridge',
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . $stamp($opportunity['starts_at']),
    'DTEND:' . $stamp($opportunity['ends_at']),
    'SUMMARY:' . $escape($opportunity['title']),
    'LOCATION:' . $escape(opp_place($opportunity)),
    'DESCRIPTION:' . $escape('With ' . $opportunity['organization_name'] . '. ' . $opportunity['description']),
    'END:VEVENT',
    'END:VCALENDAR',
];

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="hertech-activity-' . $opportunity_id . '.ics"');
echo implode("\r\n", array_map($fold, $lines)) . "\r\n";
