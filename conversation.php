<?php
require '_admin.php';
$mid=(int)($_GET['match']??0);
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['del_msg'])){
  $m=q("SELECT message_id,content FROM messages WHERE message_id=? AND match_id=?",[(int)$_POST['message_id'],$mid])->fetch();
  if($m){ q("DELETE FROM messages WHERE message_id=?",[$m['message_id']]); admin_log('Deleted message','message',$m['message_id'],'Match #'.$mid.': '.cut($m['content'],120,'…')); }
  admin_redirect('conversation.php?match='.$mid,'Message removed.');
}
$m=q("SELECT * FROM v_match_details WHERE match_id=?",[$mid])->fetch();
if(!$m){ admin_start('Conversation','matches.php'); admin_page_heading('PARTNERSHIPS','Conversation not found'); echo '<a class="outline" href="matches.php">Back to matches</a>'; admin_end(); exit; }
$msgs=q("SELECT ms.*,u.full_name FROM messages ms JOIN users u ON u.user_id=ms.sender_id WHERE ms.match_id=? ORDER BY ms.sent_at,ms.message_id",[$mid])->fetchAll();
admin_start('Conversation','matches.php');
admin_page_heading('MODERATION','Conversation #'.$mid,$m['sender_name'].' ↔ '.$m['receiver_name'].' · '.$m['offered_skill'].' for '.$m['wanted_skill'],'<a class="outline" href="matches.php">← Matches</a>');
admin_log('Viewed conversation','match',$mid,'Opened for moderation.');
?>
<section class="admin-card"><div class="admin-card-head"><div><h2><?= count($msgs) ?> messages</h2><p>Opening a conversation is recorded in the activity log. Remove only messages that break the rules.</p></div>
<div class="admin-actions"><a class="btn small ghost" href="user.php?id=<?= (int)$m['sender_id'] ?>#moderation">Moderate <?= h(explode(' ',$m['sender_name'])[0]) ?></a><a class="btn small ghost" href="user.php?id=<?= (int)$m['receiver_id'] ?>#moderation">Moderate <?= h(explode(' ',$m['receiver_name'])[0]) ?></a></div></div>
<div class="thread"><?php if(!$msgs): ?><p class="admin-muted">No messages in this conversation.</p><?php endif; foreach($msgs as $x): ?>
<div class="msg <?= $x['sender_id']==$m['sender_id']?'':'mine' ?>"><?= nl2br(h($x['content'])) ?><small><?= h($x['full_name']) ?> · <?= h($x['sent_at']) ?></small>
<form method="post"><?= csrf() ?><input type="hidden" name="message_id" value="<?= (int)$x['message_id'] ?>"><button class="link small" name="del_msg" onclick="return confirm('Remove this message?')">Remove</button></form></div>
<?php endforeach; ?></div></section>
<?php admin_end(); ?>
