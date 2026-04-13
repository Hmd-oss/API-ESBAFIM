<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $db;
    private $user;

    public function __construct($db) {
        $this->db = $db;
        $this->user = new User($db);
    }

    // --- CONNEXION ---
    public function login($data) {
        $identifier = trim($data['email'] ?? ''); 
        $password = trim($data['password'] ?? '');

        $userData = $this->user->findByEmail($identifier);

        if (!$userData) {
            return ["success" => false, "message" => "Utilisateur non trouvé."];
        }

        if (password_verify($password, $userData['password']) || $password === $userData['password']) {
            unset($userData['password']); 
            return ["success" => true, "user" => $userData];
        }

        return ["success" => false, "message" => "Mot de passe incorrect."];
    }

    // --- INSCRIPTION ---
    public function register($data) {
        if (empty($data['nom']) || empty($data['email']) || empty($data['password']) || empty($data['matricule'])) {
            return ["success" => false, "message" => "Champs obligatoires manquants."];
        }

        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
        
        $query = "INSERT INTO users (name, first_name, email, registration_number, password, role, avatar) 
                  VALUES (:name, :first_name, :email, :reg, :password, :role, :avatar)";
        
        try {
            $stmt = $this->db->prepare($query);
            $success = $stmt->execute([
                ':name'       => $data['nom'],
                ':first_name' => $data['prenom'] ?? '',
                ':email'      => $data['email'],
                ':reg'        => $data['matricule'],
                ':password'   => $hashedPassword,
                ':role'       => 'Utilisateur', // CHANGÉ ICI : 'Utilisateur' par défaut
                ':avatar'     => 'AD'
            ]);

            return ["success" => true, "message" => "Compte utilisateur créé avec succès !"];
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                return ["success" => false, "message" => "Cet email ou ce matricule existe déjà."];
            }
            return ["success" => false, "message" => "Erreur : " . $e->getMessage()];
        }
    }
}
