<?php
class UserController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // 1. LISTE DES UTILISATEURS (Ajout des nouveaux champs)
    public function getAll() {
        $stmt = $this->db->prepare("SELECT id, name, first_name, email, registration_number, role, avatar, created_at FROM users ORDER BY name ASC");
        $stmt->execute();
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // 2. CRÉATION (Inscrit avec matricule et prénom)
    public function create($data) {
        if (empty($data['email']) || empty($data['password'])) {
            return ["success" => false, "message" => "Email et mot de passe requis"];
        }

        // Hachage du mot de passe (ton '123' deviendra une chaîne sécurisée)
        $hashed_password = password_hash($data['password'], PASSWORD_BCRYPT);
        
        $query = "INSERT INTO users (name, first_name, email, registration_number, password, role, avatar) 
                  VALUES (:name, :first_name, :email, :reg, :pass, :role, :avatar)";
        
        $stmt = $this->db->prepare($query);

        $success = $stmt->execute([
            ':name'       => $data['name'],
            ':first_name' => $data['first_name'],
            ':email'      => $data['email'],
            ':reg'        => $data['registration_number'],
            ':pass'       => $hashed_password,
            ':role'       => $data['role'] ?? 'Utilisateur',
            ':avatar'     => $data['avatar'] ?? 'AD'
        ]);

        if ($success) return ["success" => true, "message" => "Utilisateur créé"];
        return ["success" => false, "message" => "Erreur d'insertion (Vérifiez si l'email existe déjà)"];
    }

    // 3. MODIFICATION (Méthode PUT réclamée par React)
    public function update($data) {
        if (empty($data['id'])) return ["success" => false, "message" => "ID manquant"];

        $query = "UPDATE users SET name = :name, first_name = :first_name, email = :email, 
                  registration_number = :reg, role = :role WHERE id = :id";
        
        $stmt = $this->db->prepare($query);

        $success = $stmt->execute([
            ':name'       => $data['name'],
            ':first_name' => $data['first_name'],
            ':email'      => $data['email'],
            ':reg'        => $data['registration_number'],
            ':role'       => $data['role'],
            ':id'         => $data['id']
        ]);

        if ($success) return ["success" => true, "message" => "Mise à jour réussie"];
        return ["success" => false, "message" => "Erreur lors de la modification"];
    }

    // 4. SUPPRESSION
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        if ($stmt->execute([':id' => $id])) return ["success" => true];
        return ["success" => false, "message" => "Erreur de suppression"];
    }
}
