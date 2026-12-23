<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Unset all farmer session variables
unset($_SESSION['farmer_id']);
unset($_SESSION['farmer_email']);
unset($_SESSION['farmer_name']);

flash('success', 'Logged out successfully.', 'alert-success');
redirect('../index.php');
?>
