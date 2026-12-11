<?php
require '_admin.php';
$id=(int)($_GET['id']??$_POST['uid']??0);
$self='user.php?id='.$id;
if($_SERVER['REQUEST_METHOD']==='POST' && q("SELECT 1 FROM users WHERE user_id=?",[$id])->fetch()){
  if(isset($_POST['restrict'])){
    $ok=admin_restrict($id,$_POST['type']??'',(int)($_POST['hours']??0),$_POST['reason']??'');
    admin_redirect($self.'#moderation',$ok?(($_POST['type']==='full')?'Member restricted from the entire app and signed out.':'Restriction added. The member has been notified.'):'Choose a restriction type.');
  }
  if(isset($_POST['lift'])){ admin_lift((int)$_POST['rid']); admin_redirect($self.'#moderation','Restriction lifted.'); }
  if(isset($_POST['lift_all'])){ admin_lift_all($id); admin_redirect($self.'#moderation','All restrictions lifted.'); }
  if(isset($_POST['notify'])){
    $msg=trim($_POST['message']??''); $warn=($_POST['kind']??'')==='warning';
    if($msg==='') admin_redirect($self.'#moderation','Write a message first.');
    if($warn){ q("INSERT INTO user_warnings(user_id,admin_id,message) VALUES(?,?,?)",[$id,$_SESSION['aid']??null,cut($msg,500)]); }
    admin_notify($id,($warn?'⚠ Warning from the SkillBridge team: ':'Message from the SkillBridge team: ').$msg);
    admin_log($warn?'Warned member':'Sent notice','user',$id,$msg);
    admin_redirect($self.'#moderation',$warn?'Warning sent and recorded.':'Notice sent.');
  }
  if(isset($_POST['save_details'])){
    $n=trim($_POST['full_name']??''); $e=trim($_POST['email']??''); $f=in_array($_POST['preferred_format']??'',['Online','In-person','Either'],true)?$_POST['preferred_format']:'Either';
    if($n===''||!filter_var($e,FILTER_VALIDATE_EMAIL)) admin_redirect($self,'Enter a name and a valid email.');
    if(q("SELECT 1 FROM users WHERE email=? AND user_id<>?",[$e,$id])->fetch()) admin_redirect($self,'Another account already uses that email.');
    q("UPDATE users SET full_name=?,email=?,bio=?,preferred_format=? WHERE user_id=?",[$n,$e,trim($_POST['bio']??''),$f,$id]);
    admin_log('Edited member details','user',$id,'Name/email/bio/format updated.'); admin_redirect($self,'Member details saved.');
  }
  if(isset($_POST['reset_pw'])){
    $pw=substr(str_replace(['+','/','='],'',base64_encode(random_bytes(9))),0,10);
    q("UPDATE users SET password_hash=? WHERE user_id=?",[password_hash($pw,PASSWORD_DEFAULT),$id]);
    admin_log('Reset member password','user',$id,'Temporary password issued.');
    admin_redirect($self,'Password reset. Temporary password: '.$pw.'  — share it with the member privately; they can change it under Profile.');
  }
  if(isset($_POST['del_user'])){
    $name=q("SELECT username FROM users WHERE user_id=?",[$id])->fetchColumn();
    q("DELETE FROM users WHERE user_id=?",[$id]); admin_log('Deleted member','user',$id,'Deleted account @'.$name.' and related user-owned data.'); admin_redirect('users.php','Member deleted.');
  }
}
$u=q("SELECT u.*,a.skills_taught,a.skills_learning,a.requests_sent,a.requests_received,a.goals_completed,a.avg_rating FROM users u LEFT JOIN v_user_activity a ON a.user_id=u.user_id WHERE u.user_id=?",[$id])->fetch();
if(!$u){http_response_code(404);admin_start('Member not found','users.php');admin_page_heading('COMMUNITY','Member not found','This account may have been deleted.');echo '<a class="outline" href="users.php">Back to users</a>';admin_end();exit;}
$active=restrictions_for($id);
$history=q("SELECT r.*,a.username admin_name,b.username lifted_name FROM user_restrictions r LEFT JOIN admins a ON a.admin_id=r.admin_id LEFT JOIN admins b ON b.admin_id=r.lifted_by WHERE r.user_id=? ORDER BY r.created_at DESC,r.restriction_id DESC LIMIT 15",[$id])->fetchAll();
$warnings=q("SELECT w.*,a.username admin_name FROM user_warnings w LEFT JOIN admins a ON a.admin_id=w.admin_id WHERE w.user_id=? ORDER BY w.created_at DESC",[$id])->fetchAll();
$reports=q("SELECT r.*,a.full_name reporter_name,b.full_name reported_name FROM user_reports r JOIN users a ON a.user_id=r.reporter_id JOIN users b ON b.user_id=r.reported_id WHERE r.reported_id=? OR r.reporter_id=? ORDER BY r.created_at DESC LIMIT 10",[$id,$id])->fetchAll();
$skills=q("SELECT s.skill_name,c.category_name,us.skill_role,us.proficiency_level FROM user_skills us JOIN skills s ON s.skill_id=us.skill_id JOIN skill_categories c ON c.category_id=s.category_id WHERE us.user_id=? ORDER BY us.skill_role,s.skill_name",[$id])->fetchAll();
$goals=q("SELECT g.*,s.skill_name FROM learning_goals g JOIN skills s ON s.skill_id=g.skill_id WHERE g.user_id=? ORDER BY g.target_date",[$id])->fetchAll();
$matches=match_list($id);
$requests=q("SELECT r.request_id,r.status,r.request_date,a.full_name other_name,o.skill_name offered,w.skill_name wanted,CASE WHEN r.sender_id=? THEN 'Sent' ELSE 'Received' END direction FROM skill_requests r JOIN users a ON a.user_id=IF(r.sender_id=?,r.receiver_id,r.sender_id) JOIN skills o ON o.skill_id=r.offered_skill_id JOIN skills w ON w.skill_id=r.wanted_skill_id WHERE r.sender_id=? OR r.receiver_id=? ORDER BY r.request_date DESC LIMIT 8",[$id,$id,$id,$id])->fetchAll();
$reviews=q("SELECT r.*,a.full_name reviewer_name FROM reviews r JOIN users a ON a.user_id=r.reviewer_id WHERE r.reviewee_id=? ORDER BY r.review_date DESC LIMIT 5",[$id])->fetchAll();
$hidden=fn($n)=>'<input type="hidden" name="uid" value="'.$id.'">'.csrf();
admin_start('Member profile','users.php');admin_page_heading('MEMBER PROFILE',$u['full_name'],'@'.$u['username'].' · '.$u['email'].' · joined '.date('M j, Y',strtotime($u['created_at'])),'<a class="outline" href="users.php">← All users</a>');
?>
<?php if(isset($active['full'])): ?><div class="admin-alert bad"><b>⛔ Restricted from the entire app <?= h(until_text($active['full'])) ?>.</b> <?= $active['full']['reason']?'Reason: '.h($active['full']['reason']):'' ?> They cannot log in or use any page.</div><?php endif; ?>
<div class="admin-stat-grid"><div class="admin-stat"><div class="admin-stat-top">Skills teaching</div><div class="admin-stat-value"><?= (int)$u['skills_taught'] ?></div></div><div class="admin-stat"><div class="admin-stat-top">Partners</div><div class="admin-stat-value"><?= count($matches) ?></div></div><div class="admin-stat"><div class="admin-stat-top">Warnings</div><div class="admin-stat-value"><?= count($warnings) ?></div></div><div class="admin-stat"><div class="admin-stat-top">Average rating</div><div class="admin-stat-value"><?= $u['avg_rating']>0?'★ '.h($u['avg_rating']):'—' ?></div></div></div>

<section class="admin-card" id="moderation"><div class="admin-card-head"><div><h2>Moderation</h2><p>Restrictions take effect on the member's very next click. Timed restrictions end on their own.</p></div><div><?= restriction_pills($id) ?></div></div>
<div class="admin-two-col">
 <div>
  <form method="post" class="admin-ban-box"><?= $hidden(0) ?><input type="hidden" name="type" value="full"><b>Restrict from the entire app</b><p class="admin-muted">Signs the member out and blocks every page and login.</p>
   <div class="admin-inline-form"><select name="hours"><?php foreach(RESTRICT_DURATIONS as $v=>$l): ?><option value="<?= $v ?>" <?= (string)$v==='0'?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select><input name="reason" placeholder="Reason shown to the member" maxlength="500"><button class="btn small danger" name="restrict" onclick="return confirm('Restrict this member from the entire app?')">Restrict</button></div></form>
  <form method="post" style="margin-top:14px"><?= $hidden(0) ?><b>Limit specific features</b>
   <div class="admin-form-grid"><label>Restriction<select name="type"><?php foreach(RESTRICTION_TYPES as $t=>$l): if($t==='full') continue; ?><option value="<?= $t ?>"><?= h($l) ?></option><?php endforeach; ?></select></label>
   <label>Duration<select name="hours"><?php foreach(RESTRICT_DURATIONS as $v=>$l): ?><option value="<?= $v ?>" <?= (string)$v==='168'?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></label>
   <label class="full">Reason (sent to the member)<input name="reason" maxlength="500" placeholder="e.g. Spamming other members with requests"></label>
   <div class="full"><button class="btn small" name="restrict">Add restriction</button></div></div></form>
 </div>
 <div>
  <b>Active restrictions</b>
  <?php if(!$active): ?><p class="admin-muted">None — this member has full access.</p><?php else: foreach($active as $r): ?>
   <div class="row"><span><b><?= h(RESTRICTION_TYPES[$r['type']]) ?></b><span class="admin-muted"><?= h(ucfirst(until_text($r))) ?><?= $r['reason']?' · '.h($r['reason']):'' ?></span></span>
   <form method="post"><?= $hidden(0) ?><input type="hidden" name="rid" value="<?= (int)$r['restriction_id'] ?>"><button class="btn small ghost" name="lift">Lift</button></form></div>
  <?php endforeach; ?><form method="post" style="margin-top:8px"><?= $hidden(0) ?><button class="link" name="lift_all" onclick="return confirm('Lift every active restriction?')">Lift all restrictions</button></form><?php endif; ?>
  <form method="post" style="margin-top:18px"><?= $hidden(0) ?><b>Warn or message the member</b>
   <label>Type<select name="kind"><option value="warning">Warning (recorded on their file)</option><option value="notice">Notice (just a message)</option></select></label>
   <label>Message<textarea name="message" rows="2" maxlength="400" required placeholder="Appears in their notifications"></textarea></label><button class="btn small ghost" name="notify">Send</button></form>
 </div>
</div></section>

<div class="admin-two-col">
<section class="admin-card"><div class="admin-card-head"><h2>Account details</h2></div><form method="post"><?= $hidden(0) ?>
<label>Full name<input name="full_name" value="<?= h($u['full_name']) ?>" required maxlength="100"></label><label>Email<input type="email" name="email" value="<?= h($u['email']) ?>" required maxlength="100"></label>
<label>Bio<textarea name="bio" rows="2"><?= h($u['bio']) ?></textarea></label><label>Preferred format<select name="preferred_format"><?php foreach(['Either','Online','In-person'] as $f): ?><option <?= $u['preferred_format']===$f?'selected':'' ?>><?= $f ?></option><?php endforeach; ?></select></label>
<button class="btn small ghost" name="save_details">Save details</button></form>
<div class="admin-actions" style="margin-top:14px"><form method="post"><?= $hidden(0) ?><button class="btn small ghost" name="reset_pw" onclick="return confirm('Replace this member\'s password with a temporary one?')">Reset password</button></form>
<form method="post"><?= $hidden(0) ?><button class="link" name="del_user" onclick="return confirm('Permanently delete this member and all their data?')">Delete account</button></form></div></section>
<section class="admin-card"><div class="admin-card-head"><h2>Reports</h2><a class="link" href="reports.php">All reports</a></div><?php if(!$reports): ?><p class="admin-muted">No reports filed by or about this member.</p><?php endif; foreach($reports as $r): $about=$r['reported_id']==$id; ?>
<div class="row"><span><b><?= $about?'Reported by '.h($r['reporter_name']):'Filed against '.h($r['reported_name']) ?></b><span class="admin-muted"><?= h($r['reason']) ?> · <?= h(date('M j, Y',strtotime($r['created_at']))) ?><?= $r['details']?' · '.h(cut($r['details'],90,'…')):'' ?></span></span><span class="admin-badge <?= $r['status']==='Open'?'bad':'' ?>"><?= h($r['status']) ?></span></div><?php endforeach; ?>
<?php if($warnings): ?><h3 style="margin-top:16px">Warnings</h3><?php foreach($warnings as $w): ?><div class="row"><span><?= h($w['message']) ?><span class="admin-muted">by <?= h($w['admin_name']??'admin') ?> · <?= h(date('M j, Y',strtotime($w['created_at']))) ?></span></span></div><?php endforeach; endif; ?></section>
</div>

<section class="admin-card"><div class="admin-card-head"><h2>Restriction history</h2></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Restriction</th><th>Reason</th><th>Placed</th><th>Ends</th><th>Outcome</th></tr></thead><tbody>
<?php if(!$history) admin_table_empty(5,'This member has never been restricted.'); foreach($history as $r): $live=!$r['lifted_at'] && (!$r['expires_at'] || strtotime($r['expires_at'])>time()); ?><tr><td><b><?= h(RESTRICTION_TYPES[$r['type']]) ?></b></td><td><?= h($r['reason']?:'—') ?></td><td><?= h(date('M j, Y g:i A',strtotime($r['created_at']))) ?><span class="admin-muted">by <?= h($r['admin_name']??'system') ?></span></td><td><?= $r['expires_at']?h(date('M j, Y g:i A',strtotime($r['expires_at']))):'Never' ?></td><td><?php if($r['lifted_at']): ?>Lifted <?= h(date('M j, g:i A',strtotime($r['lifted_at']))) ?><span class="admin-muted">by <?= h($r['lifted_name']??'admin') ?></span><?php elseif($live): ?><span class="admin-badge bad">In force</span><?php else: ?>Expired<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>

<div class="admin-two-col"><section class="admin-card"><div class="admin-card-head"><h2>Skills</h2></div><?php if(!$skills): ?><p class="admin-muted">No skills listed.</p><?php endif;foreach($skills as $s): ?><div class="row"><span><b><?= h($s['skill_name']) ?></b><span class="admin-muted"><?= h($s['category_name']) ?> · <?= h($s['proficiency_level']) ?></span></span><span class="admin-badge"><?= h($s['skill_role']) ?></span></div><?php endforeach; ?></section>
<section class="admin-card"><div class="admin-card-head"><h2>Partners & conversations</h2></div><?php if(!$matches): ?><p class="admin-muted">No partnerships yet.</p><?php endif; foreach($matches as $m): ?><div class="row"><span><b><?= h($m['partner']) ?></b><span class="admin-muted"><?= h($m['offered'].' ⇄ '.$m['wanted']) ?> · <?= h($m['status']) ?></span></span><a class="btn small ghost" href="conversation.php?match=<?= (int)$m['match_id'] ?>">View chat</a></div><?php endforeach; ?></section></div>
<div class="admin-two-col"><section class="admin-card"><div class="admin-card-head"><h2>Learning goals</h2></div><?php if(!$goals): ?><p class="admin-muted">No learning goals.</p><?php endif;foreach($goals as $g): ?><div class="req"><b><?= h($g['description']) ?></b><span class="admin-muted"><?= h($g['skill_name']) ?> · <?= (int)$g['progress_percent'] ?>% · <?= h($g['status']) ?></span><div class="bar"><i style="width:<?= (int)$g['progress_percent'] ?>%"></i></div></div><?php endforeach; ?></section>
<section class="admin-card"><div class="admin-card-head"><h2>Reviews received</h2></div><?php if(!$reviews): ?><p class="admin-muted">No reviews received.</p><?php endif;foreach($reviews as $r): ?><div class="row"><span><b><?= h($r['reviewer_name']) ?></b><span class="admin-muted"><?= h($r['comment']?:'No written comment.') ?></span></span><b>★ <?= (int)$r['rating'] ?>/5</b></div><?php endforeach; ?></section></div>
<section class="admin-card"><div class="admin-card-head"><h2>Recent requests</h2></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Direction</th><th>Other member</th><th>Exchange</th><th>Status</th><th>Date</th></tr></thead><tbody><?php if(!$requests)admin_table_empty(5);foreach($requests as $r): ?><tr><td><?= h($r['direction']) ?></td><td><?= h($r['other_name']) ?></td><td><?= h($r['offered']) ?> <span class="admin-muted">for <?= h($r['wanted']) ?></span></td><td><?= h($r['status']) ?></td><td><?= h(date('M j, Y',strtotime($r['request_date']))) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php admin_end(); ?>
