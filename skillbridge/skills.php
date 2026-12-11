<?php $title='Explore skills'; require 'includes/header.php';
$k=trim($_GET['k'] ?? ''); $w=''; $p=[]; if($k!==''){ $w="WHERE (v.skill_name LIKE ? OR v.category_name LIKE ? OR s.description LIKE ?)"; $p=["%$k%","%$k%","%$k%"]; }
$from="FROM v_skill_popularity v JOIN skills s ON s.skill_id=v.skill_id $w";
$total=(int)q("SELECT COUNT(*) $from",$p)->fetchColumn(); [$pg,$pages,$off]=paginate($total,9);
$rows=q("SELECT v.*,s.description $from ORDER BY v.category_name,v.skill_name LIMIT $off,9",$p)->fetchAll(); ?>
<span class="eyebrow">The catalog</span><h1>Explore skills</h1><p class="muted">Find something you want to learn from the community.</p>
<form class="filters" method="get"><input name="k" placeholder="Search skills, categories or descriptions…" value="<?= h($k) ?>" aria-label="Search skills"><button class="btn small">Search</button></form>
<?php if(!$rows): ?><p class="empty">No skills match "<?= h($k) ?>". Try a shorter word.</p><?php endif; ?>
<div class="grid"><?php foreach($rows as $s): ?><div class="card"><span class="pill"><?= h($s['category_name']) ?></span><h3><?= h($s['skill_name']) ?></h3><p class="muted"><?= h($s['description']) ?></p>
<p class="muted"><?= (int)$s['teachers'] ?> teach · <?= (int)$s['learners'] ?> want to learn</p><a class="btn small" href="<?= me()?'browse.php?k='.urlencode($s['skill_name']):'register.php' ?>"><?= me()?'View people':'Join to connect' ?></a></div><?php endforeach; ?></div>
<?= pager($pg,$pages) ?><?php require 'includes/footer.php'; ?>
