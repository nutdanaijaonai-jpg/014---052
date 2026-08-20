<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/api_client.php';

// รายวิชาที่เปิดสอน (ให้ตรงกับฝั่ง frontend) — กำหนดไว้ล่วงหน้าเพื่อให้แสดงครบแม้ยังไม่มีคนสมัคร
$courseDefs = [
    'ช่างยนต์'       => 'MEC-101',
    'ไฟฟ้ากำลัง'     => 'ELE-102',
    'เชื่อมโลหะ'      => 'WLD-103',
    'เมคคาทรอนิกส์'  => 'MCT-104',
];

$res      = api_request('GET', 'stats.php');
$rawStats = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
$fetchErr = $res['ok'] ? '' : 'ไม่สามารถโหลดสถิติจาก API ได้ (' . htmlspecialchars($res['error'] ?? 'unknown') . ')';

// รวมข้อมูลตามสาขา แยกระดับ ปวช./ปวส.
$data = [];
foreach ($courseDefs as $name => $code) {
    $data[$name] = ['code' => $code, 'ปวช.' => 0, 'ปวส.' => 0, 'total' => 0];
}
foreach ($rawStats as $row) {
    $course = $row['course'] ?? '';
    $level  = $row['level']  ?? '';
    $total  = (int)($row['total'] ?? 0);
    if (!isset($data[$course])) {
        // เผื่อมีสาขาที่ไม่ได้อยู่ใน $courseDefs (ข้อมูลเก่า/พิมพ์ต่างกัน)
        $data[$course] = ['code' => '-', 'ปวช.' => 0, 'ปวส.' => 0, 'total' => 0];
    }
    if ($level === 'ปวช.' || $level === 'ปวส.') {
        $data[$course][$level] += $total;
    }
    $data[$course]['total'] += $total;
}

$grandTotal = array_sum(array_column($data, 'total'));
$maxTotal   = max(1, max(array_column($data, 'total')));
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — ระบบหลังบ้าน</title>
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

  .summary-row{ display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-bottom:32px; }
  @media (max-width:700px){ .summary-row{grid-template-columns:1fr;} }
  .summary-card{ background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:20px 22px; }
  .summary-card .num{ font-family:'JetBrains Mono',monospace; font-size:32px; color:var(--amber); }
  .summary-card .label{ color:var(--text-mute); font-size:13.5px; margin-top:4px; }

  .chart-card{ background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:32px 28px 24px; }
  .chart-card h2{ font-family:'Kanit',sans-serif; font-size:17px; margin:0 0 6px; }
  .chart-card .sub{ color:var(--text-mute); font-size:13.5px; margin-bottom:30px; }

  .legend{ display:flex; gap:20px; margin-bottom:24px; font-size:13px; color:var(--text-mute); }
  .legend span{ display:inline-flex; align-items:center; gap:6px; }
  .legend i{ width:10px; height:10px; border-radius:2px; display:inline-block; }
  .i-pwc{ background:var(--amber); }
  .i-pws{ background:var(--rust); }

  .chart-3d-wrap{ perspective:1100px; padding-bottom:6px; }
  .chart-3d{
    transform: rotateX(8deg);
    transform-style: preserve-3d;
    display:flex; align-items:flex-end; gap:34px;
    height:260px;
    padding:0 6px 14px;
    border-bottom:2px solid var(--border);
  }
  .bar-col{ display:flex; flex-direction:column; align-items:center; justify-content:flex-end; gap:0; flex:1; height:100%; position:relative; }
  .bar-value{
    font-family:'JetBrains Mono',monospace; font-size:13px; color:var(--text); margin-bottom:8px;
  }
  .bar-stack{
    width:100%; max-width:64px; display:flex; flex-direction:column-reverse;
    border-radius:6px 6px 2px 2px; overflow:hidden;
    box-shadow: 5px 8px 0 rgba(0,0,0,.35);
    transition: transform .15s ease, box-shadow .15s ease;
  }
  .bar-stack:hover{ transform: translateZ(16px) scale(1.04); box-shadow: 7px 10px 0 rgba(0,0,0,.4); }
  .seg-pwc{ background:linear-gradient(180deg, #F7BC33, var(--amber)); }
  .seg-pws{ background:linear-gradient(180deg, #E06B44, var(--rust)); }
  .bar-empty{ width:100%; max-width:64px; height:4px; border-radius:2px; background:var(--surface-2); }
  .bar-label{ margin-top:12px; font-size:13.5px; color:var(--text); text-align:center; font-weight:600; }
  .bar-code{ font-size:11.5px; color:var(--text-mute); font-family:'JetBrains Mono',monospace; }

  .error-box{ background:rgba(216,85,43,.12); border:1px solid var(--rust); color:var(--rust); padding:14px 18px; border-radius:8px; margin-bottom:20px; font-size:14px; }
</style>
</head>
<body>

<header>
  <h1>Dashboard — แผนกวิชาช่างอุตสาหกรรม</h1>
  <div class="nav-links">
    <a href="dashboard.php" class="active">แดชบอร์ด</a>
    <a href="index.php">รายชื่อผู้สมัคร</a>
    <a href="logout.php">ออกจากระบบ</a>
  </div>
</header>

<main>
  <?php if ($fetchErr): ?>
    <div class="error-box"><?= $fetchErr ?></div>
  <?php endif; ?>

  <div class="summary-row">
    <div class="summary-card">
      <div class="num"><?= $grandTotal ?></div>
      <div class="label">ผู้สมัครทั้งหมด</div>
    </div>
    <div class="summary-card">
      <div class="num"><?= count($courseDefs) ?></div>
      <div class="label">สาขาที่เปิดรับ</div>
    </div>
    <div class="summary-card">
      <?php
        $topCourse = '-'; $topVal = -1;
        foreach ($data as $name => $d) {
            if ($d['total'] > $topVal) { $topVal = $d['total']; $topCourse = $name; }
        }
      ?>
      <div class="num" style="font-size:22px;"><?= htmlspecialchars($topCourse) ?></div>
      <div class="label">สาขายอดนิยม (<?= max(0,$topVal) ?> คน)</div>
    </div>
  </div>

  <div class="chart-card">
    <h2>จำนวนผู้สมัครต่อสาขา</h2>
    <div class="sub">แยกตามระดับ ปวช. / ปวส.</div>

    <div class="legend">
      <span><i class="i-pwc"></i> ปวช.</span>
      <span><i class="i-pws"></i> ปวส.</span>
    </div>

    <div class="chart-3d-wrap">
      <div class="chart-3d">
        <?php foreach ($data as $name => $d): ?>
          <?php
            $heightPct = $d['total'] > 0 ? max(8, round(($d['total'] / $maxTotal) * 100)) : 0;
            $pwcRatio  = $d['total'] > 0 ? round(($d['ปวช.'] / max(1,$d['total'])) * 100) : 0;
            $pwsRatio  = 100 - $pwcRatio;
          ?>
          <div class="bar-col">
            <div class="bar-value"><?= $d['total'] ?></div>
            <?php if ($d['total'] > 0): ?>
              <div class="bar-stack" style="height:<?= $heightPct ?>%;">
                <div class="seg-pwc" style="height:<?= $pwcRatio ?>%;" title="ปวช. <?= $d['ปวช.'] ?> คน"></div>
                <div class="seg-pws" style="height:<?= $pwsRatio ?>%;" title="ปวส. <?= $d['ปวส.'] ?> คน"></div>
              </div>
            <?php else: ?>
              <div class="bar-empty"></div>
            <?php endif; ?>
            <div class="bar-label"><?= htmlspecialchars($name) ?></div>
            <div class="bar-code"><?= htmlspecialchars($d['code']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</main>

</body>
</html>
