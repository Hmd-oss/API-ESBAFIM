<?php
class Book {
    private $conn;
    private $table_name = "books";

    public $id;
    public $title;
    public $isbn; 
    public $image_url; // AJOUTÉ : Pour stocker le nom du fichier image
    public $author_id;
    public $category_id;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function read() {
        // Sélection de b.isbn ET b.image_url pour que React reçoive les deux
        $query = "SELECT b.id, b.title, b.isbn, b.image_url, b.author_id, b.category_id, b.status, 
                         a.name as author_name, 
                         c.name as category_name 
                  FROM " . $this->table_name . " b
                  LEFT JOIN authors a ON b.author_id = a.id
                  LEFT JOIN categories c ON b.category_id = c.id
                  ORDER BY b.id DESC";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
