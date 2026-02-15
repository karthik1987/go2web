<?php
/**
 * Webinar Model
 * Handles CRUD operations for webinars
 */

require_once 'database.php';
require_once 'GoToWebinarClient.php';

class Webinar {
    private $db;
    private $gotoWebinarClient;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->gotoWebinarClient = new GoToWebinarClient();
    }
    
    /**
     * Get all webinars
     */
    public function getAll($limit = 100, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM webinars 
            ORDER BY event_date DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get a single webinar by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM webinars WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Create a new webinar
     */
    public function create($data) {
        // Validate required fields
        if (empty($data['name']) || empty($data['event_date'])) {
            throw new Exception("Name and event date are required");
        }
        
        // Insert into database
        $stmt = $this->db->prepare("
            INSERT INTO webinars (name, description, event_date, event_duration)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $data['event_date'],
            $data['event_duration'] ?? 60
        ]);
        
        $webinarId = $this->db->lastInsertId();
        
        return $this->getById($webinarId);
    }
    
    /**
     * Update a webinar
     */
    public function update($id, $data) {
        $webinar = $this->getById($id);
        if (!$webinar) {
            throw new Exception("Webinar not found");
        }
        
        $stmt = $this->db->prepare("
            UPDATE webinars 
            SET name = ?, description = ?, event_date = ?, event_duration = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['name'] ?? $webinar['name'],
            $data['description'] ?? $webinar['description'],
            $data['event_date'] ?? $webinar['event_date'],
            $data['event_duration'] ?? $webinar['event_duration'],
            $id
        ]);
        
        // Sync with GoToWebinar if it exists there
        if (!empty($webinar['gotowebinar_key'])) {
            $this->syncToGoToWebinar($id);
        }
        
        return $this->getById($id);
    }
    
    /**
     * Delete a webinar
     */
    public function delete($id) {
        $webinar = $this->getById($id);
        if (!$webinar) {
            throw new Exception("Webinar not found");
        }
        
        // Delete from GoToWebinar if it exists there
        if (!empty($webinar['gotowebinar_key'])) {
            try {
                $this->gotoWebinarClient->deleteWebinar($webinar['gotowebinar_key']);
            } catch (Exception $e) {
                // Log error but continue with local deletion
                error_log("Error deleting from GoToWebinar: " . $e->getMessage());
            }
        }
        
        $stmt = $this->db->prepare("DELETE FROM webinars WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Create webinar in GoToWebinar
     */
    public function createInGoToWebinar($id) {
        $webinar = $this->getById($id);
        if (!$webinar) {
            throw new Exception("Webinar not found");
        }
        
        if (!empty($webinar['gotowebinar_key'])) {
            throw new Exception("Webinar already exists in GoToWebinar");
        }
        
        // Create in GoToWebinar
        $response = $this->gotoWebinarClient->createWebinar([
            'name' => $webinar['name'],
            'description' => $webinar['description'],
            'event_date' => $webinar['event_date'],
            'event_duration' => $webinar['event_duration']
        ]);
        
        // Update local record with GoToWebinar key
        if (isset($response['webinarKey'])) {
            $stmt = $this->db->prepare("
                UPDATE webinars 
                SET gotowebinar_key = ? 
                WHERE id = ?
            ");
            $stmt->execute([$response['webinarKey'], $id]);
        }
        
        return $response;
    }
    
    /**
     * Sync webinar updates to GoToWebinar
     */
    public function syncToGoToWebinar($id) {
        $webinar = $this->getById($id);
        if (!$webinar) {
            throw new Exception("Webinar not found");
        }
        
        if (empty($webinar['gotowebinar_key'])) {
            throw new Exception("Webinar does not exist in GoToWebinar. Create it first.");
        }
        
        return $this->gotoWebinarClient->updateWebinar($webinar['gotowebinar_key'], [
            'name' => $webinar['name'],
            'description' => $webinar['description'],
            'event_date' => $webinar['event_date'],
            'event_duration' => $webinar['event_duration']
        ]);
    }
    
    /**
     * Register a user for a webinar
     */
    public function registerUser($id, $userData) {
        $webinar = $this->getById($id);
        if (!$webinar) {
            throw new Exception("Webinar not found");
        }
        
        if (empty($webinar['gotowebinar_key'])) {
            throw new Exception("Webinar must be created in GoToWebinar first");
        }
        
        // Register in GoToWebinar
        $response = $this->gotoWebinarClient->registerUser(
            $webinar['gotowebinar_key'],
            $userData
        );
        
        // Store registrant in local database
        $stmt = $this->db->prepare("
            INSERT INTO registrants (webinar_id, first_name, last_name, email, gotowebinar_registrant_key, join_url)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $id,
            $userData['first_name'],
            $userData['last_name'],
            $userData['email'],
            $response['registrantKey'] ?? null,
            $response['joinUrl'] ?? null
        ]);
        
        return $response;
    }
    
    /**
     * Get registrants for a webinar
     */
    public function getRegistrants($id) {
        $stmt = $this->db->prepare("
            SELECT * FROM registrants 
            WHERE webinar_id = ? 
            ORDER BY registered_at DESC
        ");
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get total count of webinars
     */
    public function getCount() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM webinars");
        $result = $stmt->fetch();
        return $result['count'];
    }
}
