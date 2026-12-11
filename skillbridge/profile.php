<?php $title='Profile'; require 'includes/header.php'; need_login(); $id=me(); $err='';
if($_SERVER['REQUEST_METHOD']=='POST'){
  if(isset($_POST['save'])){ $n=trim($_POST['full_name']); $f=in_array($_POST['preferred_format'],['Online','In-person','Either'])?$_POST['preferred_format']:'Either';
    if($n==='') $err='Your name cannot be empty.'; else { q("UPDATE users SET full_name=?,bio=?,preferred_format=? WHERE user_id=?",[$n,trim($_POST['bio']),$f,$id]); flash('Profile updated.'); header('Location: profile.php'); exit; } }
  if(isset($_POST['pw'])){ $u=q("SELECT password_hash FROM users WHERE user_id=?",[$id])->fetch();
    if(!password_verify($_POST['current'],$u['password_hash'])) $err='Your current password is incorrect.';
    elseif(strlen($_POST['new'])<6) $err='The new password needs at least 6 characters.';
    else { q("UPDATE users SET password_hash=? WHERE user_id=?",[password_hash($_POST['new'],PASSWORD_DEFAULT),$id]); flash('Password changed.'); header('Location: profile.php'); exit; } } }
$u=q("SELECT * FROM users WHERE user_id=?",[$id])->fetch(); ?>
<span class="eyebrow">Your account</span><h1>Profile</h1><?php if($err): ?><p class="err"><?= h($err) ?></p><?php endif; ?>
<div class="cols"><form class="card" method="post"><?= csrf() ?><h2>Details</h2><p class="muted">@<?= h($u['username']) ?> · <?= h($u['email']) ?></p>
<label>Full name<input name="full_name" value="<?= h($u['full_name']) ?>" required></label><label>Short bio<textarea name="bio" rows="3"><?= h($u['bio']) ?></textarea></label>
<label>Preferred learning format<select name="preferred_format"><?php foreach(['Either','Online','In-person'] as $f): ?><option <?= $u['preferred_format']==$f?'selected':'' ?>><?= $f ?></option><?php endforeach; ?></select></label><button name="save" class="btn">Save profile</button></form>
<form class="card" method="post"><?= csrf() ?><h2>Change password</h2><label>Current password<input type="password" name="current" required></label><label>New password<input type="password" name="new" required></label><button name="pw" class="btn ghost">Change password</button></form></div>
<?php require 'includes/footer.php'; ?>
