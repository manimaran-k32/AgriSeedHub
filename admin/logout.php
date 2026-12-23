<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Unset all admin sessions
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_name']);

flash('success', 'Admin session terminated successfully.', 'alert-success');
redirect('../index.php');
?>
