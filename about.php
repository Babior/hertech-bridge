<?php
// about.php: public page about the purpose, how it works, safety and the team.
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'About';
$active_nav = 'about';

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>A bridge between people with skills and the places that need them</h1>
    </div>
</div>

<div class="split">
    <div>
        <section class="card" aria-labelledby="purpose-heading">
            <h2 id="purpose-heading">Why it exists</h2>
            <p>Many people with useful skills would like to help but do not know where to start. Many schools and community groups would welcome help but cannot easily find people they can trust.</p>
            <p>HerTech Bridge brings the two together, and keeps an honest record of what happened: who came, how long they stayed and, through anonymous surveys, what pupils thought before and after.</p>
        </section>

        <section class="card" aria-labelledby="journey-heading">
            <h2 id="journey-heading">From first visit to checked hours</h2>
            <ol class="steps">
                <li><strong>A volunteer joins</strong><span>Adults make a profile with their skills, school or workplace and city.</span></li>
                <li><strong>An organisation is checked</strong><span>A school or group asks for a page. An admin verifies it.</span></li>
                <li><strong>An activity is published</strong><span>The organiser sets the date, place and number of volunteer places.</span></li>
                <li><strong>People apply</strong><span>The organiser accepts or declines. A full activity can never take one more.</span></li>
                <li><strong>The day happens</strong><span>The organiser marks attendance and records how many pupils took part.</span></li>
                <li><strong>Hours are confirmed</strong><span>Volunteers claim their time and the organiser checks it.</span></li>
            </ol>
        </section>

        <section class="card faq" aria-labelledby="faq-heading">
            <h2 id="faq-heading">Questions people ask</h2>
            <details><summary>Who can join?</summary><p>Adults aged 18 or older. Protected youth accounts are only made by the team, for showing the safe version of the site.</p></details>
            <details><summary>Is there anything to pay?</summary><p>No. There are no payments anywhere on HerTech Bridge.</p></details>
            <details><summary>Who can see my profile?</summary><p>Only signed in adult members, and never anyone you have blocked. Your email address and birth date are never shown.</p></details>
            <details><summary>How do my hours get confirmed?</summary><p>After an activity is completed you claim the minutes you gave. The organiser of that activity confirms or rejects them.</p></details>
            <details><summary>Do surveys collect names?</summary><p>No. A survey saves five answers and the time, and nothing that says who answered.</p></details>
            <details><summary>Is this a live service?</summary><p>It is a university project. The people, organisations and figures shown are sample data.</p></details>
        </section>
    </div>

    <aside aria-label="Goals and team">
        <section class="card" aria-labelledby="colour-heading">
            <h2 id="colour-heading">Our mark and colours</h2>
            <div class="about-mark"><?php echo brand_mark(); ?></div>
            <p class="small-text">The mark is an arch woven through two posts. It reads as an H and as a bridge.</p>
            <p class="small-text">Gold, green and red, and the woven deck of the bridge in our drawing, nod to Ghana's strip-woven cloth, where many narrow strips are sewn into one piece.</p>
        </section>

        <section class="card" aria-labelledby="goals-heading">
            <h2 id="goals-heading">The goals we support</h2>
            <p class="small-text">HerTech Bridge supports two of the United Nations Sustainable Development Goals, with one target under each.</p>
            <ul class="goal-list">
                <li>
                    <span class="badge badge-accent">Goal 5</span>
                    <strong>Gender equality, target 5.5</strong>
                    <span class="muted small-text">Women take a full part, with equal chances to lead, in political, economic and public life. Our volunteers show girls where technology can take them.</span>
                </li>
                <li>
                    <span class="badge">Goal 17</span>
                    <strong>Partnerships for the goals, target 17.17</strong>
                    <span class="muted small-text">Effective partnerships between public bodies, businesses and civil society groups. We connect volunteers with schools and community groups.</span>
                </li>
            </ul>
            <p class="small-text"><strong>Who it serves:</strong> girls in school STEM clubs, the volunteers who mentor them, and the schools and groups that run the activities.</p>
        </section>

        <section class="card" aria-labelledby="team-heading">
            <h2 id="team-heading">The team</h2>
            <p class="muted small-text">Team Umodzi (Team 03), Ashesi University, Web Technologies 2026</p>
            <ul class="person-list">
<?php foreach ([
    'Francis Commey'   => 'Organisations and volunteering',
    'Jamal Gbana'      => 'Impact, administration and database',
    'Precious Nyirenda' => 'Community feed and moderation',
    'Ronald Ocloo'     => 'Accounts, network and design',
] as $name => $area) : ?>
                <li class="person-row">
                    <?php echo avatar($name, 'avatar-sm'); ?>
                    <div class="person-info"><strong><?php echo e($name); ?></strong><div class="muted small-text"><?php echo e($area); ?></div></div>
                </li>
<?php endforeach; ?>
            </ul>
        </section>

        <section class="card">
            <h2>Rules and safety</h2>
            <p class="small-text">Read how we handle privacy, conduct, safeguarding and reports.</p>
            <a class="btn btn-secondary btn-block" href="<?php echo e(url('policies.php')); ?>"><?php echo icon('shield'); ?>Read our policies</a>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
