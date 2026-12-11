<?php
require '_admin.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)($_POST['uid']??0); $back='users.php?'.http_build_query(array_intersect_key($_GET,['k'=>1,'status'=>1,'p'=>1]));
  if(isset($_POST['quick_ban'])){ admin_restrict($id,'full',(int)$_POST['hours'],$_POST['reason']??''); admin_redirect($back,'Member restricted from the app. They were signed out immediately.'); }
  if(isset($_POST['lift_all'])){ admin_lift_all($id); admin_redirect($back,'All restrictions lifted.'); }
  if(isset($_POST['del_user'])){
    $name=q("SELECT username FROM users WHERE user_id=?",[$id])->fetchColumn();
    q("DELETE FROM users WHERE user_id=?",[$id]); admin_log('Deleted member','user',$id,'Deleted account @'.($name?:'unknown').' and related user-owned data.'); admin_redirect($back,'Member and associated user data deleted.');
  }
}
$k=trim($_GET['k']??''); $status=$_GET['status']??''; $where=[];$params=[];
if($k!==''){ $where[]='(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)'; array_push($params,"%$k%","%$k%","%$k%"); }
$anyR="EXISTS(SELECT 1 FROM user_restrictions xr WHERE xr.user_id=u.user_id AND ".ACTIVE_R;
if($status==='Active') $where[]="NOT $anyR)";
if($status==='Restricted') $where[]="$anyR AND xr.type='full')";
if($status==='Limited') $where[]="$anyR AND xr.type<>'full')";
if($status==='Reported') $where[]="EXISTS(SELECT 1 FROM user_reports rp WHERE rp.reported_id=u.user_id AND rp.status='Open')";
if($status==='Warned') $where[]="EXISTS(SELECT 1 FROM user_warnings w WHERE w.user_id=u.user_id)";
$w=$where?'WHERE '.implode(' AND ',$where):'';
$cols="u.user_id,u.username,u.email,u.full_name,u.status,u.preferred_format,u.created_at,a.skills_taught,a.skills_learning,a.requests_sent,a.requests_received,a.goals_completed,a.avg_rating,
 (SELECT COUNT(*) FROM user_warnings w WHERE w.user_id=u.user_id) warnings,(SELECT COUNT(*) FROM user_reports rp WHERE rp.reported_id=u.user_id AND rp.status='Open') open_reports";
// ---- CSV export of the current filter
if(($_GET['export']??'')==='csv'){
  $rows=q("SELECT $cols FROM users u LEFT JOIN v_user_activity a ON a.user_id=u.user_id $w ORDER BY u.created_at DESC",$params)->fetchAll();
  admin_log('Exported members','user',null,count($rows).' rows exported to CSV.');
  while(ob_get_level()) ob_end_clean();
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="skillbridge-members-'.date('Y-m-d').'.csv"');
  $out=fopen('php://output','w'); fputcsv($out,['ID','Username','Full name','Email','Status','Format','Joined','Teaches','Learns','Requests sent','Requests received','Goals completed','Avg rating','Warnings','Open reports']);
  foreach($rows as $r) fputcsv($out,[$r['user_id'],$r['username'],$r['full_name'],$r['email'],$r['status'],$r['preferred_format'],$r['created_at'],$r['skills_taught'],$r['skills_learning'],$r['requests_sent'],$r['requests_received'],$r['goals_completed'],$r['avg_rating'],$r['warnings'],$r['open_reports']]);
  exit;
}
$total=(int)q("SELECT COUNT(*) FROM users u $w",$params)->fetchColumn();$per=10;$pages=max(1,(int)ceil($total/$per));$pg=min($pages,max(1,(int)($_GET['p']??1)));$off=($pg-1)*$per;
$rows=q("SELECT $cols FROM users u LEFT JOIN v_user_activity a ON a.user_id=u.user_id $w ORDER BY u.created_at DESC LIMIT $off,$per",$params)->fetchAll();
$qs=['k'=>$k,'status'=>$status];
admin_start('User management','users.php');
admin_page_heading('COMMUNITY','User management','Search members, restrict accounts and open a profile for full moderation tools.','<a class="btn small ghost" href="?'.h(http_build_query($qs+['export'=>'csv'])).'">⬇ Export CSV</a>');
?>
<section class="admin-card"><div class="admin-card-head"><div><h2><?= number_format($total) ?> members</h2><p>Search by name, username or email address.</p></div></div>
<form class="filters" method="get"><input name="k" placeholder="Search members..." value="<?= h($k) ?>"><select name="status"><option value="">All members</option><?php foreach(['Active'=>'No restrictions','Restricted'=>'Restricted from app','Limited'=>'Limited (partial)','Reported'=>'Has open reports','Warned'=>'Has warnings'] as $v=>$l): ?><option value="<?= $v ?>" <?= $status===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select><button class="btn small">Filter</button><a class="outline" href="users.php">Reset</a></form>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Member</th><th>Activity</th><th>Rating</th><th>Flags</th><th>Access</th><th>Joined</th><th>Actions</th></tr></thead><tbody>
<?php if(!$rows) admin_table_empty(7,'No members match these filters.'); foreach($rows as $u): $isR=$u['status']==='Suspended'; $hasAny=(bool)restrictions_for($u['user_id']); ?><tr>
<td><b><a href="user.php?id=<?= (int)$u['user_id'] ?>"><?= h($u['full_name']) ?></a></b><span class="admin-muted">@<?= h($u['username']) ?> · <?= h($u['email']) ?></span></td>
<td><?= (int)$u['skills_taught'] ?> teach · <?= (int)$u['skills_learning'] ?> learn<span class="admin-muted"><?= (int)$u['requests_sent'] ?> sent · <?= (int)$u['requests_received'] ?> received</span></td>
<td><?= $u['avg_rating']>0?'★ '.h($u['avg_rating']):'—' ?></td>
<td><?= $u['open_reports']?'<span class="admin-badge bad">'.(int)$u['open_reports'].' report'.($u['open_reports']>1?'s':'').'</span> ':'' ?><?= $u['warnings']?'<span class="admin-badge warn">'.(int)$u['warnings'].' warning'.($u['warnings']>1?'s':'').'</span>':'' ?><?= !$u['open_reports']&&!$u['warnings']?'—':'' ?></td>
<td><?= restriction_pills($u['user_id']) ?></td>
<td><?= h(date('M j, Y',strtotime($u['created_at']))) ?></td>
<td><div class="admin-actions"><a class="btn small ghost" href="user.php?id=<?= (int)$u['user_id'] ?>#moderation">Manage</a>
<?php if(!$isR): ?><form method="post" onsubmit="var r=prompt('Restrict this member from the entire app.\nReason (shown to the member when they try to log in):','');if(r===null)return false;this.reason.value=r;"><?= csrf() ?><input type="hidden" name="uid" value="<?= (int)$u['user_id'] ?>"><input type="hidden" name="reason"><input type="hidden" name="hours" value="0"><button class="btn small danger" name="quick_ban">Restrict</button></form><?php endif; ?>
<?php if($hasAny): ?><form method="post"><?= csrf() ?><input type="hidden" name="uid" value="<?= (int)$u['user_id'] ?>"><button class="btn small" name="lift_all" onclick="return confirm('Lift every active restriction on this member?')">Unrestrict</button></form><?php endif; ?>
<form method="post"><?= csrf() ?><input type="hidden" name="uid" value="<?= (int)$u['user_id'] ?>"><button class="link" name="del_user" onclick="return confirm('Permanently delete this member and their related data?')">Delete</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php admin_pager($pg,$pages,$qs); ?>
<p class="admin-note"><b>Restrict</b> blocks the member from the entire app permanently: they are signed out right away and see your reason on the login page. Use <b>Manage</b> for timed or partial restrictions (messaging, requests, sessions, reviews, hiding from search), warnings and password resets.</p></section>
<?php admin_end(); ?>
