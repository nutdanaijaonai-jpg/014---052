<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn   = get_db_connection();

// ---------- POST: ใบสมัคร/ข้อมูลติดต่อแบบไม่ผูกบัญชี (ของเดิม, เก็บไว้เผื่อใช้งาน) ----------
// การสมัครสมาชิกเพื่อเข้าสู่ระบบ+เลือกลงทะเบียนวิชา ให้ใช้ register.php แทน
if ($method === 'POST') {
    $raw   = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $full_name   = trim($input['full_name']   ?? '');
    $national_id = trim($input['national_id'] ?? '');
    $phone       = trim($input['phone']       ?? '');
    $email       = trim($input['email']       ?? '');
    $course      = trim($input['course']      ?? '');
    $level       = trim($input['level']       ?? '');
    $address     = trim($input['address']     ?? '');

    if ($full_name === '' || $phone === '' || $course === '') {
        http_response_code(400);
        echo json_encode(['error' => 'กรุณากรอกข้อมูลให้ครบ (ชื่อ-นามสกุล, เบอร์โทร, สาขา)']);
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO students (full_name, national_id, phone, email, course, level, address)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('sssssss', $full_name, $national_id, $phone, $email, $course, $level, $address);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'บันทึกข้อมูลไม่สำเร็จ']);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// ---------- GET: ดึงรายการ หรือรายการเดียว (ไม่ส่ง password_hash กลับ, แนบจำนวนวิชาที่ลงทะเบียน) ----------
if ($method === 'GET') {
    $id = $_GET['id'] ?? null;
    $cols = "s.id, s.full_name, s.national_id, s.phone, s.email, s.course, s.level, s.address,
             s.username, s.created_at,
             (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) AS enrolled_count";

    if ($id) {
        $stmt = $conn->prepare("SELECT $cols FROM students s WHERE s.id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        echo json_encode($result->fetch_assoc());
        $stmt->close();
    } else {
        $result = $conn->query("SELECT $cols FROM students s ORDER BY s.created_at DESC");
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        echo json_encode($rows);
    }
    $conn->close();
    exit;
}

// ---------- DELETE: ลบข้อมูลผู้สมัคร ----------
if ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        parse_str(file_get_contents('php://input'), $params);
        $id = $params['id'] ?? null;
    }
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'missing id']);
        $conn->close();
        exit;
    }
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    echo json_encode(['success' => $ok]);
    $stmt->close();
    $conn->close();
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'method not allowed']);
