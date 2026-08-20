<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';

$conn = get_db_connection();

// นับจำนวนจากตาราง enrollments (การลงทะเบียนวิชาจริง) แยกตามระดับของนักเรียนแต่ละคน
$result = $conn->query(
    "SELECT e.course AS course, s.level AS level, COUNT(*) AS total
     FROM enrollments e
     JOIN students s ON s.id = e.student_id
     GROUP BY e.course, s.level"
);

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = [
        'course' => $row['course'],
        'level'  => $row['level'],
        'total'  => (int)$row['total'],
    ];
}

echo json_encode($rows);
$conn->close();
