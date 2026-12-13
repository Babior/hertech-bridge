<?php
// survey.php: public and anonymous. Step 1 enter a code, step 2 answer five questions.
// The lookup only reads. Answers are saved by actions/impact/submit-survey.php.
require_once __DIR__ . '/includes/bootstrap.php';

$round = null;
$code = '';
$already = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $intent = clean_text($_POST['intent'] ?? '');
    $code = strtolower(clean_text($_POST['code'] ?? ''));
    if (impact_survey_rate_limited()) {
        flash('error', 'Too many tries. Please wait a few minutes.');
        redirect('survey.php');
    }
    $round = impact_find_open_round($code);
    if ($round === null) {
        impact_survey_note_failure();
        flash('error', 'That code is not open. Check it with your teacher.');
        redirect('survey.php');
    }
    if ($intent === 'next_participant') {
        unset($_SESSION['survey_done'][(int) $round['id']]);
    }
    $already = !empty($_SESSION['survey_done'][(int) $round['id']]);
}

$page_title = 'Anonymous survey';
$active_nav = '';
require __DIR__ . '/includes/header.php';
?>
<section class="card impact-survey">
    <h1>Anonymous survey</h1>
<?php if ($round === null) : ?>
    <p>Type the code your teacher gave you. You do not need an account, and we do not ask for your name.</p>
    <form method="post" action="<?php echo e(url('survey.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="intent" value="lookup">
        <div class="form-group">
            <label for="code">Survey code</label>
            <input type="text" id="code" name="code" maxlength="32" required autocomplete="off" spellcheck="false">
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">Start</button>
    </form>
<?php elseif ($already) : ?>
    <p>This browser has already sent an answer for this survey.</p>
    <form method="post" action="<?php echo e(url('survey.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="intent" value="next_participant">
        <input type="hidden" name="code" value="<?php echo e($code); ?>">
        <button type="submit" class="btn btn-secondary">Next person</button>
    </form>
<?php else : ?>
    <p class="muted"><?php echo e($round['title']); ?> &middot; <?php echo e($round['organization_name']); ?></p>
    <form method="post" action="<?php echo e(url('actions/impact/submit-survey.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="code" value="<?php echo e($code); ?>">
<?php $number = 0; ?>
<?php foreach (IMPACT_QUESTIONS as $name => $question) : ?>
        <fieldset class="impact-question">
            <legend><span class="eyebrow">Question <?php echo ++$number; ?> of <?php echo count(IMPACT_QUESTIONS); ?></span><br><?php echo e($question); ?></legend>
<?php foreach (IMPACT_SCALE as $value => $label) : ?>
            <label><input type="radio" name="<?php echo e($name); ?>" value="<?php echo e((string) $value); ?>" required> <span><?php echo e($label); ?></span></label>
<?php endforeach; ?>
        </fieldset>
<?php endforeach; ?>
        <button type="submit" class="btn btn-accent btn-lg btn-block">Send my answers</button>
    </form>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
