<?php
/**
 * OAuth Callback Handler
 * Handles the callback from GoToWebinar after authorization
 */

session_start();
require_once '../config.php';
require_once '../GoToWebinarClient.php';

Config::load('../.env');

if (!isset($_GET['code'])) {
    $_SESSION['error'] = 'Authorization failed: No code received';
    header('Location: ../index.php');
    exit;
}

try {
    $client = new GoToWebinarClient();
    $success = $client->handleCallback($_GET['code']);
    
    if ($success) {
        $_SESSION['message'] = 'Successfully connected to GoToWebinar!';
    } else {
        $_SESSION['error'] = 'Failed to obtain access token';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'Authentication error: ' . $e->getMessage();
}

header('Location: ../index.php');
exit;
