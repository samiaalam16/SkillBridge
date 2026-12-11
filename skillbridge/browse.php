<?php $title='Find teachers'; require 'includes/header.php'; need_login(); $id=me();
if($_SERVER['REQUEST_METHOD']=='POST'){ block_if('requests','browse.php');
  $ok=q("SELECT 1 FROM user_skills WHERE user_id=? AND skill_id=? AND skill_role='Teach'",[$id,(int)($_POST['offered'] ?? 0)])->fetch();
  $rc=(int)$_POST['receiver']; $wk=(int)$_POST['wanted'];
  if(!$ok) flash('Add the skill you offer to "My skills" first.');
  elseif($rc==$id||!q("SELECT 1 FROM user_skills us JOIN users u ON u.user_id=us.user_id WHERE us.user_id=? AND us.skill_id=? AND us.skill_role='Teach' AND u.status='Active'",[$rc,$wk])->fetch()) flash('That member does not teach this skill or is not available.');
  elseif(q("SELECT 1 FROM skill_requests WHERE sender_id=? AND receiver_id=? AND wanted_skill_id=? AND status='Pending'",[$id,$rc,$wk])->fetch()) flash('You already have a pending request for this skill.');
  else { q("INSERT INTO skill_requests(sender_id,receiver_id,offered_skill_id,wanted_skill_id,message) VALUES(?,?,?,?,?)",[$id,$rc,(int)$_POST['offered'],$wk,trim($_POST['message'])]); flash('Request sent.'); }
  header('Location: browse.php'); exit; }
$k=trim($_GET['k']??''); $cat=(int)($_GET['cat']??0); $lv=$_GET['lv']??''; $fm=$_GET['fm']??'';
$sql="SELECT u.user_id,u.full_name,u.preferred_format,s.skill_id,s.skill_name,c.category_name,us.proficiency_level,r.avg_rating FROM user_skills us JOIN users u USING(user_id) JOIN skills s USING(skill_id) JOIN skill_categories c USING(category_id) LEFT JOIN v_user_rating r ON r.user_id=u.user_id WHERE us.skill_role='Teach' AND u.status='Active' AND u.user_id<>? AND ".visible_sql('u.user_id');
$p=[$id]; if($k){ $sql.=" AND (s.skill_name LIKE ? OR u.full_name LIKE ? OR c.category_name LIKE ?)"; $p[]="%$k%"; $p[]="%$k%"; $p[]="%$k%"; }
if($cat){ $sql.=" AND c.category_id=?"; $p[]=$cat; } if($lv){ $sql.=" AND us.proficiency_level=?"; $p[]=$lv; } if($fm){ $sql.=" AND u.preferred_format IN (?, 'Either')"; $p[]=$fm; }
$total=(int)q("SELECT COUNT(*) FROM ($sql) t",$p)->fetchColumn(); [$pg,$pages,$off]=paginate($total,9);
$rows=q($sql." ORDER BY s.skill_name LIMIT $off,9",$p)->fetchAll();
$cats=q("SELECT * FROM skill_categories ORDER BY category_name")->fetchAll();
$my=q("SELECT s.skill_id,s.skill_name FROM user_skills us JOIN skills s USING(skill_id) WHERE us.user_id=? AND us.skill_role='Teach'",[$id])->fetchAll(); ?>
<h1>Find someone to learn from</h1>
<form class="filters" method="get"><input name="k" placeholder="Search a skill, category or name" value="<?= h($k) ?>">
<select name="cat"><option value="0">All categories</option><?php foreach($cats as $c): ?><option value="<?= $c['category_id'] ?>" <?= $cat==$c['category_id']?'selected':'' ?>><?= h($c['category_name']) ?></option><?php endforeach; ?></select>
<select name="lv"><option value="">Any level</option><?php foreach(['Beginner','Intermediate','Advanced'] as $l): ?><option <?= $lv==$l?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select>
<select name="fm"><option value="">Any format</option><option <?= $fm=='Online'?'selected':'' ?>>Online</option><option <?= $fm=='In-person'?'selected':'' ?>>In-person</option></select><button class="btn small">Search</button></form>
<?php if(!$rows): ?><p class="empty">No teachers match yet. Try a broader search.</p><?php endif; ?>
<div class="grid"><?php foreach($rows as $r): ?><article class="card"><h3><?= h($r['skill_name']) ?> <em class="tag"><?= h($r['proficiency_level']) ?></em></h3>
<p><?= h($r['full_name']) ?> · <?= h($r['preferred_format']) ?> · <?= $r['avg_rating'] ? '★ '.h($r['avg_rating']) : 'New' ?></p><p class="hint"><?= h($r['category_name']) ?></p>
<details><summary class="btn small">Request exchange</summary><form method="post"><?= csrf() ?><input type="hidden" name="receiver" value="<?= $r['user_id'] ?>"><input type="hidden" name="wanted" value="<?= $r['skill_id'] ?>">
<label>I will teach<select name="offered"><?php foreach($my as $m): ?><option value="<?= $m['skill_id'] ?>"><?= h($m['skill_name']) ?></option><?php endforeach; ?></select></label>
<label>Message<textarea name="message" rows="2" maxlength="500"></textarea></label><button class="btn small">Send request</button></form></details></article><?php endforeach; ?></div>
<?= pager($pg,$pages) ?>
<?php require 'includes/footer.php'; ?>
