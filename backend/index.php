<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/api_client.php';

$res      = api_request('GET', 'students.php');
$students = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
$fetchErr = $res['ok'] ? '' : 'ไม่สามารถโหลดข้อมูลจาก API ได้ (' . htmlspecialchars($res['error'] ?? 'unknown') . ')';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>รายชื่อผู้สมัคร — ระบบหลังบ้าน</title>
<link href="https://fonts.googleapis.com/css2?family=Kanit:wght@600;700;800&family=Sarabun:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{ --bg:#14171A; --bg-alt:#1B1F23; --surface:#22262B; --surface-2:#2B3036; --border:#383E44; --text:#ECEAE2; --text-mute:#9B9A92; --amber:#F2A900; --rust:#D8552B; }
  *{box-sizing:border-box;}
  body{ margin:0; background:var(--bg); color:var(--text); font-family:'Sarabun',sans-serif; }
  header{ display:flex; align-items:center; justify-content:space-between; padding:20px 28px; border-bottom:1px solid var(--border); background:var(--bg-alt); flex-wrap:wrap; gap:10px; }
  header h1{ font-family:'Kanit',sans-serif; font-size:19px; margin:0; }
  .nav-links{ display:flex; gap:18px; align-items:center; }
  .nav-links a{ color:var(--text-mute); text-decoration:none; font-size:14px; }
  .nav-links a.active{ color:var(--amber); font-weight:600; }
  .nav-links a:hover{ color:var(--amber); }
  main{ padding:28px; max-width:1100px; margin:0 auto; }
  .count{ color:var(--text-mute); font-size:14px; margin-bottom:18px; }
  table{ width:100%; border-collapse:collapse; background:var(--surface); border:1px solid var(--border); border-radius:10px; overflow:hidden; }
  th, td{ padding:12px 14px; border-bottom:1px solid var(--border); text-align:left; font-size:14px; }
  th{ background:var(--surface-2); color:var(--amber); font-weight:600; font-size:13px; text-transform:uppercase; letter-spacing:.4px; }
  tr:last-child td{ border-bottom:none; }
  tr:hover td{ background:rgba(242,169,0,.04); }
  .mono{ font-family:'JetBrains Mono',monospace; font-size:13px; color:var(--text-mute); }
  .badge{ display:inline-block; padding:3px 9px; border-radius:5px; font-size:12px; border:1px solid var(--border); }
  .del-btn{ background:transparent; border:1px solid var(--rust); color:var(--rust); border-radius:6px; padding:6px 12px; font-size:13px; cursor:pointer; }
  .del-btn:hover{ background:rgba(216,85,43,.12); }
  .empty{ color:var(--text-mute); padding:40px; text-align:center; }
  .error-box{ background:rgba(216,85,43,.12); border:1px solid var(--rust); color:var(--rust); padding:14px 18px; border-radius:8px; margin-bottom:20px; font-size:14px; }
</style>
</head>
<body>

<header>
  <h1>รายชื่อผู้สมัครเรียน — แผนกวิชาช่างอุตสาหกรรม</h1>
  <div class="nav-links">
    <a href="dashboard.php">แดชบอร์ด</a>
    <a href="index.php" class="active">รายชื่อผู้สมัคร</a>
    <a href="logout.php">ออกจากระบบ</a>
  </div>
</header>

<main>
  <?php if ($fetchErr): ?>
    <div class="error-box"><?= $fetchErr ?></div>
  <?php endif; ?>

  <div class="count"><?= count($students) ?> ใบสมัครทั้งหมด</div>

  <?php if (empty($students)): ?>
    <div class="empty">ยังไม่มีใบสมัครเข้ามา</div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>ชื่อ-นามสกุล</th>
        <th>ชื่อผู้ใช้</th>
        <th>เบอร์โทร</th>
        <th>อีเมล</th>
        <th>ระดับ</th>
        <th>วิชาที่ลงทะเบียน</th>
        <th>วันที่สมัคร</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($students as $s): ?>
      <tr>
        <td class="mono"><?= (int)$s['id'] ?></td>
        <td><?= htmlspecialchars($s['full_name']) ?></td>
        <td class="mono"><?= htmlspecialchars($s['username'] ?: '-') ?></td>
        <td class="mono"><?= htmlspecialchars($s['phone']) ?></td>
        <td><?= htmlspecialchars($s['email'] ?: '-') ?></td>
        <td><span class="badge"><?= htmlspecialchars($s['level'] ?: '-') ?></span></td>
        <td class="mono"><?= (int)($s['enrolled_count'] ?? 0) ?> วิชา</td>
        <td class="mono"><?= htmlspecialchars($s['created_at']) ?></td>
        <td>
          <form method="POST" action="delete.php" onsubmit="return confirm('ลบใบสมัครนี้?');">
            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button type="submit" class="del-btn">ลบ</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</main>

</body>
</html>
