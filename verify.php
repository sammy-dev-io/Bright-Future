<?php
require 'config.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed");
}

$token = $_GET['token'] ?? '';
if ($token === '') {
    die("Invalid verification link");
}

/* 1. Get pending user */
$user_stmt = $conn->prepare(
    "SELECT id FROM users 
     WHERE verification_token = ? 
     AND status = 'pending'"
);
$user_stmt->bind_param("s", $token);
$user_stmt->execute();
$user_result = $user_stmt->get_result();

if ($user_result->num_rows !== 1) {
    die("Invalid or expired verification link");
}

$user = $user_result->fetch_assoc();
$user_id = $user['id'];

/* 2. Activate user */
$activate = $conn->prepare(
    "UPDATE users 
     SET status = 'active',
         email_verified = 1,
         verification_token = NULL
     WHERE id = ?"
);
$activate->bind_param("i", $user_id);
$activate->execute();

/* 3. Fetch application data */
$app_stmt = $conn->prepare(
    "SELECT first_name, last_name, gender, class_level, date_of_birth
     FROM admission_applications
     WHERE user_id = ?"
);
$app_stmt->bind_param("i", $user_id);
$app_stmt->execute();
$app_data = $app_stmt->get_result()->fetch_assoc();

if (!$app_data) {
    die("Application data not found");
}

/* 4. Insert into students */
$student_stmt = $conn->prepare(
    "INSERT INTO students
     (user_id, first_name, last_name, gender, class_level, date_of_birth)
     VALUES (?, ?, ?, ?, ?, ?)"
);
$student_stmt->bind_param(
    "isssss",
    $user_id,
    $app_data['first_name'],
    $app_data['last_name'],
    $app_data['gender'],
    $app_data['class_level'],
    $app_data['date_of_birth']
);
$student_stmt->execute();

/* 5. Generate admission number */
$student_id = $student_stmt->insert_id;
$admission_number = "ADM" . str_pad($student_id, 5, "0", STR_PAD_LEFT);

$adm_stmt = $conn->prepare(
    "UPDATE students 
     SET admission_number = ?
     WHERE id = ?"
);
$adm_stmt->bind_param("si", $admission_number, $student_id);
$adm_stmt->execute();

/* 6. Clean up staging data */
$delete_app = $conn->prepare(
    "DELETE FROM admission_applications WHERE user_id = ?"
);
$delete_app->bind_param("i", $user_id);
$delete_app->execute();

echo "Email verified successfully. You can now Log in.";

$conn->close();

?>