<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) {
    logActivity($_SESSION['user_id'], 'logout', 'User signed out');
}
logoutUser();
setFlash('success', 'You have been signed out successfully. / Umetoka kwa mafanikio.');
header('Location: ' . BASE_URL . 'login.php');
exit;
