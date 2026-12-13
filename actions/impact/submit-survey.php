<?php
// POST: code, q1, q2, q3, q4, q5. No login. Nothing that identifies a person is stored.
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
if (impact_survey_rate_limited()) {
    flash('error', 'Too many tries. Please wait a few minutes.');
    redirect('survey.php');
}
$round = impact_find_open_round(strtolower(clean_text($_POST['code'] ?? '')));
if ($round === null) {
    impact_survey_note_failure();
    flash('error', 'That code is not open any more.');
    redirect('survey.php');
}
$answers = [];
foreach (array_keys(IMPACT_QUESTIONS) as $name) {
    $value = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    if ($value === false) {
        flash('error', 'Please answer every question.');
        redirect('survey.php');
    }
    $answers[] = $value;
}
$round_id = (int) $round['id'];
if (!empty($_SESSION['survey_done'][$round_id])) {
    flash('error', 'This browser has already sent an answer. Ask for "Next person" if someone else is using it.');
    redirect('survey.php');
}
identity_query(
    'INSERT INTO survey_responses (survey_round_id, q1, q2, q3, q4, q5) VALUES (?, ?, ?, ?, ?, ?)',
    array_merge([$round_id], $answers)
);
$_SESSION['survey_done'][$round_id] = true;
flash('success', 'Thank you. Your answers were saved without your name.');
redirect('survey.php');
