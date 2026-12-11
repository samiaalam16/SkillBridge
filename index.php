<?php
require '_admin.php';
$n=q("SELECT
 (SELECT COUNT(*) FROM users) users_total,
 (SELECT COUNT(*) FROM users WHERE status='Active') users_active,
 (SELECT COUNT(*) FROM users WHERE status='Suspended') users_suspended,
 (SELECT COUNT(*) FROM skills) skills_total,
 (SELECT COUNT(*) FROM skill_requests) requests_total,
 (SELECT COUNT(*) FROM skill_requests WHERE status='Pending') requests_pending,
 (SELECT COUNT(*) FROM skill_matches) matches_total,
 (SELECT COUNT(*) FROM skill_matches WHERE status='Active') matches_active,
 (SELECT COUNT(*) FROM learning_sessions) sessions_total,
 (SELECT COUNT(*) FROM learning_sessions WHERE status='Scheduled') sessions_scheduled,
 (SELECT COUNT(*) FROM reviews) reviews_total,
 (SELECT COUNT(*) FROM notifications WHERE is_read=0) unread_notifications,
 (SELECT COUNT(*) FROM user_reports WHERE status='Open') reports_open,
 (SELECT COUNT(DISTINCT xr.user_id) FROM user_restrictions xr WHERE ".ACTIVE_R.") users_limited,
 (SELECT COUNT(*) FROM user_restrictions xr WHERE ".ACTIVE_R." AND xr.expires_at<=DATE_ADD(NOW(),INTERVAL 24 HOUR)) expiring_soon,
 (SELECT COUNT(*) FROM users WHERE created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)) new_week,
 (SELECT COUNT(*) FROM learning_sessions WHERE status='Scheduled' AND session_date<NOW()) sessions_overdue")->fetch();
// sign-ups per day for the last 14 days
$days=[]; for($i=13;$i>=0;$i--) $days[date('Y-m-d',strtotime("-$i day"))]=0;
foreach(q("SELECT DATE(created_at) d,COUNT(*) c FROM users WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 13 DAY) GROUP BY DATE(created_at)")->fetchAll() as $r) if(isset($days[$r['d']])) $days[$r['d']]=(int)$r['c'];
$maxDay=max(1,max($days));
// members worth a look: reported more than once, or many declined requests
$watch=q("SELECT u.user_id,u.full_name,u.username,(SELECT COUNT(*) FROM user_reports r WHERE r.reported_id=u.user_id) reports,(SELECT COUNT(*) FROM skill_requests r WHERE r.sender_id=u.user_id AND r.status='Declined') declined,(SELECT COUNT(*) FROM user_warnings w WHERE w.user_id=u.user_id) warnings
 FROM users u HAVING reports>0 OR declined>=3 OR warnings>0 ORDER BY reports DESC,warnings DESC,declined DESC LIMIT 5")->fetchAll();
$recent=q("SELECT user_id,username,full_name,email,status,created_at FROM users ORDER BY created_at DESC LIMIT 6")->fetchAll();
$popular=q("SELECT skill_name,teachers,learners,pending_requests,(teachers+learners) activity FROM v_skill_popularity ORDER BY activity DESC, skill_name LIMIT 6")->fetchAll();
$maxPop=1; foreach($popular as $s) $maxPop=max($maxPop,(int)$s['activity']);
$logs=q("SELECT l.*,a.username FROM admin_activity_logs l LEFT JOIN admins a ON a.admin_id=l.admin_id ORDER BY l.created_at DESC LIMIT 6")->fetchAll();
admin_start('Admin overview','index.php');
admin_page_heading('ADMINISTRATOR','Community overview','A live snapshot of what is happening across SkillBridge.');
$todo=[];
if($n['reports_open']) $todo[]=['reports.php',$n['reports_open'].' open report'.($n['reports_open']>1?'s':'').' to review','bad'];
if($n['requests_pending']) $todo[]=['requests.php?status=Pending',$n['requests_pending'].' exchange request'.($n['requests_pending']>1?'s are':' is').' waiting for an answer','warn'];
if($n['sessions_overdue']) $todo[]=['sessions.php?status=Scheduled',$n['sessions_overdue'].' session'.($n['sessions_overdue']>1?'s are':' is').' past its date but still "Scheduled"','warn'];
if($n['expiring_soon']) $todo[]=['restrictions.php',$n['expiring_soon'].' restriction'.($n['expiring_soon']>1?'s end':' ends').' within 24 hours',''];
if(setting('maintenance')==='1') $todo[]=['announcements.php','Maintenance mode is ON — members cannot use the site','bad'];
if(setting('registration','1')!=='1') $todo[]=['announcements.php','New registrations are closed',''];
?>
<section class="admin-card"><div class="admin-card-head"><div><h2>Needs attention</h2><p>Things an administrator should look at today</p></div></div>
<?php if(!$todo): ?><p class="admin-muted">✅ Nothing needs your attention right now.</p><?php endif; foreach($todo as $t): ?><a class="admin-todo <?= $t[2] ?>" href="<?= h($t[0]) ?>"><?= h($t[1]) ?><span>→</span></a><?php endforeach; ?></section>
<div class="admin-stat-grid">
 <?php foreach([['Members',$n['users_total'],'Active '.$n['users_active'],'👥'],['Pending requests',$n['requests_pending'],'Of '.$n['requests_total'].' total','✉'],['Active matches',$n['matches_active'],'Of '.$n['matches_total'].' total','⇄'],['Scheduled sessions',$n['sessions_scheduled'],'Of '.$n['sessions_total'].' total','🗓'],['Skills listed',$n['skills_total'],'Across all categories','▤'],['Reviews',$n['reviews_total'],'Community feedback','★'],['Restricted members',$n['users_limited'],$n['users_suspended'].' blocked from the app','⛔'],['Open reports',$n['reports_open'],'Waiting for review','⚑']] as $s): ?>
 <div class="admin-stat"><div class="admin-stat-top"><span><?= h($s[0]) ?></span><span class="admin-stat-icon"><?= h($s[3]) ?></span></div><div class="admin-stat-value"><?= number_format((int)$s[1]) ?></div><div class="admin-stat-note"><?= h($s[2]) ?></div></div>
 <?php endforeach; ?>
</div>
<div class="admin-two-col">
 <section class="admin-card"><div class="admin-card-head"><div><h2>Popular skills</h2><p>Teacher and learner interest from the skill popularity view</p></div><a class="link" href="catalog.php">Manage</a></div>
 <?php if(!$popular): ?><p class="empty">No skills have been added yet.</p><?php else: ?><div class="admin-chart-list"><?php foreach($popular as $s): ?><div class="admin-chart-row"><span><?= h($s['skill_name']) ?></span><div class="admin-chart-track"><i style="width:<?= max(3,round(($s['activity']/$maxPop)*100)) ?>%"></i></div><b><?= (int)$s['activity'] ?></b></div><?php endforeach; ?></div><?php endif; ?>
 </section>
 <section class="admin-card"><div class="admin-card-head"><div><h2>Recent members</h2><p>Latest accounts registered on the platform</p></div><a class="link" href="users.php">View all</a></div>
 <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Member</th><th>Status</th><th>Joined</th></tr></thead><tbody><?php if(!$recent) admin_table_empty(3); foreach($recent as $u): ?><tr><td><b><?= h($u['full_name']) ?></b><span class="admin-muted">@<?= h($u['username']) ?></span></td><td><?= restriction_pills($u['user_id']) ?></td><td><?= h(date('M j, Y',strtotime($u['created_at']))) ?></td></tr><?php endforeach; ?></tbody></table></div>
 </section>
</div>
<div class="admin-two-col">
 <section class="admin-card"><div class="admin-card-head"><div><h2>New members · last 14 days</h2><p><?= (int)$n['new_week'] ?> joined in the past 7 days</p></div></div>
 <div class="admin-spark"><?php foreach($days as $d=>$c): ?><div title="<?= h(date('M j',strtotime($d)).': '.$c) ?>"><i style="height:<?= max(4,round($c/$maxDay*100)) ?>%"></i><small><?= date('j',strtotime($d)) ?></small></div><?php endforeach; ?></div></section>
 <section class="admin-card"><div class="admin-card-head"><div><h2>Watch list</h2><p>Members with reports, warnings or 3+ declined requests</p></div></div>
 <?php if(!$watch): ?><p class="admin-muted">No members are flagged.</p><?php endif; foreach($watch as $w): ?><div class="row"><span><b><a href="user.php?id=<?= (int)$w['user_id'] ?>"><?= h($w['full_name']) ?></a></b><span class="admin-muted"><?= (int)$w['reports'] ?> reports · <?= (int)$w['warnings'] ?> warnings · <?= (int)$w['declined'] ?> declined requests</span></span><?= restriction_pills($w['user_id']) ?></div><?php endforeach; ?></section>
</div>
<section class="admin-card"><div class="admin-card-head"><div><h2>Recent admin activity</h2><p>Actions performed through this administration panel</p></div><a class="link" href="activity.php">Full activity log</a></div>
 <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Administrator</th><th>Action</th><th>Area</th><th>Details</th><th>Date</th></tr></thead><tbody><?php if(!$logs) admin_table_empty(5,'No admin actions have been recorded yet.'); foreach($logs as $l): ?><tr><td><?= h($l['username']??'Unknown') ?></td><td><b><?= h($l['action']) ?></b></td><td><?= h(ucfirst($l['entity_type'])) ?></td><td><?= h($l['details']) ?></td><td><?= h(date('M j, H:i',strtotime($l['created_at']))) ?></td></tr><?php endforeach; ?></tbody></table></div>
</section>
<?php admin_end(); ?>
