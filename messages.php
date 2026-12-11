<?php $title='Messages'; require_once 'config.php'; need_login(); $id=me(); $ms=match_list($id);
if($_SERVER['REQUEST_METHOD']=='POST'){
  if(isset($_POST['report'])){ $mm=find_match($id,(int)$_POST['match_id']); $rs=$_POST['reason']??'';
    if($mm && in_array($rs,['Harassment','Spam','Inappropriate content','No-show','Scam or fraud','Other'],true)){
      if(q("SELECT 1 FROM user_reports WHERE reporter_id=? AND reported_id=? AND status='Open'",[$id,$mm['partner_id']])->fetch()) flash('You already have an open report about this member. The team will review it soon.');
      else { q("INSERT INTO user_reports(reporter_id,reported_id,match_id,reason,details) VALUES(?,?,?,?,?)",[$id,$mm['partner_id'],$mm['match_id'],$rs,cut(trim($_POST['details']??''),1000)]); flash('Thanks — your report was sent to the SkillBridge team.'); } }
    header('Location: messages.php?match='.(int)$_POST['match_id']); exit; }
  if(isset($_POST['del'])){ q("DELETE FROM messages WHERE message_id=? AND sender_id=?",[(int)$_POST['mid'],$id]); header('Location: messages.php?match='.(int)$_POST['match_id']); exit; }
  block_if('messaging','messages.php?match='.(int)$_POST['match_id']);
  $c=trim($_POST['content']); $m=q("SELECT fn_is_match_member(?,?)",[(int)$_POST['match_id'],$id])->fetchColumn() ? ['match_id'=>(int)$_POST['match_id']] : null;
  if($m && $c!=='') q("INSERT INTO messages(match_id,sender_id,content) VALUES(?,?,?)",[$m['match_id'],$id,$c]); else flash('Write a message first.');
  header('Location: messages.php?match='.(int)$_POST['match_id']); exit; }
$cur=(int)($_GET['match'] ?? ($ms[0]['match_id'] ?? 0)); $m=find_match($id,$cur);
$thread=$m ? q("SELECT ms.*,u.full_name FROM messages ms JOIN users u ON u.user_id=ms.sender_id WHERE match_id=? ORDER BY sent_at,message_id",[$cur])->fetchAll() : [];
$unreadBy=[]; foreach(q("SELECT link,COUNT(*) c FROM notifications WHERE user_id=? AND type='message' AND is_read=0 GROUP BY link",[$id])->fetchAll() as $r) $unreadBy[$r['link']]=(int)$r['c'];
$newHere=$unreadBy['messages.php?match='.$cur] ?? 0;
if($m) seen($id,['message'],'messages.php?match='.$cur);   // opening the chat clears its unread badge
require 'includes/header.php'; ?>
<h1>Messages</h1><?php if(!$ms): ?><p class="empty">Messaging opens once a request is accepted. Find a teacher to get started.</p><?php else: ?>
<div class="chat"><aside class="card"><?php foreach($ms as $x): ?><a class="conv <?= $x['match_id']==$cur?'on':'' ?>" href="messages.php?match=<?= $x['match_id'] ?>"><?= h($x['partner']) ?><?php $c=$unreadBy['messages.php?match='.$x['match_id']] ?? 0; if($c && $x['match_id']!=$cur): ?><span class="badge"><?= $c ?></span><?php endif; ?><small><?= h($x['offered'].' ⇄ '.$x['wanted']) ?></small></a><?php endforeach; ?></aside>
<section class="card"><div class="row2"><h2><?= h($m['partner'] ?? '') ?></h2><?php if($m): ?><details class="report"><summary class="link small">⚑ Report</summary><form method="post"><?= csrf() ?><input type="hidden" name="match_id" value="<?= $cur ?>"><label>What happened?<select name="reason"><?php foreach(['Harassment','Spam','Inappropriate content','No-show','Scam or fraud','Other'] as $rs): ?><option><?= $rs ?></option><?php endforeach; ?></select></label><label>Details (optional)<textarea name="details" rows="2" maxlength="1000"></textarea></label><button name="report" class="btn small ghost">Send report</button></form></details><?php endif; ?></div><?php if($newHere): ?><p class="flash"><?= $newHere ?> new message<?= $newHere>1?'s':'' ?> from <?= h($m['partner']) ?>.</p><?php endif; ?><div class="thread"><?php if(!$thread): ?><p class="empty">No messages yet. Say hello and plan your first session.</p><?php endif;
foreach($thread as $t): ?><div class="msg <?= $t['sender_id']==$id?'mine':'' ?>"><?= nl2br(h($t['content'])) ?><small><?= $t['sender_id']==$id?'You':h($t['full_name']) ?> · <?= h($t['sent_at']) ?></small><?php if($t['sender_id']==$id): ?><form method="post"><?= csrf() ?><input type="hidden" name="mid" value="<?= $t['message_id'] ?>"><input type="hidden" name="match_id" value="<?= $cur ?>"><button name="del" class="link small">Delete</button></form><?php endif; ?></div><?php endforeach; ?></div>
<?php if($rm=restricted('messaging')): ?><p class="err"><?= h(restriction_text($rm)) ?></p><?php else: ?><form method="post"><?= csrf() ?><input type="hidden" name="match_id" value="<?= $cur ?>"><label>Your message<textarea name="content" rows="3" required></textarea></label><button class="btn">Send message</button></form><?php endif; ?></section></div><?php endif; ?>
<?php require 'includes/footer.php'; ?>
