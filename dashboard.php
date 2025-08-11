<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'includes/header.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
$role = $_SESSION['role'];
if ($role === 'admin') {
    include 'includes/admin.php';
} elseif ($role === 'instructor') {
    include 'includes/instructor.php';
} else {
    include 'includes/student.php';
} 
include 'includes/footer.php'; 
?>