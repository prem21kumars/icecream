<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Response Helper Class
 */
class Response {
    public static function success($data = null, string $message = 'Success', int $statusCode = 200) {
        sendJsonResponse($data, true, $message, $statusCode);
    }

    public static function error(string $message = 'An error occurred', int $statusCode = 400, $data = null) {
        sendJsonResponse($data, false, $message, $statusCode);
    }

    public static function notFound(string $message = 'Resource not found') {
        sendJsonResponse(null, false, $message, 404);
    }

    public static function unauthorized(string $message = 'Unauthorized') {
        sendJsonResponse(null, false, $message, 401);
    }

    public static function serverError(string $message = 'Internal server error') {
        sendJsonResponse(null, false, $message, 500);
    }
}
