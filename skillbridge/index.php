<?php $title='Trade skills, build possibilities'; require 'includes/header.php';
$n=q("SELECT (SELECT COUNT(*) FROM users) u,(SELECT COUNT(*) FROM skills) s,(SELECT COUNT(*) FROM skill_matches) m")->fetch(); ?>
<section class="hero"><div><span class="eyebrow">A community built on sharing</span><h1>Trade skills.<br>Build <em>possibilities.</em></h1><p class="lead">Share something you know, discover something new, and grow through meaningful skill exchanges.</p>
<div class="actions"><a class="btn" href="<?= me()?'dashboard.php':'register.php' ?>"><?= me()?'Go to dashboard →':'Get started →' ?></a><a class="outline" href="skills.php">Explore skills</a></div></div>
<div class="art"><div><span class="pill orange">SKILL EXCHANGE</span><h3>Knowledge goes both ways.</h3><p class="muted">Teach a skill you love. Learn one you've always wanted.</p>✦ Connect · Practice · Improve</div></div></section>
<section class="stats"><p><b><?= $n['u'] ?></b> members</p><p><b><?= $n['s'] ?></b> skills listed</p><p><b><?= $n['m'] ?></b> exchanges started</p></section>
<h2>Learning is better together</h2><div class="grid"><div class="card"><span class="pill">01 · SHARE</span><h3>List your skills</h3><p class="muted">Add what you can teach and what you'd like to learn.</p></div>
<div class="card"><span class="pill orange">02 · CONNECT</span><h3>Find your match</h3><p class="muted">Send an exchange request and connect with another learner.</p></div>
<div class="card"><span class="pill">03 · GROW</span><h3>Learn by doing</h3><p class="muted">Schedule sessions, exchange messages and track goals.</p></div></div>
<?php require 'includes/footer.php'; ?>
