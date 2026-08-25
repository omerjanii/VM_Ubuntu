<?php
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'manager' ? 'manager_dashboard.php' : 'user_dashboard.php'));
} else {
    header('Location: login.php');
}
exit;
