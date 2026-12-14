<?php
/**
 * Request Validation Middleware
 */
class ValidationMiddleware {
    public static function validate(array $data, array $rules) {
        $errors = Validator::validate($data, $rules);
        if (!empty($errors)) {
            $firstError = reset($errors)[0];
            Response::error($firstError, 422, ['validation_errors' => $errors]);
        }
    }
}
