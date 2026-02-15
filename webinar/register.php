<?php
/**
 * Register User Handler
 * Registers a user for a webinar
 */

session_start();
require_once '../config.php';
require_once '../Webinar.php';

Config::load('../.env');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['webinar_id'])) {
    header('Location: ../index.php');
    exit;
}

$webinarModel = new Webinar();

try {
    $webinar = $webinarModel->getById($_POST['webinar_id']);
    if (!$webinar) {
        $_SESSION['error'] = 'Webinar not found';
        header('Location: ../index.php');
        exit;
    }
    
    // Validate input
    if (empty($_POST['first_name']) || empty($_POST['last_name']) || empty($_POST['email'])) {
        $_SESSION['error'] = 'All fields are required';
        header('Location: view.php?id=' . $_POST['webinar_id']);
        exit;
    }
    
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Invalid email address';
        header('Location: view.php?id=' . $_POST['webinar_id']);
        exit;
    }
    
    // Register user
    $userData = [
        'first_name' => trim($_POST['first_name']),
        'last_name' => trim($_POST['last_name']),
        'email' => trim($_POST['email'])
    ];
    
    $response = $webinarModel->registerUser($_POST['webinar_id'], $userData);
    
    $_SESSION['message'] = 'User registered successfully! Registration confirmation has been sent to their email.';
    
} catch (Exception $e) {
    $_SESSION['error'] = 'Error registering user: ' . $e->getMessage();
}

header('Location: view.php?id=' . $_POST['webinar_id']);
exit;
