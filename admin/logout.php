<?php
require_once __DIR__ . '/../includes/config.php';
session_destroy();
session_start();
flash('login_msg', 'You have been logged out successfully.', 'info');
header('Location: login.php');
exit;
