<?php
header('Content-Type: application/json');
session_start(); // for future session handling

// Read raw JSON data from fetch
$input = json_decode(file_get_contents("php://input"), true);

$login_id = $input['login_id'] ?? '';
$password = $input['password'] ?? '';
$role = $input['role'] ?? '';

if (!$login_id || !$password || !$role) {
    echo json_encode([
        "status" => "error",
        "message" => "All fields are required"
    ]);
    exit;
}

// Connect to database
require 'config.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]);
    exit;
}

//check if user exists
$stmt = $conn->prepare("SELECT id, login_id, password_hash, role, status FROM users WHERE login_id = ? AND role = ?");
$stmt->bind_param("ss", $login_id, $role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid login ID or role"
    ]);
    exit;
}

$user = $result->fetch_assoc();

//verify password
if (!password_verify($password, $user['password_hash'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Incorrect password"
    ]);
    exit;
}

//check account status
if ($user['status'] !== "active") {
    echo json_encode([
        "status" => "error",
        "message" => "Your account is not active yet. Wait for admin approval."
    ]);
    exit;
}
//success
$_SESSION['user_id'] = $user['id'];
$_SESSION['role'] = $user['role'];

$redirect = ($user['role'] === 'student') ? 'student_dashboard.php' : 'staff_dashboard.php';

echo json_encode([
    "status" => "success",
    "redirect" => $redirect
]);

$conn->close();
?>

