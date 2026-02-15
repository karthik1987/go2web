<?php
/**
 * Sync Webinar Handler
 * Handles creating and syncing webinars with GoToWebinar
 */

session_start();
require_once '../config.php';
require_once '../Webinar.php';

Config::load('../.env');

if (!isset($_GET['id']) || !isset($_GET['action'])) {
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
    
    if ($_GET['action'] === 'create') {
        // Create webinar in GoToWebinar
        if ($webinar['gotowebinar_key']) {
            $_SESSION['error'] = 'Webinar already exists in GoToWebinar';
        } else {
            $response = $webinarModel->createInGoToWebinar($_GET['id']);
            $_SESSION['message'] = 'Webinar successfully created in GoToWebinar!';
        }
    } elseif ($_GET['action'] === 'sync') {
        // Sync updates to GoToWebinar
        if (!$webinar['gotowebinar_key']) {
            $_SESSION['error'] = 'Webinar does not exist in GoToWebinar. Create it first.';
        } else {
            $webinarModel->syncToGoToWebinar($_GET['id']);
            $_SESSION['message'] = 'Webinar successfully synced to GoToWebinar!';
        }
    } else {
        $_SESSION['error'] = 'Invalid action';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'Error: ' . $e->getMessage();
}

header('Location: view.php?id=' . $_GET['id']);
exit;
