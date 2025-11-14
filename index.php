<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';
require_once __DIR__ . '/models/ReviewModel.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
    http_response_code(200);
    exit;
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function sendError($message, $statusCode = 400, $errors = []) {
    $response = [
        'success' => false,
        'message' => $message
    ];
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    sendResponse($response, $statusCode);
}

$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];
$requestUri = strtok($requestUri, '?');
$path = parse_url($requestUri, PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

if (count($pathParts) < 2 || $pathParts[0] !== 'api') {
    sendError('Invalid API endpoint', 404);
}

$entity = $pathParts[1] ?? null;
if ($entity !== 'reviews') {
    sendError('Entity not found. Available entity: reviews', 404);
}

$auth = new Auth();
$reviewModel = new ReviewModel();
$auth->requireAuth();

try {
    if ($requestMethod === 'GET' && count($pathParts) === 2) {
        $product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : null;
        $reviews = $reviewModel->getAll($product_id);
        sendResponse([
            'success' => true,
            'data' => $reviews,
            'count' => count($reviews)
        ], 200);
    }

    if ($requestMethod === 'GET' && count($pathParts) === 3) {
        $id = (int)$pathParts[2];
        if ($id <= 0) {
            sendError('Invalid review ID', 400);
        }

        $review = $reviewModel->getById($id);
        if ($review === false) {
            sendError('Review not found', 404);
        }

        sendResponse([
            'success' => true,
            'data' => $review
        ], 200);
    }

    if ($requestMethod === 'POST' && count($pathParts) === 2) {
        $input = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            sendError('Invalid JSON format', 400);
        }

        $errors = $reviewModel->validate($input);
        if (!empty($errors)) {
            sendError('Validation failed', 400, $errors);
        }

        $data = [
            'product_id' => (int)$input['product_id'],
            'user_name' => trim($input['user_name']),
            'rating' => (int)$input['rating'],
            'comment' => isset($input['comment']) ? trim($input['comment']) : ''
        ];

        $id = $reviewModel->create($data);
        if ($id === false) {
            sendError('Failed to create review', 500);
        }

        $review = $reviewModel->getById($id);
        sendResponse([
            'success' => true,
            'message' => 'Review created successfully',
            'data' => $review
        ], 201);
    }

    if ($requestMethod === 'PUT' && count($pathParts) === 3) {
        $id = (int)$pathParts[2];
        if ($id <= 0) {
            sendError('Invalid review ID', 400);
        }

        $existingReview = $reviewModel->getById($id);
        if ($existingReview === false) {
            sendError('Review not found', 404);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            sendError('Invalid JSON format', 400);
        }

        $errors = $reviewModel->validate($input);
        if (!empty($errors)) {
            sendError('Validation failed', 400, $errors);
        }

        $data = [
            'product_id' => (int)$input['product_id'],
            'user_name' => trim($input['user_name']),
            'rating' => (int)$input['rating'],
            'comment' => isset($input['comment']) ? trim($input['comment']) : ''
        ];

        $result = $reviewModel->update($id, $data);
        if ($result === false) {
            sendError('Failed to update review', 500);
        }

        $review = $reviewModel->getById($id);
        sendResponse([
            'success' => true,
            'message' => 'Review updated successfully',
            'data' => $review
        ], 200);
    }

    if ($requestMethod === 'DELETE' && count($pathParts) === 3) {
        $id = (int)$pathParts[2];
        if ($id <= 0) {
            sendError('Invalid review ID', 400);
        }

        $existingReview = $reviewModel->getById($id);
        if ($existingReview === false) {
            sendError('Review not found', 404);
        }

        $result = $reviewModel->delete($id);
        if ($result === false) {
            sendError('Failed to delete review', 500);
        }

        sendResponse([
            'success' => true,
            'message' => 'Review deleted successfully'
        ], 200);
    }

    sendError('Method not allowed', 405);

} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendError('Internal server error', 500);
}

