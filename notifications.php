<?php $title='Notifications'; require_once 'config.php'; need_login(); $id=me();
if($_SERVER['REQUEST_METHOD']=='POST'){
  if(isset($_POST['readall'])) q("CALL sp_mark_all_read(?)",[$id]);
  elseif(isset($_POST['del'])) q("DELETE FROM notifications WHERE notification_id=? AND user_id=?",[(int)$_POST['nid'],$id]);
  header('Location: notifications.php'.(isset($_GET['p'])?'?p='.(int)$_GET['p']:'')); exit; }
$total=(int)q("SELECT COUNT(*) FROM notifications WHERE user_id=?",[$id])->fetchColumn(); [$pg,$pages,$off]=paginate($total,8);
$rows=q("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC,notification_id DESC LIMIT $off,8",[$id])->fetchAll();
$ids=array_column($rows,'notification_id');
if($ids) q("UPDATE notifications SET is_read=1 WHERE user_id=? AND notification_id IN (".implode(',',array_map('intval',$ids)).")",[$id]);   // viewing clears the badge
$icon=['request_received'=>'📩','request_accepted'=>'✅','request_declined'=>'✖️','message'=>'💬','admin'=>'🛡️'];
require 'includes/header.php'; ?>
<div class="row2"><h1>Notifications</h1><?php if($total): ?><form method="post"><?= csrf() ?><button name="readall" class="btn small ghost">Mark all as read</button></form><?php endif; ?></div>
<?php if(!$rows): ?><p class="empty">You're all caught up. New requests and messages will show up here.</p><?php endif; ?>
<?php foreach($rows as $n): ?><div class="card notif <?= $n['is_read']?'':'new' ?>"><div><span><?= $icon[$n['type']] ?? '🔔' ?></span> <?= $n['is_read']?'':'<span class="pill orange">NEW</span> ' ?><a href="<?= h($n['link']) ?>"><?= h($n['message']) ?></a><br><small class="muted"><?= h($n['created_at']) ?></small></div>
<form method="post" class="inline"><?= csrf() ?><input type="hidden" name="nid" value="<?= $n['notification_id'] ?>"><button name="del" class="link">Delete</button></form></div><?php endforeach; ?>
<?= pager($pg,$pages) ?><?php require 'includes/footer.php'; ?>
