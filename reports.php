<?php
require '_admin.php';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['close'])){
  $id=(int)$_POST['report_id']; $st=$_POST['close']==='Dismissed'?'Dismissed':'Resolved'; $note=trim($_POST['note']??'');
  $r=q("SELECT * FROM user_reports WHERE report_id=? AND status='Open'",[$id])->fetch();
  if($r){
    q("UPDATE user_reports SET status=?,admin_note=?,resolved_at=NOW(),resolved_by=? WHERE report_id=?",[$st,$note?:null,$_SESSION['aid']??null,$id]);
    if(!empty($_POST['restrict_type'])) admin_restrict($r['reported_id'],$_POST['restrict_type'],(int)($_POST['hours']??0),$note?:'Following a report: '.$r['reason']);
    admin_notify($r['reporter_id'],'Your report has been reviewed by the SkillBridge team. Thank you for helping keep the community safe.');
    admin_log($st.' report','report',$id,$r['reason'].($note?'. Note: '.$note:''));
  }
  admin_redirect('reports.php?status='.urlencode($_GET['status']??'Open'),'Report '.strtolower($st).'.');
}
$status=$_GET['status']??'Open'; $w=''; $p=[];
if(in_array($status,['Open','Resolved','Dismissed'],true)){ $w='WHERE r.status=?'; $p[]=$status; }
$counts=q("SELECT status,COUNT(*) c FROM user_reports GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$total=(int)q("SELECT COUNT(*) FROM user_reports r $w",$p)->fetchColumn(); $per=12; $pages=max(1,(int)ceil($total/$per)); $pg=min($pages,max(1,(int)($_GET['p']??1))); $off=($pg-1)*$per;
$rows=q("SELECT r.*,a.full_name reporter_name,a.username reporter_user,b.full_name reported_name,b.username reported_user,b.status reported_status,ad.username admin_name,
  (SELECT COUNT(*) FROM user_reports x WHERE x.reported_id=r.reported_id) times_reported
  FROM user_reports r JOIN users a ON a.user_id=r.reporter_id JOIN users b ON b.user_id=r.reported_id LEFT JOIN admins ad ON ad.admin_id=r.resolved_by $w ORDER BY r.created_at DESC LIMIT $off,$per",$p)->fetchAll();
admin_start('Reports','reports.php'); admin_page_heading('SAFETY','Member reports','Members can report a partner from their Messages page. Review each report and act on it here.');
?>
<div class="admin-tabs"><?php foreach(['Open','Resolved','Dismissed','All'] as $t): ?><a class="<?= $status===$t?'on':'' ?>" href="?status=<?= $t ?>"><?= $t ?> <small><?= $t==='All'?array_sum($counts):(int)($counts[$t]??0) ?></small></a><?php endforeach; ?></div>
<?php if(!$rows): ?><section class="admin-card"><p class="admin-empty-cell"><?= $status==='Open'?'🎉 No open reports. The community is behaving.':'No reports here.' ?></p></section><?php endif; ?>
<?php foreach($rows as $r): ?>
<section class="admin-card report-card"><div class="admin-card-head"><div><h2>#<?= (int)$r['report_id'] ?> · <?= h($r['reason']) ?></h2><p><?= h(date('M j, Y g:i A',strtotime($r['created_at']))) ?> · <a href="user.php?id=<?= (int)$r['reporter_id'] ?>"><?= h($r['reporter_name']) ?></a> reported <a href="user.php?id=<?= (int)$r['reported_id'] ?>"><b><?= h($r['reported_name']) ?></b></a> (@<?= h($r['reported_user']) ?>)</p></div>
<span class="admin-badge <?= $r['status']==='Open'?'bad':($r['status']==='Resolved'?'good':'') ?>"><?= h($r['status']) ?></span></div>
<p><?= $r['details']?nl2br(h($r['details'])):'<span class="admin-muted">No details given.</span>' ?></p>
<p class="admin-muted">Reported <?= (int)$r['times_reported'] ?> time<?= $r['times_reported']>1?'s':'' ?> in total · current access: <?= restriction_pills($r['reported_id']) ?><?php if($r['match_id']): ?> · <a href="conversation.php?match=<?= (int)$r['match_id'] ?>">Read their conversation →</a><?php endif; ?></p>
<?php if($r['status']==='Open'): ?>
<form method="post" class="admin-form-grid"><?= csrf() ?><input type="hidden" name="report_id" value="<?= (int)$r['report_id'] ?>">
<label>Also restrict <?= h($r['reported_name']) ?>?<select name="restrict_type"><option value="">No restriction</option><?php foreach(RESTRICTION_TYPES as $t=>$l): ?><option value="<?= $t ?>"><?= h($l) ?></option><?php endforeach; ?></select></label>
<label>For<select name="hours"><?php foreach(RESTRICT_DURATIONS as $v=>$l): ?><option value="<?= $v ?>" <?= (string)$v==='168'?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></label>
<label class="full">Admin note (also used as the restriction reason)<input name="note" maxlength="500"></label>
<div class="full admin-actions"><button class="btn small" name="close" value="Resolved">Resolve</button><button class="btn small ghost" name="close" value="Dismissed">Dismiss</button></div></form>
<?php else: ?><p class="admin-note"><?= h($r['status']) ?> by <?= h($r['admin_name']??'admin') ?> on <?= h(date('M j, Y',strtotime($r['resolved_at']))) ?><?= $r['admin_note']?' — '.h($r['admin_note']):'' ?></p><?php endif; ?>
</section>
<?php endforeach; admin_pager($pg,$pages,['status'=>$status]); admin_end(); ?>
