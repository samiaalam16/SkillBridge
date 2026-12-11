<?php $title='Dashboard'; require 'includes/header.php'; need_login(); $id=me();
$a=q("SELECT * FROM v_user_activity WHERE user_id=?",[$id])->fetch();                       // view v_user_activity
$pend=q("SELECT COUNT(*) FROM skill_requests WHERE receiver_id=? AND status='Pending'",[$id])->fetchColumn();
$part=count(match_list($id));
$next=q("SELECT session_date FROM learning_sessions WHERE status='Scheduled' AND session_date>=NOW() AND match_id IN (SELECT match_id FROM v_match_details WHERE sender_id=? OR receiver_id=?) ORDER BY session_date LIMIT 1",[$id,$id])->fetchColumn();
$notes=q("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC,notification_id DESC LIMIT 3",[$id])->fetchAll();
// COMPLEX QUERY: ranks other members by how well their skills fit yours (joins + subqueries + GROUP BY + HAVING)
$top=q("SELECT u.user_id,u.full_name,u.preferred_format,
   COUNT(DISTINCT th.skill_id) AS can_teach_you, COUNT(DISTINCT lr.skill_id) AS wants_from_you,
   COUNT(DISTINCT th.skill_id)+COUNT(DISTINCT lr.skill_id) AS score, IFNULL(rt.avg_rating,0) AS rating
 FROM users u
 LEFT JOIN user_skills th ON th.user_id=u.user_id AND th.skill_role='Teach' AND th.skill_id IN (SELECT skill_id FROM user_skills WHERE user_id=? AND skill_role='Learn')
 LEFT JOIN user_skills lr ON lr.user_id=u.user_id AND lr.skill_role='Learn' AND lr.skill_id IN (SELECT skill_id FROM user_skills WHERE user_id=? AND skill_role='Teach')
 LEFT JOIN v_user_rating rt ON rt.user_id=u.user_id
 WHERE u.user_id<>? AND u.status='Active' AND ".visible_sql('u.user_id')."
 GROUP BY u.user_id,u.full_name,u.preferred_format,rt.avg_rating HAVING score>0 ORDER BY score DESC,rating DESC LIMIT 5",[$id,$id,$id])->fetchAll();
$demand=q("SELECT skill_name,category_name,teachers,learners,pending_requests,(learners-teachers) AS gap FROM v_skill_popularity WHERE learners>0 ORDER BY gap DESC,learners DESC LIMIT 5")->fetchAll(); // view v_skill_popularity ?>
<span class="eyebrow">Your learning space</span><h1>Welcome, <?= h(explode(' ',$a['full_name'])[0]) ?> 👋</h1><p class="muted">What will you learn or share today?</p>
<div class="grid"><div class="card"><h2><?= (int)$a['skills_taught']+(int)$a['skills_learning'] ?></h2><p>Skills listed (<?= (int)$a['skills_taught'] ?> teach · <?= (int)$a['skills_learning'] ?> learn)</p></div><div class="card"><h2><?= (int)$pend ?></h2><p>Pending requests</p></div><div class="card"><h2><?= (int)$part ?></h2><p>Learning partners</p></div></div>
<p class="muted"><?= $next ? 'Next session: '.h($next) : 'No sessions scheduled yet.' ?> · <?= $a['avg_rating']>0 ? 'Your rating: ★ '.h($a['avg_rating']) : 'No reviews yet' ?> · Goals completed: <?= (int)$a['goals_completed'] ?></p>
<?php if($notes): ?><section class="card"><div class="row2"><h2>Latest notifications</h2><a href="notifications.php">See all →</a></div><?php foreach($notes as $n): ?><p><?= $n['is_read']?'':'<span class="pill orange">NEW</span> ' ?><a href="<?= h($n['link']) ?>"><?= h($n['message']) ?></a></p><?php endforeach; ?></section><?php endif; ?>
<div class="cols"><section class="card"><h2>Best swap partners for you</h2><p class="muted">Ranked by how many of your wanted skills they teach and how many of your skills they want.</p>
<?php if(!$top): ?><p class="empty">Add skills you teach and want to learn to see suggestions.</p><?php endif; foreach($top as $t): ?><div class="row"><span><b><?= h($t['full_name']) ?></b> <em class="tag"><?= (int)$t['can_teach_you'] ?> teach what you want · <?= (int)$t['wants_from_you'] ?> want what you teach</em></span><a class="btn small" href="browse.php?k=<?= urlencode($t['full_name']) ?>">View</a></div><?php endforeach; ?></section>
<section class="card"><h2>Skills in demand</h2><p class="muted">Most learners compared with teachers. Teaching one of these gets you matched fast.</p>
<?php foreach($demand as $d): ?><div class="row"><span><b><?= h($d['skill_name']) ?></b> <small class="muted"><?= h($d['category_name']) ?></small></span><span class="tag"><?= (int)$d['learners'] ?> learners · <?= (int)$d['teachers'] ?> teachers</span></div><?php endforeach; ?></section></div>
<div class="grid"><?php foreach(['skills.php'=>['Explore skills','Browse every skill on SkillBridge.'],'browse.php'=>['Find teachers','Search people by skill, level and format.'],'my-skills.php'=>['My skills','Skills you teach and want to learn.'],'requests.php'=>['Requests','Send, accept or decline exchanges.'],'matches.php'=>['Matches','Your partners and suggested swaps.'],'sessions.php'=>['Sessions','Schedule and review your lessons.'],'messages.php'=>['Messages','Chat with your learning partners.'],'goals.php'=>['Learning goals','Set targets and track progress.']] as $u2=>$c): ?>
<a class="card link-card" href="<?= $u2 ?>"><h3><?= $c[0] ?> →</h3><p><?= $c[1] ?></p></a><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
