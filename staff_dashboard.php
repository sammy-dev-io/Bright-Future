<!-- staff_dashboard.php -->
<?php
session_start();
echo "Welcome Staff! Your ID: " . $_SESSION['user_id'];
