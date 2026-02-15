<?php
/**
 * GoToWebinar API Client
 * Handles all interactions with GoToWebinar API
 */

require_once 'config.php';
require_once 'database.php';

class GoToWebinarClient {
    private $clientId;
    private $clientSecret;
    private $redirectUri;
    private $accessToken;
    private $organizerKey;
    private $apiBaseUrl = 'https://api.getgo.com/G2W/rest/v2';
    
    public function __construct() {
        $this->clientId = Config::get('GOTOWEBINAR_CLIENT_ID');
        $this->clientSecret = Config::get('GOTOWEBINAR_CLIENT_SECRET');
        $this->redirectUri = Config::get('GOTOWEBINAR_REDIRECT_URI');
        
        $this->loadTokens();
    }
    
    /**
     * Load stored access tokens from database
     */
    private function loadTokens() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM api_tokens ORDER BY id DESC LIMIT 1");
        $token = $stmt->fetch();
        
        if ($token) {
            // Check if token is expired
            if (strtotime($token['expires_at']) < time()) {
                $this->refreshAccessToken($token['refresh_token']);
            } else {
                $this->accessToken = $token['access_token'];
                $this->organizerKey = $token['organizer_key'];
            }
        }
    }
    
    /**
     * Get OAuth authorization URL
     */
    public function getAuthorizationUrl() {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code'
        ];
        
        return 'https://api.getgo.com/oauth/v2/authorize?' . http_build_query($params);
    }
    
    /**
     * Exchange authorization code for access token
     */
    public function handleCallback($code) {
        $url = 'https://api.getgo.com/oauth/v2/token';
        
        $data = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri
        ];
        
        $response = $this->makeRequest($url, 'POST', $data, true);
        
        if (isset($response['access_token'])) {
            $this->saveTokens($response);
            return true;
        }
        
        return false;
    }
    
    /**
     * Refresh access token
     */
    private function refreshAccessToken($refreshToken) {
        $url = 'https://api.getgo.com/oauth/v2/token';
        
        $data = [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $this->clientId
        ];
        
        $response = $this->makeRequest($url, 'POST', $data, true);
        
        if (isset($response['access_token'])) {
            $this->saveTokens($response);
            return true;
        }
        
        return false;
    }
    
    /**
     * Save tokens to database
     */
    private function saveTokens($tokenData) {
        $this->accessToken = $tokenData['access_token'];
        $this->organizerKey = $tokenData['organizer_key'] ?? null;
        
        $expiresAt = date('Y-m-d H:i:s', time() + ($tokenData['expires_in'] ?? 3600));
        
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO api_tokens (access_token, refresh_token, organizer_key, expires_at)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $this->accessToken,
            $tokenData['refresh_token'] ?? null,
            $this->organizerKey,
            $expiresAt
        ]);
    }
    
    /**
     * Create a webinar in GoToWebinar
     */
    public function createWebinar($data) {
        if (!$this->accessToken || !$this->organizerKey) {
            throw new Exception("Not authenticated with GoToWebinar");
        }
        
        $url = "{$this->apiBaseUrl}/organizers/{$this->organizerKey}/webinars";
        
        $webinarData = [
            'subject' => $data['name'],
            'description' => $data['description'] ?? '',
            'times' => [
                [
                    'startTime' => $this->formatDateTime($data['event_date']),
                    'endTime' => $this->formatDateTime($data['event_date'], $data['event_duration'] ?? 60)
                ]
            ],
            'timeZone' => Config::get('APP_TIMEZONE', 'America/New_York'),
            'type' => 'single_session',
            'isPasswordProtected' => false
        ];
        
        return $this->makeRequest($url, 'POST', $webinarData);
    }
    
    /**
     * Update a webinar in GoToWebinar
     */
    public function updateWebinar($webinarKey, $data) {
        if (!$this->accessToken || !$this->organizerKey) {
            throw new Exception("Not authenticated with GoToWebinar");
        }
        
        $url = "{$this->apiBaseUrl}/organizers/{$this->organizerKey}/webinars/{$webinarKey}";
        
        $webinarData = [
            'subject' => $data['name'],
            'description' => $data['description'] ?? '',
            'times' => [
                [
                    'startTime' => $this->formatDateTime($data['event_date']),
                    'endTime' => $this->formatDateTime($data['event_date'], $data['event_duration'] ?? 60)
                ]
            ],
            'timeZone' => Config::get('APP_TIMEZONE', 'America/New_York')
        ];
        
        return $this->makeRequest($url, 'PUT', $webinarData);
    }
    
    /**
     * Delete a webinar in GoToWebinar
     */
    public function deleteWebinar($webinarKey) {
        if (!$this->accessToken || !$this->organizerKey) {
            throw new Exception("Not authenticated with GoToWebinar");
        }
        
        $url = "{$this->apiBaseUrl}/organizers/{$this->organizerKey}/webinars/{$webinarKey}";
        return $this->makeRequest($url, 'DELETE');
    }
    
    /**
     * Register a user for a webinar
     */
    public function registerUser($webinarKey, $userData) {
        if (!$this->accessToken || !$this->organizerKey) {
            throw new Exception("Not authenticated with GoToWebinar");
        }
        
        $url = "{$this->apiBaseUrl}/organizers/{$this->organizerKey}/webinars/{$webinarKey}/registrants";
        
        $registrantData = [
            'firstName' => $userData['first_name'],
            'lastName' => $userData['last_name'],
            'email' => $userData['email']
        ];
        
        return $this->makeRequest($url, 'POST', $registrantData);
    }
    
    /**
     * Get webinar details
     */
    public function getWebinar($webinarKey) {
        if (!$this->accessToken || !$this->organizerKey) {
            throw new Exception("Not authenticated with GoToWebinar");
        }
        
        $url = "{$this->apiBaseUrl}/organizers/{$this->organizerKey}/webinars/{$webinarKey}";
        return $this->makeRequest($url, 'GET');
    }
    
    /**
     * Check if authenticated
     */
    public function isAuthenticated() {
        return !empty($this->accessToken) && !empty($this->organizerKey);
    }
    
    /**
     * Format datetime for GoToWebinar API
     */
    private function formatDateTime($datetime, $addMinutes = 0) {
        $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
        if ($addMinutes > 0) {
            $timestamp += ($addMinutes * 60);
        }
        return date('c', $timestamp); // ISO 8601 format
    }
    
    /**
     * Make HTTP request to API
     */
    private function makeRequest($url, $method = 'GET', $data = null, $isAuthRequest = false) {
        $ch = curl_init();
        
        $headers = [];
        
        if (!$isAuthRequest && $this->accessToken) {
            $headers[] = "Authorization: Bearer {$this->accessToken}";
        }
        
        if ($isAuthRequest) {
            $headers[] = "Authorization: Basic " . base64_encode("{$this->clientId}:{$this->clientSecret}");
            $headers[] = "Content-Type: application/x-www-form-urlencoded";
        } else {
            $headers[] = "Content-Type: application/json";
        }
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        switch ($method) {
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                if ($data) {
                    if ($isAuthRequest) {
                        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
                    } else {
                        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                    }
                }
                break;
            case 'PUT':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                if ($data) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                break;
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: $error");
        }
        
        $decoded = json_decode($response, true);
        
        if ($httpCode >= 400) {
            $errorMsg = $decoded['description'] ?? $decoded['error_description'] ?? "HTTP Error $httpCode";
            throw new Exception("GoToWebinar API Error: $errorMsg");
        }
        
        return $decoded;
    }
}
