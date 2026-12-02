<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/env.php';

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    public $conn;

    public function __construct() {
        $this->host = (string) belilapak_env('DB_HOST', 'localhost');
        $this->db_name = (string) belilapak_env('DB_NAME', 'belilapak_db');
        $this->username = (string) belilapak_env('DB_USER', 'root');
        $this->password = (string) belilapak_env('DB_PASS', '');
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            // Set error mode ke exception agar error SQL mudah dilacak
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("SET time_zone = '+07:00'");
        } catch(PDOException $exception) {
            echo "Koneksi Database Gagal: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>
