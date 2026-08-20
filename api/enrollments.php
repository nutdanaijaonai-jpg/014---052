<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn   = get_db_connection();

// ---------- GET: รายวิชาที่นักเรียนคนนี้ลงทะเบียนไว้ ----------
if ($method === 'GET') {
    $studentId = $_GET['student_id'] ?? null;
    if (!$studentId) {
        http_response_code(400);
        echo json_encode(['error' => 'missing student_id']);
        $conn->close();
        exit;
    }
    $stmt = $conn->prepare("SELECT course, enrolled_at FROM enrollments WHERE student_id = ? ORDER BY enrolled_at");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($r = $result->fetch_assoc()) {
        $rows[] = $r;
    }
    echo json_encode($rows);
    $stmt->close();
    $conn->close();
    exit;
}

// ---------- POST: ลงทะเบียนวิชาเพิ่ม ----------
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }
    $studentId = $input['student_id'] ?? null;
    $course    = trim($input['course'] ?? '');

    if (!$studentId || $course === '') {
        http_response_code(400);
        echo json_encode(['error' => 'missing student_id or course']);
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare("INSERT IGNORE INTO enrollments (student_id, course) VALUES (?, ?)");
    $stmt->bind_param('is', $studentId, $course);
    $ok = $stmt->execute();
    echo json_encode(['success' => $ok]);
    $stmt->close();
    $conn->close();
    exit;
}

// ---------- DELETE: ยกเลิกการลงทะเบียนวิชา ----------
if ($method === 'DELETE') {
    $studentId = $_GET['student_id'] ?? null;
    $course    = $_GET['course'] ?? null;

    if (!$studentId || !$course) {
        parse_str(file_get_contents('php://input'), $params);
        $studentId = $studentId ?: ($params['student_id'] ?? null);
        $course    = $course ?: ($params['course'] ?? null);
    }
    if (!$studentId || !$course) {
        http_response_code(400);
        echo json_encode(['error' => 'missing student_id or course']);
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM enrollments WHERE student_id = ? AND course = ?");
    $stmt->bind_param('is', $studentId, $course);
    $ok = $stmt->execute();
    echo json_encode(['success' => $ok]);
    $stmt->close();
    $conn->close();
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'method not allowed']);
