<?php
/**
 * Contact Form Email Handler - DRY/KISS Approach
 */
require_once "config.php";
require_once "inc/loader.php";
require_once "inc/csrf.php";

// Check if form submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['bcheck']) || $_POST['bcheck'] !== 'true') {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid request');
}

// CSRF Protection
if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Security token expired');
}

$kind = (isset($_POST['is_enquiry']) && $_POST['is_enquiry'] === '1') ? 'enquiry' : 'contact';

$error = sendContactMessage([
    'name'    => $_POST['name'] ?? '',
    'email'   => $_POST['email'] ?? '',
    'subject' => $_POST['subject'] ?? '',
    'message' => $_POST['message'] ?? '',
    'phone'   => $_POST['phone'] ?? '',
    'service' => $_POST['service'] ?? '',
], $kind);

if ($error !== null) {
    header('HTTP/1.1 400 Bad Request');
    exit($error);
}

header('HTTP/1.1 200 OK');
echo 'Message sent successfully';
