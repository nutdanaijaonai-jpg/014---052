<?php
session_start();
if (!empty($_SESSION['logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');

    $adminUser = getenv('ADMIN_USER') ?: 'admin';
    $adminPass = getenv('ADMIN_PASS') ?: 'admin123';

    if ($u === $adminUser && $p === $adminPass) {
        $_SESSION['logged_in'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>เข้าสู่ระบบ — ระบบหลังบ้าน</title>
<link href="https://fonts.googleapis.com/css2?family=Kanit:wght@600;700;800&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root{ --bg:#14171A; --surface:#22262B; --border:#383E44; --text:#ECEAE2; --text-mute:#9B9A92; --amber:#F2A900; --rust:#D8552B; }
  *{box-sizing:border-box;}
  body{ margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:var(--bg); color:var(--text); font-family:'Sarabun',sans-serif; }
  .card{ width:100%; max-width:360px; background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:32px; perspective:800px; transition:transform .15s ease; }
  h1{ font-family:'Kanit',sans-serif; font-size:22px; margin:0 0 6px; }
  p.sub{ color:var(--text-mute); font-size:14px; margin:0 0 22px; }
  label{ font-size:14px; font-weight:600; display:block; margin-bottom:6px; }
  input{ width:100%; background:#1B1F23; border:1px solid var(--border); border-radius:8px; padding:11px 13px; color:var(--text); font-size:15px; margin-bottom:16px; }
  input:focus{ outline:none; border-color:var(--amber); }
  button{ width:100%; padding:12px; border:none; border-radius:8px; background:var(--amber); color:#1B1300; font-weight:700; font-size:15px; cursor:pointer; }
  .error{ background:rgba(216,85,43,.12); border:1px solid var(--rust); color:var(--rust); padding:10px 14px; border-radius:8px; font-size:13.5px; margin-bottom:16px; }
</style>
</head>
<body>
  <div class="card" id="card">
    <h1>ระบบหลังบ้าน</h1>
    <p class="sub">แผนกวิชาช่างอุตสาหกรรม — สำหรับเจ้าหน้าที่</p>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" action="login.php">
      <label>ชื่อผู้ใช้</label>
      <input type="text" name="username" required autofocus>
      <label>รหัสผ่าน</label>
      <input type="password" name="password" required>
      <button type="submit">เข้าสู่ระบบ</button>
    </form>
  </div>
  <script>
    var card = document.getElementById('card');
    card.addEventListener('mousemove', function(e){
      var r = card.getBoundingClientRect();
      var rx = -((e.clientY - r.top - r.height/2) / r.height) * 4;
      var ry = ((e.clientX - r.left - r.width/2) / r.width) * 4;
      card.style.transform = 'rotateX(' + rx + 'deg) rotateY(' + ry + 'deg)';
    });
    card.addEventListener('mouseleave', function(){ card.style.transform = 'rotateX(0) rotateY(0)'; });
  </script>
</body>
</html>
