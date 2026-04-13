<?php
class AuthorController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Récupérer tous les auteurs avec leur nombre de livres
    public function getAll() {
        $query = "SELECT a.*, COUNT(b.id) as book_count 
                  FROM authors a 
                  LEFT JOIN books b ON a.id = b.author_id 
                  GROUP BY a.id 
                  ORDER BY a.name ASC";
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    // Créer un nouvel auteur
    public function create($data) {
        if (empty($data['name'])) {
            return ["success" => false, "message" => "Le nom de l'auteur est obligatoire."];
        }

        $query = "INSERT INTO authors (name, bio, specialty, email) VALUES (:name, :bio, :specialty, :email)";
        try {
            $stmt = $this->db->prepare($query);
            $res = $stmt->execute([
                ':name' => $data['name'],
                ':bio' => $data['bio'] ?? '',
                ':specialty' => $data['specialty'] ?? '',
                ':email' => $data['email'] ?? ''
            ]);
            return ["success" => true, "message" => "Auteur créé avec succès !"];
        } catch (PDOException $e) {
            return ["success" => false, "message" => $e->getMessage()];
        }
    }

    // --- MODIFIER UN AUTEUR (UPDATE) ---
    public function update($data) {
        if (empty($data['id']) || empty($data['name'])) {
            return ["success" => false, "message" => "ID et nom sont obligatoires pour la mise à jour."];
        }

        $query = "UPDATE authors SET name = :name, bio = :bio, specialty = :specialty, email = :email WHERE id = :id";
        try {
            $stmt = $this->db->prepare($query);
            $res = $stmt->execute([
                ':id' => $data['id'],
                ':name' => $data['name'],
                ':bio' => $data['bio'] ?? '',
                ':specialty' => $data['specialty'] ?? '',
                ':email' => $data['email'] ?? ''
            ]);
            return ["success" => true, "message" => "Auteur mis à jour avec succès !"];
        } catch (PDOException $e) {
            return ["success" => false, "message" => $e->getMessage()];
        }
    }

    // --- SUPPRIMER UN AUTEUR (DELETE) ---
    public function delete($id) {
        if (!$id) {
            return ["success" => false, "message" => "ID de l'auteur manquant."];
        }

        try {
            $query = "DELETE FROM authors WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                return ["success" => true, "message" => "Auteur supprimé avec succès !"];
            }
        } catch (PDOException $e) {
            return [
                "success" => false, 
                "message" => "Impossible de supprimer : cet auteur est lié à des livres existants."
            ];
        }
        return ["success" => false, "message" => "Échec de la suppression."];
    }
}
