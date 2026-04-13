<?php
class CategoryController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Récupérer toutes les catégories avec le COMPTEUR de livres
    public function getAll() {
        $query = "SELECT c.id, c.name, c.description, c.color, 
                         COUNT(b.id) as book_count 
                  FROM categories c 
                  LEFT JOIN books b ON c.id = b.category_id 
                  GROUP BY c.id 
                  ORDER BY c.id DESC";
                  
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["success" => true, "data" => $categories]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    // Créer une nouvelle catégorie
    public function create($data) {
        if (empty($data['name'])) {
            return ["success" => false, "message" => "Le nom est obligatoire."];
        }

        $query = "INSERT INTO categories (name, description, color) VALUES (:name, :description, :color)";
        try {
            $stmt = $this->db->prepare($query);
            $res = $stmt->execute([
                ':name' => $data['name'],
                ':description' => $data['description'] ?? '',
                ':color' => $data['color'] ?? 'bg-blue-600'
            ]);
            return ["success" => true, "message" => "Catégorie créée avec succès !"];
        } catch (PDOException $e) {
            return ["success" => false, "message" => $e->getMessage()];
        }
    }

    // --- MODIFIER UNE CATÉGORIE (UPDATE) ---
    public function update($data) {
        if (empty($data['id']) || empty($data['name'])) {
            return ["success" => false, "message" => "ID et nom sont obligatoires."];
        }

        $query = "UPDATE categories SET name = :name, description = :description, color = :color WHERE id = :id";
        try {
            $stmt = $this->db->prepare($query);
            $res = $stmt->execute([
                ':id' => $data['id'],
                ':name' => $data['name'],
                ':description' => $data['description'] ?? '',
                ':color' => $data['color'] ?? 'bg-blue-600'
            ]);
            return ["success" => true, "message" => "Catégorie mise à jour !"];
        } catch (PDOException $e) {
            return ["success" => false, "message" => $e->getMessage()];
        }
    }

    // --- SUPPRIMER UNE CATÉGORIE (DELETE) ---
    public function delete($id) {
        if (!$id) {
            return ["success" => false, "message" => "ID manquant."];
        }

        try {
            $query = "DELETE FROM categories WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                return ["success" => true, "message" => "Catégorie supprimée !"];
            }
        } catch (PDOException $e) {
            // Erreur si des livres sont encore liés à cette catégorie
            return ["success" => false, "message" => "Impossible de supprimer : des livres y sont rattachés."];
        }
        return ["success" => false, "message" => "Échec de la suppression."];
    }
}
