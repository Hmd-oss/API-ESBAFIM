<?php
class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $name;
    public $first_name; // Ajouté
    public $email;
    public $registration_number; // Ajouté
    public $password;
    public $role;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Trouver un utilisateur par email pour la connexion
    public function findByEmail($email) {
        // AJOUT : first_name et registration_number dans le SELECT
        $query = "SELECT id, name, first_name, email, registration_number, password, role FROM " . $this->table_name . " WHERE email = :email LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
