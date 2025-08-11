<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "sdlc"; // Đổi tên này thành tên database bạn đã tạo

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}
?>