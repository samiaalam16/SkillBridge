<?php $title='My skills'; require 'includes/header.php'; need_login(); $id=me();
if($_SERVER['REQUEST_METHOD']=='POST'){
  if(isset($_POST['add'])){ q("INSERT IGNORE INTO user_skills(user_id,skill_id,skill_role,proficiency_level) VALUES(?,?,?,?)",[$id,$_POST['skill_id'],$_POST['skill_role'],$_POST['level']]); flash('Skill added.'); }
  if(isset($_POST['upd'])){ q("UPDATE user_skills SET proficiency_level=? WHERE user_id=? AND skill_id=? AND skill_role=?",[$_POST['level'],$id,$_POST['skill_id'],$_POST['skill_role']]); flash('Level updated.'); }
  if(isset($_POST['del'])){ q("DELETE FROM user_skills WHERE user_id=? AND skill_id=? AND skill_role=?",[$id,$_POST['skill_id'],$_POST['skill_role']]); flash('Skill removed.'); }
  header('Location: my-skills.php'); exit; }
$u=q("SELECT u.*,r.avg_rating,r.review_count FROM users u LEFT JOIN v_user_rating r ON r.user_id=u.user_id WHERE u.user_id=?",[$id])->fetch();
$mine=q("SELECT us.*,s.skill_name,c.category_name FROM user_skills us JOIN skills s USING(skill_id) JOIN skill_categories c USING(category_id) WHERE us.user_id=? ORDER BY skill_role,skill_name",[$id])->fetchAll();
$skills=q("SELECT s.skill_id,s.skill_name,c.category_name FROM skills s JOIN skill_categories c USING(category_id) ORDER BY c.category_name,s.skill_name")->fetchAll(); ?>
<div class="head"><h1><?= h($u['full_name']) ?></h1><p><?= h($u['bio']) ?> · Prefers <b><?= h($u['preferred_format']) ?></b> · <?= $u['avg_rating'] ? '★ '.h($u['avg_rating']).' ('.$u['review_count'].' reviews)' : 'No reviews yet' ?></p></div>
<div class="cols"><?php foreach(['Teach'=>'I can teach','Learn'=>'I want to learn'] as $r=>$label): ?><section class="card"><h2><?= $label ?></h2>
<?php $any=false; foreach($mine as $m) if($m['skill_role']==$r){ $any=true; ?><div class="row"><span><b><?= h($m['skill_name']) ?></b> <em class="tag"><?= h($m['proficiency_level']) ?></em></span>
<form method="post"><?= csrf() ?><input type="hidden" name="skill_id" value="<?= $m['skill_id'] ?>"><input type="hidden" name="skill_role" value="<?= $r ?>"><select name="level" aria-label="Level"><?php foreach(['Beginner','Intermediate','Advanced'] as $lv): ?><option <?= $m['proficiency_level']==$lv?'selected':'' ?>><?= $lv ?></option><?php endforeach; ?></select> <button name="upd" class="btn small ghost">Save</button> <button name="del" class="link">Remove</button></form></div><?php } if(!$any): ?><p class="empty">Nothing here yet. Add a skill below.</p><?php endif; ?></section><?php endforeach; ?></div>
<form class="card inline" method="post"><?= csrf() ?><h2>Add a skill</h2><select name="skill_id"><?php foreach($skills as $s): ?><option value="<?= $s['skill_id'] ?>"><?= h($s['category_name'].' – '.$s['skill_name']) ?></option><?php endforeach; ?></select>
<select name="skill_role"><option value="Teach">I can teach it</option><option value="Learn">I want to learn it</option></select>
<select name="level"><option>Beginner</option><option>Intermediate</option><option>Advanced</option></select><button name="add" class="btn">Add skill</button></form>
<?php require 'includes/footer.php'; ?>
