<?php
class Database {
    private $host = "localhost";
    private $db_name = "inventory_system";
    private $username = "root"; // Default XAMPP username
    private $password = ""; // Leave blank if you haven’t set one
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            // MySQL (MariaDB) PDO connection
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                                  $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $exception) {
            echo "Database connection failed: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>
