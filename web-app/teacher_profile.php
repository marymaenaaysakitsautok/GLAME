<?php
/* GLAME Teacher Profile Settings */
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/auth_helpers.php';
if (function_exists('glame_require_role')) { glame_require_role(['teacher']); }
$teacherId = (int)($_SESSION['user_id'] ?? 0);
if ($teacherId < 1) { header('Location: login.php'); exit; }
function tp_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$columns=[];
try { $r=$conn->query("SHOW COLUMNS FROM users"); while($x=$r->fetch_assoc()) $columns[strtolower($x['Field'])]=$x['Field']; }
catch(Throwable $e) { http_response_code(500); exit('Unable to read the users table.'); }
$select=['id']; foreach(['name','email','phone','address','profile_pic'] as $f) if(isset($columns[$f])) $select[]='`'.$columns[$f].'`';
$stmt=$conn->prepare('SELECT '.implode(',',$select).' FROM users WHERE id=? LIMIT 1');
$stmt->bind_param('i',$teacherId); $stmt->execute(); $user=$stmt->get_result()->fetch_assoc(); $stmt->close();
if(!$user) { http_response_code(404); exit('Teacher account was not found.'); }
$name=(string)($user['name']??$_SESSION['user_name']??'Teacher'); $email=(string)($user['email']??$_SESSION['user_email']??'');
$phone=(string)($user['phone']??''); $address=(string)($user['address']??''); $photo=(string)($user['profile_pic']??'');
$success=''; $error='';
if(empty($_SESSION['teacher_profile_csrf'])) $_SESSION['teacher_profile_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['teacher_profile_csrf'];
if($_SERVER['REQUEST_METHOD']==='POST') {
  if(!hash_equals($csrf,(string)($_POST['csrf']??''))) $error='Your session expired. Refresh the page and try again.';
  else {
    $newName=trim((string)($_POST['name']??'')); $newEmail=strtolower(trim((string)($_POST['email']??'')));
    $newPhone=trim((string)($_POST['phone']??'')); $newAddress=trim((string)($_POST['address']??''));
    if($newName==='' || mb_strlen($newName)>150) $error='Enter your name (up to 150 characters).';
    elseif(isset($columns['email']) && ($newEmail==='' || !filter_var($newEmail,FILTER_VALIDATE_EMAIL))) $error='Enter a valid email address.';
    elseif(isset($columns['email'])) {
      $check=$conn->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1'); $check->bind_param('si',$newEmail,$teacherId); $check->execute(); $duplicate=$check->get_result()->fetch_assoc(); $check->close();
      if($duplicate) $error='That email address is already used by another account.';
    }
    if($error==='') {
      $updates=[]; $types=''; $values=[];
      foreach(['name'=>$newName,'email'=>$newEmail,'phone'=>$newPhone,'address'=>$newAddress] as $field=>$value) if(isset($columns[$field])) { $updates[]='`'.$columns[$field].'`=?'; $types.='s'; $values[]=$value; }
      if(isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error']!==UPLOAD_ERR_NO_FILE) {
        $file=$_FILES['profile_photo'];
        if($file['error']!==UPLOAD_ERR_OK) $error='The photo could not be uploaded. Please try again.';
        elseif($file['size']>5*1024*1024) $error='Choose a photo smaller than 5 MB.';
        elseif(!isset($columns['profile_pic'])) $error='Your users table does not have a profile_pic field.';
        else {
          $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
          $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
          if(!$ext) $error='Use a JPG, PNG, or WEBP image.';
          else {
            $dir=__DIR__.'/uploads/teacher_profiles'; if(!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) $error='Could not create the teacher photo folder.';
            else { $filename='teacher_'.$teacherId.'_'.bin2hex(random_bytes(8)).'.'.$ext; if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$filename)) $error='Could not save the uploaded photo.'; else { $photo='uploads/teacher_profiles/'.$filename; $updates[]='`'.$columns['profile_pic'].'`=?'; $types.='s'; $values[]=$photo; } }
          }
        }
      }
      if($error==='') {
        if(!$updates) $error='No editable profile fields are available in the users table.';
        else { $types.='i'; $values[]=$teacherId; $sql='UPDATE users SET '.implode(',',$updates).' WHERE id=? LIMIT 1'; $save=$conn->prepare($sql); $save->bind_param($types,...$values); if($save->execute()) { $success='Your teacher profile has been updated.'; $name=$newName; $email=$newEmail; $phone=$newPhone; $address=$newAddress; $_SESSION['user_name']=$name; $_SESSION['name']=$name; if($email!=='') $_SESSION['user_email']=$email; $_SESSION['teacher_profile_csrf']=bin2hex(random_bytes(32)); $csrf=$_SESSION['teacher_profile_csrf']; } else $error='Unable to save your profile. Please try again.'; $save->close(); }
      }
    }
  }
}
$initial=strtoupper(mb_substr(trim($name),0,1));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Profile | GLAME Teacher Workspace</title>
<style>
:root{--navy:#102b49;--navy2:#173b63;--blue:#0878d1;--blue2:#eaf3fc;--bg:#f2f6fa;--surface:#fff;--text:#19324d;--muted:#647b91;--line:#dce6ef;--green:#16856f;--shadow:0 12px 34px rgba(16,43,73,.07)}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--bg);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;color:var(--text)}a{color:inherit;text-decoration:none}.shell{min-height:100vh}.sidebar{position:fixed;inset:0 auto 0 0;width:255px;padding:25px 17px;background:linear-gradient(180deg,var(--navy),var(--navy2));color:#fff;display:flex;flex-direction:column;z-index:20}.brand{display:flex;align-items:center;gap:11px;padding:4px 10px 29px}.brand-mark{width:39px;height:39px;border-radius:12px;background:rgba(255,255,255,.14);display:grid;place-items:center;font-size:19px;font-weight:900}.brand strong{font-size:19px;letter-spacing:.6px}.brand small{display:block;color:#a9bfd2;font-size:10px;letter-spacing:1.3px;margin-top:3px}.nav-caption{font-size:10px;font-weight:800;letter-spacing:1.4px;color:#9fb5c9;padding:10px 12px}.nav{display:grid;gap:5px}.nav a{display:flex;align-items:center;gap:12px;padding:12px 13px;border-radius:11px;color:#dce8f2;font-size:13px;font-weight:650;transition:.18s}.nav a .ico{width:21px;text-align:center;font-size:16px;color:#b7cadb}.nav a:hover,.nav a.active{background:rgba(255,255,255,.13);color:#fff}.nav a.active{box-shadow:inset 3px 0 #7fc4ff}.side-bottom{margin-top:auto;border-top:1px solid rgba(255,255,255,.13);padding:17px 8px 2px;display:flex;align-items:center;gap:10px}.side-avatar{width:37px;height:37px;border-radius:50%;background:#d8e9f8;color:var(--navy);display:grid;place-items:center;font-weight:850;overflow:hidden}.side-avatar img{width:100%;height:100%;object-fit:cover}.side-user{min-width:0}.side-user strong{display:block;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.side-user small{display:block;color:#a9bfd2;font-size:10px;margin-top:3px}.main{margin-left:255px;min-height:100vh}.topbar{height:76px;background:rgba(255,255,255,.96);border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 34px;position:sticky;top:0;z-index:10;backdrop-filter:blur(12px)}.top-left{display:flex;align-items:center;gap:13px}.top-icon{width:38px;height:38px;border-radius:11px;background:var(--blue2);color:var(--blue);display:grid;place-items:center;font-size:17px}.top-title{font-size:14px;font-weight:800;color:var(--navy)}.top-subtitle{font-size:11px;color:var(--muted);margin-top:3px}.back-link{padding:10px 14px;border:1px solid var(--line);border-radius:10px;color:#35536d;font-size:12px;font-weight:750;background:#fff}.back-link:hover{border-color:#9fc8e8;background:#f8fbfe}.content{max-width:1250px;padding:31px 34px 48px;margin:0 auto}.breadcrumb{font-size:11px;color:#8293a4;margin-bottom:17px}.breadcrumb a{color:#52718d}.page-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:24px}.eyebrow{font-size:10px;font-weight:850;letter-spacing:1.5px;color:var(--blue);text-transform:uppercase;margin-bottom:8px}.page-heading h1{font-size:28px;letter-spacing:-.7px;color:var(--navy);margin:0;font-weight:850}.page-heading p{font-size:13px;color:var(--muted);margin:8px 0 0}.secure-note{display:flex;align-items:center;gap:8px;color:#54728b;background:#fff;border:1px solid var(--line);border-radius:30px;padding:9px 13px;font-size:11px;font-weight:700;white-space:nowrap}.secure-dot{width:7px;height:7px;border-radius:50%;background:#27a27a}.grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(270px,.8fr);gap:20px;align-items:start}.panel{background:var(--surface);border:1px solid var(--line);border-radius:17px;box-shadow:var(--shadow);overflow:hidden}.panel-head{padding:21px 24px 18px;border-bottom:1px solid #edf1f5}.panel-head h2{font-size:15px;color:var(--navy);margin:0;font-weight:800}.panel-head p{font-size:11px;color:var(--muted);margin:6px 0 0}.panel-body{padding:23px 24px}.identity{display:flex;align-items:center;gap:18px;padding:19px;background:linear-gradient(120deg,#f4f8fd,#f8fbff);border:1px solid #e4edf5;border-radius:14px;margin-bottom:24px}.avatar-wrap{position:relative;flex:0 0 82px}.avatar{width:82px;height:82px;border-radius:50%;overflow:hidden;background:#dcebf8;color:#176ba9;display:grid;place-items:center;font-size:29px;font-weight:850;border:4px solid #fff;box-shadow:0 3px 12px rgba(16,43,73,.12)}.avatar img{width:100%;height:100%;object-fit:cover}.identity-copy{min-width:0;flex:1}.identity-copy strong{display:block;font-size:16px;color:var(--navy);overflow-wrap:anywhere}.identity-copy span{display:block;color:var(--muted);font-size:11px;margin-top:5px}.upload-button{display:inline-flex;align-items:center;gap:7px;margin-top:11px;padding:8px 11px;border-radius:9px;background:#fff;border:1px solid #d8e5f0;color:#24618e;font-size:11px;font-weight:800;cursor:pointer}.upload-button:hover{background:#edf6fd;border-color:#b8d7ee}.upload-help{font-size:10px;color:#8293a4;margin-top:7px}.file-input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}.fields-title{font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#71869a;font-weight:850;margin:0 0 14px}.fields{display:grid;grid-template-columns:1fr 1fr;gap:17px 16px}.field{min-width:0}.field.full{grid-column:1/-1}.field label{display:block;font-size:11px;font-weight:800;color:#354f68;margin-bottom:7px}.field input,.field textarea{display:block;width:100%;min-height:44px;border:1px solid #d8e3ed;border-radius:10px;padding:11px 13px;font:inherit;font-size:12px;color:var(--text);background:#fff;transition:border .18s,box-shadow .18s}.field input:focus,.field textarea:focus{outline:0;border-color:#75aee0;box-shadow:0 0 0 3px rgba(8,120,209,.11)}.field textarea{min-height:85px;resize:vertical}.field input::placeholder{color:#a3b0bc}.field-hint{font-size:10px;color:#8a9aaa;margin-top:6px}.form-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;border-top:1px solid #edf1f5;margin-top:24px;padding-top:19px}.save-hint{font-size:10px;color:#8192a2;line-height:1.5}.actions{display:flex;gap:9px}.btn{min-height:40px;padding:0 16px;border-radius:10px;border:0;font-size:11px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}.btn-muted{background:#f0f4f7;color:#526b80}.btn-primary{background:var(--blue);color:#fff;box-shadow:0 5px 13px rgba(8,120,209,.2)}.btn-primary:hover{background:#066bbd}.side-panel{display:grid;gap:16px}.info-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:20px;box-shadow:var(--shadow)}.info-icon{width:38px;height:38px;border-radius:11px;background:#eaf3fc;color:var(--blue);display:grid;place-items:center;font-size:17px;margin-bottom:14px}.info-card h3{font-size:13px;color:var(--navy);margin:0 0 7px}.info-card p{font-size:11px;line-height:1.65;color:var(--muted);margin:0}.tips{display:grid;gap:12px;margin-top:16px}.tip{display:flex;gap:10px;align-items:flex-start;font-size:11px;color:#5e7488;line-height:1.5}.tip b{width:21px;height:21px;flex:0 0 21px;border-radius:7px;background:#edf5fb;color:#2877ae;display:grid;place-items:center;font-size:10px}.alert{display:flex;gap:10px;align-items:flex-start;padding:13px 15px;border-radius:11px;font-size:12px;margin:0 0 18px;border:1px solid transparent}.ok{background:#eaf8f2;color:#176746;border-color:#ccebdd}.err{background:#fff1f0;color:#a12d28;border-color:#f3d5d2}.mobile-menu{display:none}
@media(max-width:1000px){.grid{grid-template-columns:minmax(0,1fr)}.side-panel{grid-template-columns:1fr 1fr}.content{padding:26px 22px 40px}}
@media(max-width:760px){.sidebar{width:min(290px,86vw);transform:translateX(-105%);transition:transform .22s ease;box-shadow:10px 0 30px rgba(0,0,0,.16)}.sidebar.open{transform:translateX(0)}.main{margin-left:0}.topbar{height:66px;padding:0 15px}.top-subtitle{display:none}.mobile-menu{display:grid;place-items:center;width:37px;height:37px;border:0;border-radius:10px;background:var(--navy);color:#fff;font-size:17px}.top-left{gap:10px}.back-link{font-size:10px;padding:9px 10px}.content{padding:22px 14px 35px}.page-heading{align-items:flex-start;flex-direction:column;gap:12px}.page-heading h1{font-size:25px}.panel-head{padding:18px}.panel-body{padding:17px}.identity{padding:14px;gap:13px}.avatar-wrap,.avatar{width:68px;height:68px;flex-basis:68px}.avatar{font-size:24px}.fields{grid-template-columns:1fr}.field.full{grid-column:auto}.side-panel{grid-template-columns:1fr}.form-footer{align-items:flex-start;flex-direction:column}.actions{width:100%}.actions .btn{flex:1}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition:none!important}}
</style>
</head>
<body>
<div class="shell">
<main class="main">
<header class="topbar"><div class="top-left"><div class="top-icon">⚙</div><div><div class="top-title">Account Settings</div><div class="top-subtitle">Manage your teacher profile and personal information</div></div></div><a class="back-link" href="teacher.php">← Back to Dashboard</a></header>
<section class="content">
  <div class="breadcrumb"><a href="teacher.php">Teacher Workspace</a> &nbsp;›&nbsp; Profile Settings</div>
  <div class="page-heading"><div><div class="eyebrow">Your account</div><h1>My Profile</h1><p>Keep your teacher details and profile photo up to date.</p></div><div class="secure-note"><span class="secure-dot"></span> Private teacher information</div></div>
  <?php if($success):?><div class="alert ok"><strong>✓</strong><span><?=tp_h($success)?></span></div><?php endif;?>
  <?php if($error):?><div class="alert err"><strong>!</strong><span><?=tp_h($error)?></span></div><?php endif;?>
  <div class="grid">
    <form class="panel" method="post" enctype="multipart/form-data">
      <div class="panel-head"><h2>Personal information</h2><p>These details identify you throughout the GLAME teacher workspace.</p></div>
      <div class="panel-body">
        <div class="identity">
          <div class="avatar-wrap"><div class="avatar" id="avatarPreview"><?php if($photo):?><img src="<?=tp_h($photo)?>" alt="Teacher profile photo"><?php else:?><?=tp_h($initial)?><?php endif;?></div></div>
          <div class="identity-copy"><strong><?=tp_h($name)?></strong><span>Teacher profile photo</span><label class="upload-button" for="profilePhoto">↑ &nbsp;Upload new photo</label><input class="file-input" id="profilePhoto" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"><div class="upload-help" id="fileHelp">JPG, PNG or WEBP · Maximum file size 5 MB</div></div>
        </div>
        <input type="hidden" name="csrf" value="<?=tp_h($csrf)?>">
        <div class="fields-title">Contact details</div>
        <div class="fields">
          <div class="field"><label for="name">Full name</label><input id="name" name="name" maxlength="150" required value="<?=tp_h($name)?>" placeholder="Enter your full name"></div>
          <?php if(isset($columns['email'])):?><div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" required value="<?=tp_h($email)?>" placeholder="name@example.com"></div><?php endif;?>
          <?php if(isset($columns['phone'])):?><div class="field"><label for="phone">Phone number</label><input id="phone" name="phone" value="<?=tp_h($phone)?>" placeholder="Enter your phone number"></div><?php endif;?>
          <?php if(isset($columns['address'])):?><div class="field"><label for="address">Address</label><input id="address" name="address" value="<?=tp_h($address)?>" placeholder="Enter your address"></div><?php endif;?>
        </div>
        <div class="form-footer"><div class="save-hint">Your changes will be saved to your teacher account.<br>Photo uploads are limited to 5 MB.</div><div class="actions"><a class="btn btn-muted" href="teacher.php">Cancel</a><button class="btn btn-primary" type="submit">Save changes&nbsp; ✓</button></div></div>
      </div>
    </form>
    <aside class="side-panel">
      <div class="info-card"><div class="info-icon">♙</div><h3>Profile visibility</h3><p>Your name and profile photo help identify your teacher account across the GLAME workspace.</p><div class="tips"><div class="tip"><b>1</b><span>Use a clear, recent profile photo so your account is easy to recognize.</span></div><div class="tip"><b>2</b><span>Keep your email address current for account-related communication.</span></div><div class="tip"><b>3</b><span>Review your details before selecting Save changes.</span></div></div></div>
      <div class="info-card"><div class="info-icon">▣</div><h3>Photo requirements</h3><p>Choose a JPG, PNG, or WEBP image. The maximum accepted file size is 5 MB. Your photo will be cropped to fit the circular profile display.</p></div>
    </aside>
  </div>
</section>
</main>
</div>
<script>
(function(){const input=document.getElementById('profilePhoto');const preview=document.getElementById('avatarPreview');const help=document.getElementById('fileHelp');if(!input||!preview)return;input.addEventListener('change',function(){const file=this.files&&this.files[0];if(!file)return;if(!['image/jpeg','image/png','image/webp'].includes(file.type)){this.value='';help.textContent='Please choose a JPG, PNG, or WEBP image.';return;}if(file.size>5*1024*1024){this.value='';help.textContent='That image is larger than 5 MB. Choose a smaller photo.';return;}const reader=new FileReader();reader.onload=function(e){preview.innerHTML='';const img=document.createElement('img');img.src=e.target.result;img.alt='New profile photo preview';preview.appendChild(img);};reader.readAsDataURL(file);help.textContent=file.name+' · Ready to upload';});})();
</script>
</body></html>
