<?php
ob_start();            // lets pages redirect after output has started
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
$pdo = new PDO('mysql:host=localhost;dbname=skillbridge;charset=utf8mb4', 'root', '', [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
function cut($s,$n,$dots=''){ $s=(string)$s; if(function_exists('mb_substr')) return mb_strlen($s)>$n ? mb_substr($s,0,$n).$dots : $s; return strlen($s)>$n ? substr($s,0,$n).$dots : $s; }
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// ---- role-based access: 'user' (member) or 'admin'
function role(){ return $_SESSION['role'] ?? null; }
function me(){ return role()==='user' ? ($_SESSION['uid'] ?? null) : null; }
function need_login(){ if(role()==='admin'){ header('Location: admin/index.php'); exit; } if(!me()){ header('Location: login.php'); exit; } }
function need_admin(){ if(role()!=='admin'){ flash('Administrators only. Please log in with an admin account.'); header('Location: ../login.php'); exit; } }
function flash($m=null){ if($m!==null){ $_SESSION['flash']=$m; return; } $f=$_SESSION['flash']??''; unset($_SESSION['flash']); return $f; }
function q($sql,$p=[]){ global $pdo; $s=$pdo->prepare($sql); $s->execute($p); return $s; }
function csrf(){ if(empty($_SESSION['t'])) $_SESSION['t']=bin2hex(random_bytes(16)); return '<input type="hidden" name="t" value="'.$_SESSION['t'].'">'; }
if($_SERVER['REQUEST_METHOD']=='POST' && (empty($_POST['t']) || !hash_equals($_SESSION['t'] ?? '', $_POST['t']))){ http_response_code(419); exit('Invalid form token. Go back, refresh the page and try again.'); }
// ---- pagination: returns [current page, total pages, offset]
function paginate($total,$per){ $pages=max(1,(int)ceil($total/$per)); $p=min($pages,max(1,(int)($_GET['p'] ?? 1))); return [$p,$pages,($p-1)*$per]; }
function pager($p,$pages){ if($pages<2) return ''; $o='<div class="pager" aria-label="Pages">'; for($i=1;$i<=$pages;$i++){ $o.='<a class="'.($i==$p?'on':'').'" href="?'.h(http_build_query(array_merge($_GET,['p'=>$i]))).'">'.$i.'</a>'; } return $o.'</div>'; }
// ---- database function fn_unread_count
function unread($uid){ return (int)q("SELECT fn_unread_count(?)",[$uid])->fetchColumn(); }
// ---- partnerships come from the view v_match_details
function match_list($uid){
  return q("SELECT match_id,status,IF(sender_id=?,receiver_id,sender_id) partner_id,IF(sender_id=?,receiver_name,sender_name) partner,offered_skill offered,wanted_skill wanted
    FROM v_match_details WHERE sender_id=? OR receiver_id=? ORDER BY matched_date DESC",[$uid,$uid,$uid,$uid])->fetchAll();
}
function find_match($uid,$mid){ foreach(match_list($uid) as $m) if($m['match_id']==$mid) return $m; return null; }
// ---- notification helpers: badge counts, and clearing them once the person has looked
function unread_by($uid,$type){ return (int)q("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0 AND type=?",[$uid,$type])->fetchColumn(); }
function seen($uid,$types,$link=null){
  $sql="UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0 AND type IN (".implode(',',array_fill(0,count($types),'?')).")"; $p=array_merge([$uid],$types);
  if($link!==null){ $sql.=" AND link=?"; $p[]=$link; } q($sql,$p);
}

// =====================================================================
// Moderation: restrictions, warnings, reports and site settings (v4)
// =====================================================================
// Kinds of restriction an administrator can place on a member account.
const RESTRICTION_TYPES = [
  'full'      => 'Blocked from the entire app',
  'messaging' => 'Cannot send messages',
  'requests'  => 'Cannot send or accept exchange requests',
  'sessions'  => 'Cannot schedule sessions',
  'reviews'   => 'Cannot write reviews',
  'hidden'    => 'Hidden from search and suggestions',
];
// SQL condition for a restriction that is currently in force (alias xr)
const ACTIVE_R = "xr.lifted_at IS NULL AND (xr.expires_at IS NULL OR xr.expires_at>NOW())";

// Creates the moderation tables on an older database, so a re-import is optional.
function ensure_schema(){
  global $pdo;
  $pdo->exec("CREATE TABLE IF NOT EXISTS admin_activity_logs (
    log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id INT NULL, action VARCHAR(80) NOT NULL, entity_type VARCHAR(50) NOT NULL,
    entity_id BIGINT NULL, details VARCHAR(500) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_admin_log_created (created_at),
    FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS user_restrictions (
    restriction_id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, admin_id INT NULL,
    type ENUM('full','messaging','requests','sessions','reviews','hidden') NOT NULL, reason VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, expires_at DATETIME NULL, lifted_at DATETIME NULL, lifted_by INT NULL,
    INDEX idx_restr_user (user_id,type),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS user_warnings (
    warning_id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, admin_id INT NULL, message VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS user_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY, reporter_id INT NOT NULL, reported_id INT NOT NULL, match_id INT NULL,
    reason ENUM('Harassment','Spam','Inappropriate content','No-show','Scam or fraud','Other') NOT NULL, details VARCHAR(1000),
    status ENUM('Open','Resolved','Dismissed') NOT NULL DEFAULT 'Open', admin_note VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, resolved_at DATETIME NULL, resolved_by INT NULL,
    CHECK (reporter_id <> reported_id),
    FOREIGN KEY (reporter_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reported_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (match_id) REFERENCES skill_matches(match_id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (setting_key VARCHAR(50) PRIMARY KEY, setting_value TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("ALTER TABLE notifications MODIFY type ENUM('request_received','request_accepted','request_declined','message','admin') NOT NULL");
  $pdo->exec("INSERT IGNORE INTO site_settings VALUES ('maintenance','0'),('registration','1'),('banner','')");
  // accounts suspended in older versions keep their block as a permanent full restriction
  $pdo->exec("INSERT INTO user_restrictions(user_id,type,reason) SELECT user_id,'full','Suspended before restrictions were introduced.' FROM users
    WHERE status='Suspended' AND user_id NOT IN (SELECT user_id FROM user_restrictions)");
}
function setting($k,$d=''){
  static $s=null; global $pdo;
  if($s===null){ try{ $s=$pdo->query("SELECT setting_key,setting_value FROM site_settings")->fetchAll(PDO::FETCH_KEY_PAIR); }
    catch(PDOException $e){ ensure_schema(); $s=$pdo->query("SELECT setting_key,setting_value FROM site_settings")->fetchAll(PDO::FETCH_KEY_PAIR); } }
  return $s[$k] ?? $d;
}
function set_setting($k,$v){ q("INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[$k,(string)$v]); }
// users.status mirrors whether a full restriction is in force (timed restrictions expire on their own)
function sync_status(){
  $full="EXISTS(SELECT 1 FROM user_restrictions xr WHERE xr.user_id=u.user_id AND xr.type='full' AND ".ACTIVE_R.")";
  q("UPDATE users u SET u.status=IF($full,'Suspended','Active') WHERE u.status<>IF($full,'Suspended','Active')");
}
// active restrictions for any member, keyed by type (permanent first, otherwise the latest expiry)
function restrictions_for($uid){
  $out=[]; foreach(q("SELECT xr.* FROM user_restrictions xr WHERE xr.user_id=? AND ".ACTIVE_R." ORDER BY (xr.expires_at IS NULL) DESC, xr.expires_at DESC",[$uid])->fetchAll() as $r) $out[$r['type']] ??= $r;
  return $out;
}
function my_restrictions(){ static $c=null; if($c===null) $c=me()?restrictions_for(me()):[]; return $c; }
function restricted($type){ return my_restrictions()[$type] ?? null; }
function until_text($r){ return $r['expires_at'] ? 'until '.date('M j, Y g:i A',strtotime($r['expires_at'])) : 'permanently'; }
function restriction_text($r){
  $t=$r['type']==='full' ? 'Your account has been restricted from SkillBridge '.until_text($r).'.' : RESTRICTION_TYPES[$r['type']].' '.until_text($r).' (account restriction).';
  return $t.($r['reason'] ? ' Reason: '.$r['reason'] : '');
}
// stop a restricted action and send the member back with an explanation
function block_if($type,$back){ if($r=restricted($type)){ flash(restriction_text($r)); header('Location: '.$back); exit; } }
// SQL condition: member is not hidden from search
function visible_sql($col){ return "NOT EXISTS(SELECT 1 FROM user_restrictions xr WHERE xr.user_id=$col AND xr.type='hidden' AND ".ACTIVE_R.")"; }
// in-app notice from the administrators
function admin_notify($uid,$msg,$link='notifications.php'){ q("INSERT INTO notifications(user_id,type,message,link) VALUES(?,?,?,?)",[$uid,'admin',cut($msg,255),$link]); }

// ---- run on every request
setting('maintenance');   // makes sure the moderation tables exist
sync_status();
if(role()==='user'){
  $acct=q("SELECT user_id FROM users WHERE user_id=?",[$_SESSION['uid'] ?? 0])->fetch();
  $full=$acct ? restricted('full') : null;
  if(!$acct || $full){   // deleted or fully restricted: signed out immediately, even mid-session
    $_SESSION=[]; session_regenerate_id(true);
    flash($acct ? restriction_text($full) : 'Your account is no longer available.');
    header('Location: '.(basename(dirname($_SERVER['SCRIPT_NAME']))==='admin'?'../':'').'login.php'); exit;
  }
  if(setting('maintenance')==='1'){ http_response_code(503); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Maintenance · SkillBridge</title><link rel="stylesheet" href="assets/style.css"></head>
<body><main><div class="card narrow"><h2>We'll be right back</h2><p class="muted">SkillBridge is down for maintenance. Please try again a little later.</p><a class="btn small ghost" href="logout.php">Log out</a></div></main></body></html>
<?php exit; }
}
