<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$full_name   = trim($input['full_name']   ?? '');
$username    = trim($input['username']    ?? '');
$password    = (string)($input['password'] ?? '');
$national_id = trim($input['national_id'] ?? '');
$phone       = trim($input['phone']       ?? '');
$email       = trim($input['email']       ?? '');
$level       = trim($input['level']       ?? '');
$address     = trim($input['address']     ?? '');

if ($full_name === '' || $username === '' || $password === '' || $phone === '' || $level === '') {
    http_response_code(400);
    echo json_encode(['error' => 'กรุณากรอกข้อมูลที่จำเป็นให้ครบ (ชื่อ-นามสกุล, ชื่อผู้ใช้, รหัสผ่าน, เบอร์โทร, ระดับ)']);
    exit;
}
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร']);
    exit;
}

$conn = get_db_connection();

$check = $conn->prepare("SELECT id FROM students WHERE username = ?");
$check->bind_param('s', $username);
$check->execute();
$exists = $check->get_result()->fetch_assoc();
$check->close();

if ($exists) {
    http_response_code(409);
    echo json_encode(['error' => 'ชื่อผู้ใช้นี้มีคนใช้แล้ว กรุณาเลือกชื่ออื่น']);
    $conn->close();
    exit;
}

$hash   = password_hash($password, PASSWORD_DEFAULT);
$course = ''; // การเลือกวิชาทำแยกทีหลังผ่านหน้าลงทะเบียน ไม่ผูกกับตอนสมัครสมาชิกแล้ว

$stmt = $conn->prepare(
    "INSERT INTO students (full_name, username, password_hash, national_id, phone, email, course, level, address)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param('sssssssss', $full_name, $username, $hash, $national_id, $phone, $email, $course, $level, $address);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'สมัครสมาชิกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง']);
}
$stmt->close();
$conn->close();
