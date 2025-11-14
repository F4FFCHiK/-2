<?php

require_once __DIR__ . '/Database.php';

class Auth {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function validateApiKey() {
        $headers = getallheaders();
        $apiKey = null;

        if (isset($headers['X-API-Key'])) {
            $apiKey = $headers['X-API-Key'];
        } elseif (isset($headers['x-api-key'])) {
            $apiKey = $headers['x-api-key'];
        } elseif (isset($_SERVER['HTTP_X_API_KEY'])) {
            $apiKey = $_SERVER['HTTP_X_API_KEY'];
        }

        if (!$apiKey) {
            return false;
        }

        try {
            $query = "SELECT id, user_id, is_active FROM api_keys WHERE api_key = :api_key AND is_active = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':api_key', $apiKey);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                return $stmt->fetch();
            }

            $query = "SELECT id, user_id, is_active, api_key FROM api_keys WHERE is_active = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $keys = $stmt->fetchAll();

            foreach ($keys as $key) {
                if (password_verify($apiKey, $key['api_key'])) {
                    return [
                        'id' => $key['id'],
                        'user_id' => $key['user_id'],
                        'is_active' => $key['is_active']
                    ];
                }
            }

            return false;
        } catch(PDOException $e) {
            error_log("Auth error: " . $e->getMessage());
            return false;
        }
    }

    public function requireAuth() {
        $user = $this->validateApiKey();
        if (!$user) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Unauthorized. Invalid or missing API key.',
                'error' => 'Please provide a valid X-API-Key header.'
            ]);
            exit;
        }
        return $user;
    }
}

