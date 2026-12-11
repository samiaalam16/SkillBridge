<?php require_once __DIR__.'/../config.php'; $b=$base ?? ''; $page=basename($_SERVER['SCRIPT_NAME']); $f=empty($admin_layout)?flash():''; $role=role(); $banner=trim(setting('banner'));
if(me()){ $nAll=unread(me()); $nMsg=unread_by(me(),'message'); $nReq=unread_by(me(),'request_received'); } ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title ?? 'SkillBridge') ?> · SkillBridge</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $b ?>assets/style.css"><script defer src="<?= $b ?>assets/app.js"></script></head><body>
<header class="top"><a class="brand" href="<?= $b ?>index.php">S <b>skill<span>bridge</span></b></a><button class="hamb" aria-label="Menu">☰</button>
<nav><?php if($role==='admin'): ?><a href="<?= $b ?>admin/index.php" class="on">Admin dashboard</a><a href="<?= $b ?>logout.php">Log out</a>
<?php elseif(me()): foreach(['skills.php'=>'Explore','dashboard.php'=>'Dashboard','my-skills.php'=>'My skills','requests.php'=>'Requests','matches.php'=>'Matches','sessions.php'=>'Sessions','messages.php'=>'Messages','goals.php'=>'Goals'] as $u=>$l): ?>
<a href="<?= $u ?>" class="<?= $page==$u?'on':'' ?>"><?= $l ?><?php if($u=='messages.php' && $nMsg): ?><span class="badge"><?= $nMsg ?></span><?php endif; if($u=='requests.php' && $nReq): ?><span class="badge"><?= $nReq ?></span><?php endif; ?></a><?php endforeach; ?>
<a href="notifications.php" class="bell <?= $page=='notifications.php'?'on':'' ?>" aria-label="Notifications">🔔<?php if($nAll): ?><span class="badge"><?= $nAll ?></span><?php endif; ?></a>
<a href="profile.php" class="<?= $page=='profile.php'?'on':'' ?>">Profile</a><a href="logout.php">Log out</a>
<?php else: ?><a href="skills.php" class="<?= $page=='skills.php'?'on':'' ?>">Explore skills</a><a href="login.php">Log in</a><a class="btn small" href="register.php">Join</a><?php endif; ?></nav></header>
<main><?php if($banner && $role!=='admin'): ?><p class="site-banner">📢 <?= h($banner) ?></p><?php endif; ?>
<?php if(me() && my_restrictions()): ?><div class="restrict-note"><b>Your account has limits.</b><?php foreach(my_restrictions() as $r): ?><span><?= h(RESTRICTION_TYPES[$r['type']]) ?> <?= h(until_text($r)) ?><?= $r['reason']?' · '.h($r['reason']):'' ?></span><?php endforeach; ?></div><?php endif; ?>
<?php if($f): ?><p class="flash"><?= h($f) ?></p><?php endif; ?>
