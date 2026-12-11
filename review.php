<?php $title='Review'; require 'includes/header.php'; need_login(); $id=me(); $sid=(int)($_GET['session'] ?? $_POST['session'] ?? 0);
block_if('reviews','sessions.php');
$s=q("SELECT * FROM learning_sessions WHERE session_id=? AND status='Completed'",[$sid])->fetch(); $m=$s ? find_match($id,$s['match_id']) : null;
if(!$m){ flash('You can only review completed sessions you took part in.'); header('Location: sessions.php'); exit; }
if($_SERVER['REQUEST_METHOD']=='POST'){ $r=(int)$_POST['rating'];
  if($r<1||$r>5) flash('Choose a rating from 1 to 5.');
  elseif(q("SELECT 1 FROM reviews WHERE session_id=? AND reviewer_id=?",[$sid,$id])->fetch()) flash('You already reviewed this session.');
  else { q("INSERT INTO reviews(session_id,reviewer_id,reviewee_id,rating,comment) VALUES(?,?,?,?,?)",[$sid,$id,$m['partner_id'],$r,trim($_POST['comment'])]); flash('Thanks for your feedback.'); }
  header('Location: sessions.php'); exit; } ?>
<form class="card narrow" method="post"><?= csrf() ?><input type="hidden" name="session" value="<?= $sid ?>"><h2>Review your session with <?= h($m['partner']) ?></h2>
<label>Rating<select name="rating" required><option value="">Choose a rating</option><?php for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>"><?= $i ?> out of 5</option><?php endfor; ?></select></label>
<label>What went well?<textarea name="comment" rows="3" maxlength="500"></textarea></label><button class="btn">Submit review</button></form>
<?php require 'includes/footer.php'; ?>
