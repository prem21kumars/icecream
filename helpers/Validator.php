<?php
/**
 * Input Validator Helper Class
 */
class Validator {
    public static function validate(array $data, array $rules): array {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;

            foreach ($ruleList as $rule) {
                if ($rule === 'required' && ($value === null || $value === '')) {
                    $errors[$field][] = "The {$field} field is required.";
                }
                if ($rule === 'numeric' && $value !== null && $value !== '' && !is_numeric($value)) {
                    $errors[$field][] = "The {$field} field must be numeric.";
                }
                if ($rule === 'email' && $value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "The {$field} field must be a valid email.";
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (int)substr($rule, 4);
                    if ($value !== null && strlen((string)$value) < $min) {
                        $errors[$field][] = "The {$field} field must be at least {$min} characters.";
                    }
                }
            }
        }

        return $errors;
    }

    public static function sanitize(array $data): array {
        $clean = [];
        foreach ($data as $key => $val) {
            if (is_string($val)) {
                $clean[$key] = trim($val);
            } elseif (is_array($val)) {
                $clean[$key] = self::sanitize($val);
            } else {
                $clean[$key] = $val;
            }
        }
        return $clean;
    }
}
