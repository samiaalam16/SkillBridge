<?php $title='Matches'; require_once 'config.php'; need_login(); $id=me(); seen($id,['request_accepted']); require 'includes/header.php'; $ms=match_list($id);
$rec=q("SELECT DISTINCT u.user_id,u.full_name,u.preferred_format,t.skill_name they_teach,l.skill_name they_want
 FROM user_skills mt JOIN user_skills ml ON ml.user_id=mt.user_id AND ml.skill_role='Learn'
 JOIN user_skills tt ON tt.skill_id=ml.skill_id AND tt.skill_role='Teach'
 JOIN user_skills tl ON tl.user_id=tt.user_id AND tl.skill_id=mt.skill_id AND tl.skill_role='Learn'
 JOIN users u ON u.user_id=tt.user_id AND u.status='Active' JOIN skills t ON t.skill_id=tt.skill_id JOIN skills l ON l.skill_id=mt.skill_id
 WHERE mt.user_id=? AND mt.skill_role='Teach' AND u.user_id<>?",[$id,$id])->fetchAll(); ?>
<h1>Your matches</h1>
<h2>Your learning partners</h2><?php if(!$ms): ?><p class="empty">No partners yet. Send a request from Explore skills, or accept one in Requests.</p><?php endif; ?>
<div class="grid"><?php foreach($ms as $m): ?><article class="card"><h3><?= h($m['partner']) ?> <em class="tag"><?= h($m['status']) ?></em></h3>
<p>Exchange: <b><?= h($m['offered']) ?></b> ⇄ <b><?= h($m['wanted']) ?></b></p>
<a class="btn small" href="messages.php?match=<?= $m['match_id'] ?>">Message</a> <a class="btn small ghost" href="sessions.php">Sessions</a></article><?php endforeach; ?></div>
<h2>Suggested swaps</h2><p class="hint">Members who want what you teach and teach what you want.</p>
<?php if(!$rec): ?><p class="empty">No two-way matches yet. Add skills you teach and want to learn in My skills.</p><?php endif; ?>
<div class="grid"><?php foreach($rec as $r): ?><article class="card"><h3><?= h($r['full_name']) ?></h3><p class="hint"><?= h($r['preferred_format']) ?></p>
<p>You teach <b><?= h($r['they_want']) ?></b> · They teach <b><?= h($r['they_teach']) ?></b></p><a class="btn small" href="browse.php?k=<?= urlencode($r['they_teach']) ?>">Request this swap</a></article><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
