<?php
// src/Config/Database.php
// PDO connection to the existing filipino_cookbook_api database.
// NOTE: We do NOT create or alter any tables here - the database
// already exists from filipino_foods_relationship.sql.

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    // Default XAMPP credentials - change if your local setup differs
    private string $host = 'localhost';
    private string $db_name = 'filipino_cookbook_api';
    private string $username = 'root';
    private string $password = '';
    private string $charset = 'utf8mb4';

    public ?PDO $conn = null;

    public function getConnection(): PDO
    {
        $this->conn = null;

        $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";

        try {
            $this->conn = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Fail fast with a JSON error if the DB is unreachable
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'status'  => 500,
                'error'   => 'Database connection failed',
                'details' => $e->getMessage()
            ]);
            exit;
        }

        return $this->conn;
    }
}
