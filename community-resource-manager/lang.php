<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    setLang($_POST['lang'] ?? 'en');
}
$ref = $_SERVER['HTTP_REFERER'] ?? BASE_URL;
header('Location: ' . $ref);
exit;
