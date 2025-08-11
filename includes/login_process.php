<?php
header('Content-Type: application/json');
require_once '../db.php';
session_start();

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập email và mật khẩu!']);
    exit;
}

$stmt = $conn->prepare('SELECT userID, name, password, role FROM user WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Email không tồn tại!']);
    exit;
}
$stmt->bind_result($userID, $name, $hashed, $role);
$stmt->fetch();
if (!password_verify($password, $hashed)) {
    echo json_encode(['success' => false, 'message' => 'Mật khẩu không đúng!']);
    exit;
}
// Lưu session
$_SESSION['user_id'] = $userID;
$_SESSION['name'] = $name;
$_SESSION['role'] = strtolower($role);
$_SESSION['email'] = $email;
// Thành công
echo json_encode(['success' => true, 'message' => 'Đăng nhập thành công!']);
$stmt->close();
$conn->close(); 