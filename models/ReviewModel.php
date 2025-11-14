<?php

require_once __DIR__ . '/../config/Database.php';

class ReviewModel {
    private $conn;
    private $table = 'reviews';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAll($product_id = null) {
        try {
            if ($product_id !== null) {
                $query = "SELECT * FROM " . $this->table . " WHERE product_id = :product_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
            } else {
                $query = "SELECT * FROM " . $this->table;
                $stmt = $this->conn->prepare($query);
            }
            $stmt->execute();
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            error_log("Get all reviews error: " . $e->getMessage());
            throw new Exception("Failed to retrieve reviews");
        }
    }

    public function getById($id) {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                return $stmt->fetch();
            }
            return false;
        } catch(PDOException $e) {
            error_log("Get review by ID error: " . $e->getMessage());
            throw new Exception("Failed to retrieve review");
        }
    }

    public function create($data) {
        try {
            $query = "INSERT INTO " . $this->table . " (product_id, user_name, rating, comment) 
                      VALUES (:product_id, :user_name, :rating, :comment)";
            $stmt = $this->conn->prepare($query);

            $stmt->bindParam(':product_id', $data['product_id'], PDO::PARAM_INT);
            $stmt->bindParam(':user_name', $data['user_name'], PDO::PARAM_STR);
            $stmt->bindParam(':rating', $data['rating'], PDO::PARAM_INT);
            $stmt->bindParam(':comment', $data['comment'], PDO::PARAM_STR);

            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch(PDOException $e) {
            error_log("Create review error: " . $e->getMessage());
            throw new Exception("Failed to create review");
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE " . $this->table . " 
                      SET product_id = :product_id, 
                          user_name = :user_name, 
                          rating = :rating, 
                          comment = :comment 
                      WHERE id = :id";
            $stmt = $this->conn->prepare($query);

            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $data['product_id'], PDO::PARAM_INT);
            $stmt->bindParam(':user_name', $data['user_name'], PDO::PARAM_STR);
            $stmt->bindParam(':rating', $data['rating'], PDO::PARAM_INT);
            $stmt->bindParam(':comment', $data['comment'], PDO::PARAM_STR);

            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Update review error: " . $e->getMessage());
            throw new Exception("Failed to update review");
        }
    }

    public function delete($id) {
        try {
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Delete review error: " . $e->getMessage());
            throw new Exception("Failed to delete review");
        }
    }

    public function validate($data) {
        $errors = [];

        if (!isset($data['product_id']) || !is_numeric($data['product_id']) || $data['product_id'] <= 0) {
            $errors[] = "product_id is required and must be a positive integer";
        }

        if (!isset($data['user_name']) || empty(trim($data['user_name']))) {
            $errors[] = "user_name is required";
        } elseif (strlen($data['user_name']) > 255) {
            $errors[] = "user_name must not exceed 255 characters";
        }

        if (!isset($data['rating']) || !is_numeric($data['rating'])) {
            $errors[] = "rating is required and must be a number";
        } elseif ($data['rating'] < 1 || $data['rating'] > 5) {
            $errors[] = "rating must be between 1 and 5";
        }

        if (isset($data['comment']) && !is_string($data['comment'])) {
            $errors[] = "comment must be a string";
        }

        return $errors;
    }
}

