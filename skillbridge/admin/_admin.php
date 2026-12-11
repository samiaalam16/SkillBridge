<?php
chdir(__DIR__.'/..');
require_once 'config.php';
need_admin();

function admin_log($action, $type, $id=null, $details='') {
    q("INSERT INTO admin_activity_logs(admin_id,action,entity_type,entity_id,details) VALUES(?,?,?,?,?)", [
        $_SESSION['aid'] ?? null, $action, $type, $id, cut((string)$details,500)
    ]);
}
function admin_post_guard() { /* CSRF is checked for every POST in config.php */ }
function admin_redirect($url='index.php', $message=null) {
    if ($message !== null) flash($message);
    header('Location: '.$url); exit;
}
function admin_name() {
    static $n=null; if($n===null) $n=q("SELECT username FROM admins WHERE admin_id=?",[$_SESSION['aid'] ?? 0])->fetchColumn() ?: 'admin';
    return $n;
}
function admin_start($title, $active) {
    // header.php reads $title and $base; they must exist in this scope (the old version lost $base, breaking the CSS)
    $base = '../'; $admin_layout = true;
    require 'includes/header.php';
    $open = (int)q("SELECT COUNT(*) FROM user_reports WHERE status='Open'")->fetchColumn();
    $items = [
      'index.php'=>['Overview','◧'],
      'users.php'=>['Users','👥'],
      'reports.php'=>['Reports','⚑'],
      'restrictions.php'=>['Restrictions','⛔'],
      'catalog.php'=>['Skills & categories','▤'],
      'requests.php'=>['Requests','✉'],
      'matches.php'=>['Matches','⇄'],
      'sessions.php'=>['Sessions','🗓'],
      'reviews.php'=>['Reviews','★'],
      'notifications.php'=>['Notifications','🔔'],
      'announcements.php'=>['Broadcast & settings','📢'],
      'activity.php'=>['Activity log','☰']
    ];
    echo '<div class="admin-shell"><aside class="admin-sidebar"><div class="admin-side-brand"><span class="admin-mark">S</span><span><b>SkillBridge</b><small>Administration</small></span></div><div class="admin-side-label">WORKSPACE</div><nav class="admin-side-nav">';
    foreach($items as $file=>$item){
      $on = $active===$file ? ' active' : '';
      $badge = ($file==='reports.php' && $open) ? '<span class="badge">'.$open.'</span>' : '';
      echo '<a class="admin-side-link'.$on.'" href="'.h($file).'"><span class="admin-side-icon">'.$item[1].'</span><span>'.h($item[0]).'</span>'.$badge.'</a>';
    }
    echo '</nav><div class="admin-side-bottom">';
    if(setting('maintenance')==='1') echo '<p class="admin-maint">Maintenance mode is ON</p>';
    echo '<div class="admin-user-chip"><span class="admin-avatar">A</span><span><b>'.h(admin_name()).'</b><small>Administrator</small></span></div><a class="admin-logout" href="../logout.php">Log out ↗</a></div></aside><section class="admin-content">';
    echo '<div class="admin-mobile-top"><b>SkillBridge Admin</b><a href="../logout.php">Log out</a></div>';
    $f=flash(); if($f) echo '<p class="flash">'.h($f).'</p>';
}
function admin_end() {
    echo '</section></div>';
    require 'includes/footer.php';
}
function admin_page_heading($eyebrow,$heading,$sub='',$actions='') {
    echo '<div class="admin-page-heading"><div><span class="eyebrow">'.h($eyebrow).'</span><h1>'.h($heading).'</h1>'.($sub?'<p>'.h($sub).'</p>':'').'</div>'.($actions?'<div class="admin-actions">'.$actions.'</div>':'').'</div>';
}
function admin_pager($page,$pages,$query=[]) {
    if($pages<2) return;
    echo '<div class="pager">';
    for($i=1;$i<=$pages;$i++){
      $q=http_build_query(array_merge($query,['p'=>$i]));
      echo '<a class="'.($i==$page?'on':'').'" href="?'.h($q).'">'.$i.'</a>';
    }
    echo '</div>';
}
function admin_table_empty($cols,$message='No records found.') {
    echo '<tr><td colspan="'.(int)$cols.'" class="admin-empty-cell">'.h($message).'</td></tr>';
}
// ---- restriction actions shared by several admin pages
const RESTRICT_DURATIONS = ['1'=>'1 hour','24'=>'24 hours','72'=>'3 days','168'=>'7 days','720'=>'30 days','0'=>'Permanent'];
function admin_restrict($uid,$type,$hours,$reason){
    if(!isset(RESTRICTION_TYPES[$type])) return false;
    $hours=(int)$hours; $reason=trim((string)$reason);
    // replace any active restriction of the same type with the new one
    q("UPDATE user_restrictions xr SET lifted_at=NOW(), lifted_by=? WHERE user_id=? AND type=? AND ".ACTIVE_R,[$_SESSION['aid']??null,$uid,$type]);
    q("INSERT INTO user_restrictions(user_id,admin_id,type,reason,expires_at) VALUES(?,?,?,?,".($hours>0?'DATE_ADD(NOW(),INTERVAL ? HOUR)':'NULL').")",
      array_merge([$uid,$_SESSION['aid']??null,$type,$reason?:null], $hours>0?[$hours]:[]));
    sync_status();
    $len = $hours>0 ? 'for '.RESTRICT_DURATIONS[(string)$hours] : 'permanently';
    if($type!=='full') admin_notify($uid,'An administrator restricted your account: '.strtolower(RESTRICTION_TYPES[$type]).' '.$len.'.'.($reason?' Reason: '.$reason:''));
    admin_log($type==='full'?'Restricted member (full)':'Restricted member','user',$uid,RESTRICTION_TYPES[$type].' '.$len.($reason?'. Reason: '.$reason:''));
    return true;
}
function admin_lift($rid){
    $r=q("SELECT xr.* FROM user_restrictions xr WHERE restriction_id=? AND ".ACTIVE_R,[$rid])->fetch();
    if(!$r) return false;
    q("UPDATE user_restrictions SET lifted_at=NOW(), lifted_by=? WHERE restriction_id=?",[$_SESSION['aid']??null,$rid]);
    sync_status();
    admin_notify($r['user_id'],'An administrator lifted a restriction on your account ('.strtolower(RESTRICTION_TYPES[$r['type']]).').');
    admin_log('Lifted restriction','user',$r['user_id'],RESTRICTION_TYPES[$r['type']].' lifted.');
    return $r['user_id'];
}
function admin_lift_all($uid){
    $n=q("UPDATE user_restrictions xr SET lifted_at=NOW(), lifted_by=? WHERE user_id=? AND ".ACTIVE_R,[$_SESSION['aid']??null,$uid])->rowCount();
    sync_status();
    if($n){ admin_notify($uid,'An administrator lifted all restrictions on your account.'); admin_log('Lifted all restrictions','user',$uid,$n.' restriction(s) lifted.'); }
    return $n;
}
// small pill list describing a member's active restrictions
function restriction_pills($uid){
    $o=''; foreach(restrictions_for($uid) as $r) $o.='<span class="admin-badge '.($r['type']==='full'?'bad':'warn').'" title="'.h(until_text($r)).'">'.h($r['type']==='full'?'Restricted':ucfirst($r['type'])).'</span> ';
    return $o ?: '<span class="admin-badge good">Active</span>';
}
