<?php
require_once '../models/Book.php';

class BookController {
    private $db;
    private $book;

    public function __construct($db) {
        $this->db = $db;
        $this->book = new Book($db);
    }

    // --- LIRE TOUS LES LIVRES ---
    public function getAll() {
        // La colonne image_url sera récupérée automatiquement avec b.*
        $query = "SELECT b.*, a.name as author_name, c.name as category_name 
                  FROM books b 
                  LEFT JOIN authors a ON b.author_id = a.id 
                  LEFT JOIN categories c ON b.category_id = c.id 
                  ORDER BY b.id DESC";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["success" => true, "data" => $books]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    // --- CRÉER (POST) ---
    public function create($data) {
        if (empty($data['title']) || empty($data['author_id']) || empty($data['category_id'])) {
            return ["success" => false, "message" => "Données incomplètes."];
        }

        // AJOUT DE image_url DANS LA REQUÊTE
        $query = "INSERT INTO books (title, isbn, image_url, author_id, category_id, status) 
                  VALUES (:title, :isbn, :image_url, :author_id, :category_id, :status)";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':title', $data['title']);
            $stmt->bindValue(':isbn', $data['isbn'] ?? null);
            $stmt->bindValue(':image_url', $data['image_url'] ?? 'default.jpeg'); // Image par défaut
            $stmt->bindValue(':author_id', (int)$data['author_id'], PDO::PARAM_INT);
            $stmt->bindValue(':category_id', (int)$data['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status', $data['status'] ?? 'disponible');

            if ($stmt->execute()) {
                return ["success" => true, "message" => "Livre enregistré !"];
            }
        } catch (PDOException $e) {
            return ["success" => false, "message" => "Erreur SQL : " . $e->getMessage()];
        }
    }

    // --- MODIFIER (PUT) ---
    public function update($data) {
        if (empty($data['id'])) {
            return ["success" => false, "message" => "ID manquant."];
        }

        // AJOUT DE image_url DANS LE UPDATE
        $query = "UPDATE books SET 
                    title = :title, 
                    isbn = :isbn, 
                    image_url = :image_url,
                    author_id = :author_id, 
                    category_id = :category_id, 
                    status = :status 
                  WHERE id = :id";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':title', $data['title']);
            $stmt->bindValue(':isbn', $data['isbn'] ?? null);
            $stmt->bindValue(':image_url', $data['image_url'] ?? 'default.jpeg');
            $stmt->bindValue(':author_id', (int)$data['author_id'], PDO::PARAM_INT);
            $stmt->bindValue(':category_id', (int)$data['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status', $data['status']);
            $stmt->bindValue(':id', (int)$data['id'], PDO::PARAM_INT);

            if ($stmt->execute()) {
                return ["success" => true, "message" => "Livre mis à jour !"];
            }
        } catch (PDOException $e) {
            return ["success" => false, "message" => "Erreur SQL : " . $e->getMessage()];
        }
    }

    public function delete($id) {
        $query = "DELETE FROM books WHERE id = :id";
        try {
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            if ($stmt->execute()) return ["success" => true];
        } catch (PDOException $e) {
            return ["success" => false, "message" => $e->getMessage()];
        }
    }
}
