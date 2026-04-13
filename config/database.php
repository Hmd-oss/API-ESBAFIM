<?php
class Database {
    // On utilise maintenant le port 3306 (le port standard qui fonctionne)
    private $host = "localhost";
    private $port = "3306"; 
    private $db_name = "esbafim_db"; 
    private $username = "root";
    private $password = ""; 
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            // Connexion mise à jour sur le port 3306
            $this->conn = new PDO("mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8", $this->username, $this->password);
            
            // Correction des constantes PDO
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch (PDOException $e) {
            // Log de l'erreur en silence pour ne pas corrompre le JSON
            error_log("Erreur SQL : " . $e->getMessage());
        }
        return $this->conn;
    }
}
