<?php $title='Sessions'; require 'includes/header.php'; need_login(); $id=me(); $ms=match_list($id);
if($_SERVER['REQUEST_METHOD']=='POST'){
  if(isset($_POST['create'])){ block_if('sessions','sessions.php'); $m=find_match($id,(int)$_POST['match_id']); $d=str_replace('T',' ',$_POST['session_date']); $dur=(int)$_POST['duration_min'];
    if(!$m||$m['status']!='Active'||!strtotime($d)||$dur<15||$dur>480) flash('Choose an active partner, a date and a length of 15–480 minutes.');
    else { q("INSERT INTO learning_sessions(match_id,session_date,duration_min,format) VALUES(?,?,?,?)",[$m['match_id'],date('Y-m-d H:i:s',strtotime($d)),$dur,$_POST['format']=='In-person'?'In-person':'Online']); flash('Session scheduled.'); } }
  if(isset($_POST['set']) && in_array($_POST['set'],['Completed','Cancelled'])){ $s=q("SELECT match_id FROM learning_sessions WHERE session_id=?",[(int)$_POST['sid']])->fetch();
    if($s && find_match($id,$s['match_id'])){ q("UPDATE learning_sessions SET status=? WHERE session_id=? AND status='Scheduled'",[$_POST['set'],(int)$_POST['sid']]); flash('Session marked '.strtolower($_POST['set']).'.'); } }
  header('Location: sessions.php'); exit; }
$ids=array_column($ms,'match_id'); $rows=[];
if($ids){ $in=implode(',',array_map('intval',$ids)); $rows=q("SELECT ls.*,(SELECT COUNT(*) FROM reviews r WHERE r.session_id=ls.session_id AND r.reviewer_id=?) reviewed FROM learning_sessions ls WHERE match_id IN ($in) ORDER BY session_date DESC",[$id])->fetchAll(); }
$name=[]; foreach($ms as $m) $name[$m['match_id']]=$m; ?>
<h1>Learning sessions</h1>
<?php if($ms): ?><form class="card inline" method="post"><?= csrf() ?><h2>Schedule a session</h2><select name="match_id"><?php foreach($ms as $m): if($m['status']=='Active'): ?><option value="<?= $m['match_id'] ?>">With <?= h($m['partner']) ?> (<?= h($m['offered'].' ⇄ '.$m['wanted']) ?>)</option><?php endif; endforeach; ?></select>
<input type="datetime-local" name="session_date" min="<?= date('Y-m-d\TH:i') ?>" required><input type="number" name="duration_min" value="60" min="15" max="480" title="Minutes"><select name="format"><option>Online</option><option>In-person</option></select><button name="create" class="btn">Schedule session</button></form>
<?php else: ?><p class="empty">You need a learning partner first. Accept or send a request to unlock sessions.</p><?php endif; ?>
<?php foreach($rows as $s): $m=$name[$s['match_id']]; ?><div class="card row2"><div><h3><?= h($s['session_date']) ?> <em class="tag <?= strtolower($s['status']) ?>"><?= h($s['status']) ?></em></h3>
<p>With <b><?= h($m['partner']) ?></b> · <?= (int)$s['duration_min'] ?> min · <?= h($s['format']) ?></p></div>
<div><?php if($s['status']=='Scheduled'): ?><form method="post" class="inline"><?= csrf() ?><input type="hidden" name="sid" value="<?= $s['session_id'] ?>"><button name="set" value="Completed" class="btn small">Mark completed</button><button name="set" value="Cancelled" class="btn small ghost">Cancel</button></form>
<?php elseif($s['status']=='Completed' && !$s['reviewed']): ?><a class="btn small" href="review.php?session=<?= $s['session_id'] ?>">Leave a review</a><?php elseif($s['status']=='Completed'): ?><span class="hint">Review sent</span><?php endif; ?></div></div><?php endforeach; ?>
<?php if($ms && !$rows): ?><p class="empty">No sessions yet. Schedule your first one above.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
