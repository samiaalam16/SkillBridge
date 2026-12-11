<?php
require '_admin.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['lift'])){ admin_lift((int)$_POST['rid']); admin_redirect('restrictions.php','Restriction lifted.'); }
  if(isset($_POST['add'])){
    $who=trim($_POST['who']??''); $uid=q("SELECT user_id FROM users WHERE username=? OR email=?",[$who,$who])->fetchColumn();
    if(!$uid) admin_redirect('restrictions.php','No member with that username or email.');
    admin_restrict($uid,$_POST['type']??'',(int)($_POST['hours']??0),$_POST['reason']??''); admin_redirect('restrictions.php','Restriction added for @'.$who.'.');
  }
}
$view=($_GET['view']??'active')==='history'?'history':'active';
$w=$view==='active'?'WHERE '.ACTIVE_R:''; 
$total=(int)q("SELECT COUNT(*) FROM user_restrictions xr $w")->fetchColumn(); $per=15; $pages=max(1,(int)ceil($total/$per)); $pg=min($pages,max(1,(int)($_GET['p']??1))); $off=($pg-1)*$per;
$rows=q("SELECT xr.*,u.full_name,u.username,a.username admin_name FROM user_restrictions xr JOIN users u ON u.user_id=xr.user_id LEFT JOIN admins a ON a.admin_id=xr.admin_id $w ORDER BY xr.created_at DESC,xr.restriction_id DESC LIMIT $off,$per")->fetchAll();
$byType=q("SELECT type,COUNT(*) c FROM user_restrictions xr WHERE ".ACTIVE_R." GROUP BY type")->fetchAll(PDO::FETCH_KEY_PAIR);
$soon=(int)q("SELECT COUNT(*) FROM user_restrictions xr WHERE ".ACTIVE_R." AND xr.expires_at<=DATE_ADD(NOW(),INTERVAL 24 HOUR)")->fetchColumn();
admin_start('Restrictions','restrictions.php'); admin_page_heading('SAFETY','Restrictions','Every account limit in one place. Restrictions with an end date lift themselves automatically.');
?>
<div class="admin-stat-grid"><?php foreach(['full'=>'Blocked from app','messaging'=>'Messaging off','requests'=>'Requests off','hidden'=>'Hidden from search'] as $t=>$l): ?><div class="admin-stat"><div class="admin-stat-top"><?= $l ?></div><div class="admin-stat-value"><?= (int)($byType[$t]??0) ?></div></div><?php endforeach; ?></div>
<div class="admin-two-col"><section class="admin-card"><div class="admin-card-head"><div><h2>Restrict a member</h2><p>By username or email.</p></div></div><form method="post" class="admin-form-grid"><?= csrf() ?>
<label>Member<input name="who" required placeholder="username or email"></label><label>Restriction<select name="type"><?php foreach(RESTRICTION_TYPES as $t=>$l): ?><option value="<?= $t ?>"><?= h($l) ?></option><?php endforeach; ?></select></label>
<label>Duration<select name="hours"><?php foreach(RESTRICT_DURATIONS as $v=>$l): ?><option value="<?= $v ?>"><?= $l ?></option><?php endforeach; ?></select></label><label>Reason<input name="reason" maxlength="500"></label>
<div class="full"><button class="btn small danger" name="add">Apply restriction</button></div></form></section>
<section class="admin-card"><div class="admin-card-head"><h2>What each restriction does</h2></div><?php foreach(RESTRICTION_TYPES as $t=>$l): ?><div class="row"><span><b><?= h($l) ?></b><span class="admin-muted"><?= ['full'=>'Signed out at once, cannot log in, sees your reason and end date.','messaging'=>'Can read chats but cannot send messages.','requests'=>'Cannot send new exchange requests or accept incoming ones.','sessions'=>'Cannot schedule new learning sessions.','reviews'=>'Cannot leave reviews for partners.','hidden'=>'Removed from Find teachers and partner suggestions.'][$t] ?></span></span></div><?php endforeach; ?>
<?php if($soon): ?><p class="admin-note"><?= $soon ?> restriction<?= $soon>1?'s':'' ?> will expire in the next 24 hours.</p><?php endif; ?></section></div>
<section class="admin-card"><div class="admin-tabs"><a class="<?= $view==='active'?'on':'' ?>" href="?view=active">In force</a><a class="<?= $view==='history'?'on':'' ?>" href="?view=history">Full history</a></div>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Member</th><th>Restriction</th><th>Reason</th><th>Placed</th><th>Ends</th><th></th></tr></thead><tbody>
<?php if(!$rows) admin_table_empty(6,$view==='active'?'No restrictions are in force.':'No restrictions have ever been placed.'); foreach($rows as $r): $live=!$r['lifted_at'] && (!$r['expires_at'] || strtotime($r['expires_at'])>time()); ?>
<tr><td><b><a href="user.php?id=<?= (int)$r['user_id'] ?>#moderation"><?= h($r['full_name']) ?></a></b><span class="admin-muted">@<?= h($r['username']) ?></span></td><td><span class="admin-badge <?= $r['type']==='full'?'bad':'warn' ?>"><?= h(RESTRICTION_TYPES[$r['type']]) ?></span></td><td><?= h($r['reason']?:'—') ?></td><td><?= h(date('M j, Y',strtotime($r['created_at']))) ?><span class="admin-muted">by <?= h($r['admin_name']??'system') ?></span></td><td><?= $r['expires_at']?h(date('M j, Y g:i A',strtotime($r['expires_at']))):'Never' ?></td>
<td><?php if($live): ?><form method="post"><?= csrf() ?><input type="hidden" name="rid" value="<?= (int)$r['restriction_id'] ?>"><button class="btn small ghost" name="lift">Lift</button></form><?php else: ?><span class="admin-muted"><?= $r['lifted_at']?'Lifted':'Expired' ?></span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php admin_pager($pg,$pages,['view'=>$view]); ?></section>
<?php admin_end(); ?>
