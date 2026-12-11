<?php $title='Goals'; require 'includes/header.php'; need_login(); $id=me();
if($_SERVER['REQUEST_METHOD']=='POST'){
  if(isset($_POST['add'])) q("INSERT INTO learning_goals(user_id,skill_id,description,target_date) VALUES(?,?,?,?)",[$id,$_POST['skill_id'],trim($_POST['description']),$_POST['target_date']?:null]);
  if(isset($_POST['upd'])) q("CALL sp_update_goal_progress(?,?,?)",[(int)$_POST['gid'],$id,(int)$_POST['progress']]);   // trigger sets the status
  if(isset($_POST['edit'])) q("UPDATE learning_goals SET description=?,target_date=? WHERE goal_id=? AND user_id=?",[trim($_POST['description']),$_POST['target_date']?:null,(int)$_POST['gid'],$id]);
  if(isset($_POST['del'])) q("DELETE FROM learning_goals WHERE goal_id=? AND user_id=?",[(int)$_POST['gid'],$id]);
  flash('Goals updated.'); header('Location: goals.php'); exit; }
$g=q("SELECT g.*,s.skill_name FROM learning_goals g JOIN skills s ON s.skill_id=g.skill_id WHERE g.user_id=? ORDER BY target_date",[$id])->fetchAll();
$skills=q("SELECT skill_id,skill_name FROM skills ORDER BY skill_name")->fetchAll(); ?>
<h1>Learning goals</h1><?php if(!$g): ?><p class="empty">No goals yet. Set one below to track your progress.</p><?php endif; ?>
<div class="grid"><?php foreach($g as $x): ?><article class="card"><h3><?= h($x['skill_name']) ?></h3><p><?= h($x['description']) ?></p><p class="hint"><?= h($x['status']) ?><?= $x['target_date']?' · due '.h($x['target_date']):'' ?></p>
<div class="bar"><i style="width:<?= (int)$x['progress_percent'] ?>%"></i></div><form method="post" class="inline"><?= csrf() ?><input type="hidden" name="gid" value="<?= $x['goal_id'] ?>"><input type="number" name="progress" min="0" max="100" value="<?= (int)$x['progress_percent'] ?>"><button name="upd" class="btn small">Save progress</button><button name="del" class="link" onclick="return confirm('Delete this goal?')">Delete</button></form>
<details><summary class="hint">Edit goal</summary><form method="post"><?= csrf() ?><input type="hidden" name="gid" value="<?= $x['goal_id'] ?>"><label>Goal<input name="description" value="<?= h($x['description']) ?>" required maxlength="255"></label><label>Target date<input type="date" name="target_date" value="<?= h($x['target_date']) ?>"></label><button name="edit" class="btn small ghost">Save changes</button></form></details></article><?php endforeach; ?></div>
<form class="card inline" method="post"><?= csrf() ?><h2>New goal</h2><select name="skill_id"><?php foreach($skills as $s): ?><option value="<?= $s['skill_id'] ?>"><?= h($s['skill_name']) ?></option><?php endforeach; ?></select>
<input name="description" placeholder="What do you want to achieve?" required><input type="date" name="target_date"><button name="add" class="btn">Add goal</button></form><?php require 'includes/footer.php'; ?>
