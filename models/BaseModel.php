<?php
/**
 * Base Model with PDO Connection & Format Helpers
 */
require_once __DIR__ . '/../config/database.php';

abstract class BaseModel {
    protected PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function beginTransaction(): bool {
        if (!$this->db->inTransaction()) {
            return $this->db->beginTransaction();
        }
        return true;
    }

    public function commit(): bool {
        if ($this->db->inTransaction()) {
            return $this->db->commit();
        }
        return true;
    }

    public function rollBack(): bool {
        if ($this->db->inTransaction()) {
            return $this->db->rollBack();
        }
        return true;
    }

    public static function snakeToCamel(string $string): string {
        return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $string))));
    }

    public static function camelToSnake(string $string): string {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $string));
    }

    public static function toCamelCase($data) {
        if (!is_array($data)) {
            return $data;
        }

        $result = [];
        foreach ($data as $key => $value) {
            $camelKey = is_string($key) ? self::snakeToCamel($key) : $key;
            $result[$camelKey] = is_array($value) ? self::toCamelCase($value) : $value;
        }
        return $result;
    }

    public static function toSnakeCase(array $data): array {
        $result = [];
        foreach ($data as $key => $value) {
            $snakeKey = is_string($key) ? self::camelToSnake($key) : $key;
            $result[$snakeKey] = $value;
        }
        return $result;
    }
}
