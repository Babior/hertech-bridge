<?php
// policies.php: public policy text. The team should read and approve this wording.
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Policies';
$active_nav = '';

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Our policies</h1>
        <p class="muted">HerTech Bridge is a university project. All people, organisations and activities shown are sample data. This text is a draft for the team to review.</p>
    </div>
</div>

<div class="split">
    <div>
<section class="card" id="privacy" aria-labelledby="privacy-heading">
    <h2 id="privacy-heading">Privacy</h2>
    <ul>
        <li>We store your name, email address, birth date, password and the profile details you choose to add.</li>
        <li>Your birth date is used only to check that you are 18 or older. It is never shown on any page.</li>
        <li>Your email address is never shown to other members. Your password is stored only as a one-way hash.</li>
        <li>Only logged-in adult members can see member profiles. There is no public member directory.</li>
        <li>Please do not share a precise home address. Use a city or region for your location.</li>
        <li>We do not send email in this demo, so there is no email verification or password recovery yet.</li>
        <li>Surveys are anonymous. We save the five answers and the time, never a name, email or device with them.</li>
        <li>Your volunteer record is shown only to you. You choose whether to print or share it.</li>
    </ul>
</section>

<section class="card" id="conduct" aria-labelledby="conduct-heading">
    <h2 id="conduct-heading">Community conduct</h2>
    <ul>
        <li>Be respectful. Harassment, hate and spam are not allowed.</li>
        <li>Post only about volunteering and professional topics, in plain text.</li>
        <li>You can block any adult member. Blocked people cannot see your profile or follow you, and you cannot see theirs.</li>
        <li>Moderators and administrators may remove content or suspend accounts that break these rules.</li>
    </ul>
</section>

<section class="card" id="safeguarding" aria-labelledby="safeguarding-heading">
    <h2 id="safeguarding-heading">Safeguarding</h2>
    <ul>
        <li>Only adults can register. Nobody under 18 can create an account.</li>
        <li>Protected youth demo accounts are created by the team with fictional data. They can only read a curated feed and report posts. They cannot be searched, followed or contacted.</li>
        <li>This demo does not use real children's names, photos or data.</li>
        <li>A real launch would need partner and guardian approval, age checks and trained safeguarding staff first.</li>
    </ul>
</section>

<section class="card" id="reporting" aria-labelledby="reporting-heading">
    <h2 id="reporting-heading">Reporting a problem</h2>
    <ul>
        <li>Use the report button on a post or comment that worries you. Reports are private to moderators.</li>
        <li>Blocking someone is not the same as reporting them. If someone is unsafe, please report as well.</li>
        <li>Moderators review reports and may escalate account problems to an administrator.</li>
    </ul>
</section>
    </div>
    <aside class="sticky-side" aria-label="On this page">
        <div class="card">
            <h2>On this page</h2>
            <ul class="contents-list">
                <li><a href="#privacy">Privacy</a></li>
                <li><a href="#conduct">Community conduct</a></li>
                <li><a href="#safeguarding">Safeguarding</a></li>
                <li><a href="#reporting">Reporting a problem</a></li>
            </ul>
        </div>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
