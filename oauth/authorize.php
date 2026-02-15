<?php
/**
 * OAuth Authorization Handler
 * Redirects user to GoToWebinar authorization page
 */

require_once '../config.php';
require_once '../GoToWebinarClient.php';

Config::load('../.env');

$client = new GoToWebinarClient();
$authUrl = $client->getAuthorizationUrl();

header("Location: $authUrl");
exit;
