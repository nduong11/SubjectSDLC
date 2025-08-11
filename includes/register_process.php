<?php
header('Content-Type: application/json');
require_once '../db.php';

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if ($name === '' || $email === '' || $password === '' || $role === '') {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin!']);
    exit;
}

// Kiểm tra email đã tồn tại chưa
$stmt = $conn->prepare('SELECT userID FROM user WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email đã tồn tại!']);
    exit;
}
$stmt->close();

// Mã hóa mật khẩu
$hashed = password_hash($password, PASSWORD_DEFAULT);

// Thêm user mới
$stmt = $conn->prepare('INSERT INTO user (email, name, password, role) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssss', $email, $name, $hashed, $role);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Đăng ký thành công!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi đăng ký. Vui lòng thử lại!']);
}
$stmt->close();
$conn->close(); 