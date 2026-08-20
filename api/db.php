<?php
// เชื่อมต่อ MySQL พร้อม retry เผื่อ mysql container ยังไม่พร้อมตอน api เริ่มทำงาน
// และรัน migration แบบ idempotent ทุกครั้งที่เชื่อมต่อ เพื่อให้ DB เก่าที่รันอยู่แล้วอัปเดตสคีมาอัตโนมัติ
function get_db_connection() {
    $host = getenv('DB_HOST') ?: 'mysql';
    $db   = getenv('DB_NAME') ?: 'department';
    $user = getenv('DB_USER') ?: 'admin';
    $pass = getenv('DB_PASS') ?: 'admin123';

    $attempts = 0;
    while ($attempts < 15) {
        $conn = @new mysqli($host, $user, $pass, $db);
        if (!$conn->connect_errno) {
            $conn->set_charset('utf8mb4');
            ensure_schema($conn);
            return $conn;
        }
        $attempts++;
        sleep(2);
    }

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้']);
    exit;
}

// เพิ่มคอลัมน์/ตารางที่จำเป็นสำหรับระบบสมาชิก+ลงทะเบียนวิชา ถ้ายังไม่มี
// ใช้ SHOW COLUMNS เช็คก่อน เพื่อให้รันซ้ำได้เรื่อยๆ โดยไม่ error แม้ DB จะสร้างมาก่อนที่ฟีเจอร์นี้จะถูกเพิ่ม
function ensure_schema($conn) {
    $existing = [];
    $res = $conn->query("SHOW COLUMNS FROM students");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $existing[] = $row['Field'];
        }
    }

    if (!in_array('username', $existing, true)) {
        $conn->query("ALTER TABLE students ADD COLUMN username VARCHAR(100) NULL UNIQUE AFTER full_name");
    }
    if (!in_array('password_hash', $existing, true)) {
        $conn->query("ALTER TABLE students ADD COLUMN password_hash VARCHAR(255) NULL AFTER username");
    }

    $conn->query(
        "CREATE TABLE IF NOT EXISTS enrollments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            course VARCHAR(100) NOT NULL,
            enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_student_course (student_id, course),
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}
