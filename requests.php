<?php $title='Requests'; require_once 'config.php'; need_login(); $id=me(); seen($id,['request_received','request_declined']); require 'includes/header.php';
if($_SERVER['REQUEST_METHOD']=='POST'){ $rid=(int)$_POST['rid'];
  try{
    if($_POST['do']=='accept'){ block_if('requests','requests.php'); q("CALL sp_accept_request(?,?)",[$rid,$id]); flash('Request accepted. You are now learning partners.'); }
    elseif($_POST['do']=='decline'){ q("CALL sp_decline_request(?,?)",[$rid,$id]); flash('Request declined.'); }
    elseif($_POST['do']=='cancel'){ q("DELETE FROM skill_requests WHERE request_id=? AND sender_id=? AND status='Pending'",[$rid,$id]); flash('Request cancelled.'); }
  }catch(PDOException $e){ flash('This request was already answered.'); }
  header('Location: requests.php'); exit; }
$base_sql="SELECT r.*,a.full_name sender,b.full_name receiver,o.skill_name offered,w.skill_name wanted FROM skill_requests r JOIN users a ON a.user_id=r.sender_id JOIN users b ON b.user_id=r.receiver_id JOIN skills o ON o.skill_id=r.offered_skill_id JOIN skills w ON w.skill_id=r.wanted_skill_id";
$in=q("$base_sql WHERE r.receiver_id=? ORDER BY r.request_date DESC",[$id])->fetchAll(); $out=q("$base_sql WHERE r.sender_id=? ORDER BY r.request_date DESC",[$id])->fetchAll(); ?>
<h1>Exchange requests</h1><div class="cols"><section class="card"><h2>Received</h2><?php if(!$in): ?><p class="empty">No requests yet. Add skills so others can find you.</p><?php endif; foreach($in as $r): ?>
<div class="req"><p><b><?= h($r['sender']) ?></b> offers <b><?= h($r['offered']) ?></b> for <b><?= h($r['wanted']) ?></b> <em class="tag <?= strtolower($r['status']) ?>"><?= $r['status'] ?></em></p><p class="hint"><?= h($r['message']) ?></p>
<?php if($r['status']=='Pending'): ?><form method="post" class="inline"><?= csrf() ?><input type="hidden" name="rid" value="<?= $r['request_id'] ?>"><button name="do" value="accept" class="btn small">Accept</button><button name="do" value="decline" class="btn small ghost">Decline</button></form><?php endif; ?></div><?php endforeach; ?></section>
<section class="card"><h2>Sent</h2><?php if(!$out): ?><p class="empty">You haven't sent a request. Find a teacher to start.</p><?php endif; foreach($out as $r): ?>
<div class="req"><p>To <b><?= h($r['receiver']) ?></b>: your <b><?= h($r['offered']) ?></b> for their <b><?= h($r['wanted']) ?></b> <em class="tag <?= strtolower($r['status']) ?>"><?= $r['status'] ?></em></p>
<?php if($r['status']=='Pending'): ?><form method="post"><?= csrf() ?><input type="hidden" name="rid" value="<?= $r['request_id'] ?>"><button name="do" value="cancel" class="link" onclick="return confirm('Cancel this request?')">Cancel request</button></form><?php endif; ?></div><?php endforeach; ?></section></div>
<?php require 'includes/footer.php'; ?>
