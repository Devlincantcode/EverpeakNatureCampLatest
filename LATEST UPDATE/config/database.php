<?php
class Database {
    private $host = 'sql205.infinityfree.com';
    private $db_name = 'if0_40293644_everpeakdatabase';
    private $username = 'if0_40293644';
    private $password = '472xs30enMJpBIY';
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>