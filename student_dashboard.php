<!-- student_dashboard.php -->
<?php
session_start();
echo "Welcome Student! Your ID: " . $_SESSION['user_id'];
