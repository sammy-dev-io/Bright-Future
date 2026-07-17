
<?php
require 'config.php'; // add this at the very top, before anything else

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// connect to database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn-> connect_error){
    die("Database connection failed");
}
 //colect form data
 $full_name = $_POST["fullname"] ?? "";
 $name_parts = explode(" ", trim($full_name));
 $last_name = $name_parts[0] ?? "";
 if (count($name_parts)>1){
    $first_name = implode (" ", array_slice($name_parts, 1));
 } else {
      $first_name = "";
 }
 $email = $_POST["Email"] ?? "";
 $gender = $_POST["gender"] ?? "";
 $class_id = $_POST["program"] ?? "";
 $DOB = $_POST ["DOB"] ?? "";

 //Basic server-side check
 if ($email ==="" || $full_name === ""){
    die ("Required Fields missing");
 }

$check_sql = "SELECT id FROM users WHERE email = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $email);
$check_stmt->execute();
$check_stmt->store_result();

if ($check_stmt->num_rows > 0) {
    die("This email has already been used for admission.");
}

 
 //insert into users table

$user_sql = "INSERT INTO users (email, role, status)
             VALUES (?, 'student', 'pending')";
$stmt = $conn->prepare($user_sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$user_id = $stmt->insert_id;
$year = date("Y");

// Pad user_id with zeros (1 → 0001)
$login_id = "STU/" . $year . "/" . str_pad($user_id, 4, "0", STR_PAD_LEFT);


$app_sql = "
    INSERT INTO admission_applications
    (user_id, first_name, last_name, gender, class_level, date_of_birth)
    VALUES (?, ?, ?, ?, ?, ?)
";

$update_sql = "UPDATE users SET login_id = ? WHERE id = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("si", $login_id, $user_id);
$update_stmt->execute();


$app_stmt = $conn->prepare($app_sql);
$app_stmt->bind_param(
    "isssss",
    $user_id,
    $first_name,
    $last_name,
    $gender,
    $class_id,
    $DOB
);

$app_stmt->execute();


//generate unique email verification token
$token = bin2hex(random_bytes(32));

$update_sql = "UPDATE users 
               SET verification_token = ? 
               WHERE id = ?";

$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("si", $token, $user_id);
$update_stmt->execute();

//confirm email
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;

    $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
    $mail->addAddress($email);
    $mail->isHTML(true);

    $mail->Subject = 'Verify Your Admission';
    $mail->Body    = "Hello $first_name,<br><br>
                      Thank you for applying.<br>
                      Click the link below to verify your email:<br>
                      <a href='" . APP_URL . "/verify.php?token=$token'>Verify Email</a><br><br>
                      If you didn't apply, ignore this email.";

$mail->send();
    echo "Verification email sent successfully";

} catch (Exception $e) {
    echo "Mailer Error: {$mail->ErrorInfo}";
    $del = $conn->prepare("DELETE FROM users WHERE email = ?");
$del->bind_param("s", $email);
$del->execute();

}

$conn->close();


 

// if($mail->send()){
// if($stmt->execute() && $stmt2->execute()){
//     echo "Verification email sent!";
//     } else{
//         echo "Database insertion failed: " . $stmt->error;
//     } 
// } else {
//     echo "Email could not be sent. Please try again later.";
// }
// } catch (Exception $e) {
//     echo "Mailer Error: {$mail->ErrorInfo}";
// }


?>