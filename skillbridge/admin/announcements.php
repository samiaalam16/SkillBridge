<?php
require '_admin.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['broadcast'])){
    $msg=trim($_POST['message']??''); if($msg==='') admin_redirect('announcements.php','Write the announcement first.');
    $to=$_POST['audience']??'all';
    $sql="INSERT INTO notifications(user_id,type,message,link) SELECT u.user_id,'admin',?,? FROM users u WHERE u.status='Active'";
    if($to==='teachers') $sql.=" AND EXISTS(SELECT 1 FROM user_skills us WHERE us.user_id=u.user_id AND us.skill_role='Teach')";
    if($to==='inactive') $sql.=" AND NOT EXISTS(SELECT 1 FROM skill_requests r WHERE r.sender_id=u.user_id OR r.receiver_id=u.user_id)";
    $n=q($sql,['📢 '.cut($msg,250),'notifications.php'])->rowCount();
    admin_log('Sent announcement','announcement',null,"To $to ($n members): $msg"); admin_redirect('announcements.php',"Announcement delivered to $n member".($n==1?'':'s').'.');
  }
  if(isset($_POST['save_settings'])){
    set_setting('banner',cut(trim($_POST['banner']??''),250));
    set_setting('maintenance',!empty($_POST['maintenance'])?'1':'0');
    set_setting('registration',!empty($_POST['registration'])?'1':'0');
    admin_log('Updated site settings','settings',null,'Maintenance '.(!empty($_POST['maintenance'])?'on':'off').', registration '.(!empty($_POST['registration'])?'open':'closed').', banner '.(trim($_POST['banner']??'')?'set':'cleared').'.');
    admin_redirect('announcements.php','Settings saved.');
  }
}
$recent=q("SELECT l.*,a.username FROM admin_activity_logs l LEFT JOIN admins a ON a.admin_id=l.admin_id WHERE l.action='Sent announcement' ORDER BY l.created_at DESC LIMIT 6")->fetchAll();
admin_start('Broadcast & settings','announcements.php'); admin_page_heading('PLATFORM','Broadcast & settings','Talk to every member at once and control who can use SkillBridge.');
?>
<div class="admin-two-col">
<section class="admin-card"><div class="admin-card-head"><div><h2>Send an announcement</h2><p>Arrives in members' notifications with a badge on the bell.</p></div></div>
<form method="post"><?= csrf() ?><label>Audience<select name="audience"><option value="all">All active members</option><option value="teachers">Members who teach at least one skill</option><option value="inactive">Members who have never sent or received a request</option></select></label>
<label>Message<textarea name="message" rows="3" maxlength="250" required placeholder="e.g. New Music category added — list your instrument!"></textarea></label><button class="btn small" name="broadcast">Send announcement</button></form>
<?php if($recent): ?><h3 style="margin-top:18px">Recently sent</h3><?php foreach($recent as $r): ?><div class="row"><span><?= h($r['details']) ?><span class="admin-muted"><?= h(date('M j, Y g:i A',strtotime($r['created_at']))) ?> · <?= h($r['username']??'admin') ?></span></span></div><?php endforeach; endif; ?></section>
<section class="admin-card"><div class="admin-card-head"><div><h2>Site settings</h2><p>Take effect immediately for every member.</p></div></div>
<form method="post"><?= csrf() ?>
<label>Banner shown at the top of every page (leave empty to hide)<input name="banner" maxlength="250" value="<?= h(setting('banner')) ?>" placeholder="e.g. Scheduled maintenance Friday 10 PM"></label>
<label class="admin-switch"><input type="checkbox" name="registration" value="1" <?= setting('registration','1')==='1'?'checked':'' ?>> <span><b>Allow new registrations</b><small>Turn off to stop new accounts being created.</small></span></label>
<label class="admin-switch"><input type="checkbox" name="maintenance" value="1" <?= setting('maintenance')==='1'?'checked':'' ?>> <span><b>Maintenance mode</b><small>Members see a "be right back" page and cannot log in. Admins keep full access.</small></span></label>
<button class="btn small" name="save_settings">Save settings</button></form></section>
</div>
<?php admin_end(); ?>
