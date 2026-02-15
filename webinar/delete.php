<?php
/**
 * Delete Webinar Handler
 */

session_start();
require_once '../config.php';
require_once '../Webinar.php';

Config::load('../.env');

if (!isset($_GET['id'])) {
    header('Location: ../index.php');
    exit;
}

$webinarModel = new Webinar();

try {
    $webinar = $webinarModel->getById($_GET['id']);
    if (!$webinar) {
        $_SESSION['error'] = 'Webinar not found';
        header('Location: ../index.php');
        exit;
    }
    
    $webinarModel->delete($_GET['id']);
    $_SESSION['message'] = 'Webinar deleted successfully!';
    
    if ($webinar['gotowebinar_key']) {
        $_SESSION['message'] .= ' (Also deleted from GoToWebinar)';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'Error deleting webinar: ' . $e->getMessage();
}

header('Location: ../index.php');
exit;
