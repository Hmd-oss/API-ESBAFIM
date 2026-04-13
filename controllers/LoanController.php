<?php
class LoanController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // 1. LISTE DES EMPRUNTS (Admin voit tout)
    public function getAll() {
        $query = "SELECT l.*, b.title as book_title 
                  FROM loans l 
                  JOIN books b ON l.book_id = b.id 
                  ORDER BY l.loan_date DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // 2. NOUVEAU : LISTE DES EMPRUNTS D'UN USER SPÉCIFIQUE
    public function getByUser($user_matricule) {
        $query = "SELECT l.*, b.title as book_title, b.cover 
                  FROM loans l 
                  JOIN books b ON l.book_id = b.id 
                  WHERE l.user_matricule = :matricule 
                  ORDER BY l.loan_date DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':matricule' => $user_matricule]);
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // 3. ENREGISTRER UN EMPRUNT (Utilisé par User et Admin)
    public function create($data) {
        if (empty($data['book_id']) || empty($data['user_matricule'])) {
            return ["success" => false, "message" => "Données incomplètes"];
        }

        // Si user_name n'est pas envoyé (cas du User qui l'emprunte lui-même), 
        // on pourrait le récupérer en DB via le matricule
        $user_name = $data['user_name'] ?? 'Utilisateur'; 
        $loan_date = !empty($data['loan_date']) ? $data['loan_date'] : date('Y-m-d');
        $due_date = !empty($data['due_date']) ? $data['due_date'] : date('Y-m-d', strtotime('+14 days')); 

        $query = "INSERT INTO loans (book_id, user_name, user_matricule, loan_date, due_date, status) 
                  VALUES (:book_id, :user_name, :user_matricule, :loan_date, :due_date, 'En cours')";
        
        $stmt = $this->db->prepare($query);
        
        if($stmt->execute([
            ':book_id'        => $data['book_id'],
            ':user_name'      => $user_name,
            ':user_matricule' => $data['user_matricule'],
            ':loan_date'      => $loan_date,
            ':due_date'       => $due_date
        ])) {
            $updateBook = $this->db->prepare("UPDATE books SET status = 'Emprunté' WHERE id = :id");
            $updateBook->execute([':id' => $data['book_id']]);
            
            return ["success" => true, "message" => "Emprunt enregistré"];
        }
        return ["success" => false, "message" => "Erreur lors de l'emprunt"];
    }

    // 4. RETOUR RAPIDE
    public function returnBook($loan_id) {
        if (!$loan_id) return ["success" => false, "message" => "ID manquant"];

        $stmt = $this->db->prepare("SELECT book_id FROM loans WHERE id = :id");
        $stmt->execute([':id' => $loan_id]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($loan) {
            $query = "UPDATE loans SET status = 'Rendu', return_date = CURDATE() WHERE id = :id";
            $updateLoan = $this->db->prepare($query);
            
            if ($updateLoan->execute([':id' => $loan_id])) {
                $updateBook = $this->db->prepare("UPDATE books SET status = 'Disponible' WHERE id = :id");
                $updateBook->execute([':id' => $loan['book_id']]);
                return ["success" => true, "message" => "Livre rendu"];
            }
        }
        return ["success" => false, "message" => "Erreur lors du retour"];
    }

    // 5. MODIFICATION COMPLÈTE
    public function update($data) {
        if (empty($data['id'])) return ["success" => false, "message" => "ID manquant"];

        $query = "UPDATE loans SET 
                    book_id = :book_id, 
                    user_name = :user_name,
                    user_matricule = :user_matricule,
                    loan_date = :loan_date,
                    due_date = :due_date,
                    status = :status 
                  WHERE id = :id";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':book_id'        => $data['book_id'],
                ':user_name'      => $data['user_name'],
                ':user_matricule' => $data['user_matricule'],
                ':loan_date'      => $data['loan_date'],
                ':due_date'       => $data['due_date'],
                ':status'         => $data['status'],
                ':id'             => $data['id']
            ]);

            $newStatus = ($data['status'] === 'Rendu') ? 'Disponible' : 'Emprunté';
            $updateBook = $this->db->prepare("UPDATE books SET status = :status WHERE id = :id");
            $updateBook->execute([':status' => $newStatus, ':id' => $data['book_id']]);
            
            return ["success" => true, "message" => "Emprunt mis à jour"];
        } catch (PDOException $e) {
            return ["success" => false, "message" => "Erreur : " . $e->getMessage()];
        }
    }

    // 6. SUPPRESSION
    public function delete($id) {
        if (!$id) return ["success" => false, "message" => "ID manquant"];

        $stmt = $this->db->prepare("SELECT book_id, status FROM loans WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($loan && $loan['status'] !== 'Rendu') {
            $updateBook = $this->db->prepare("UPDATE books SET status = 'Disponible' WHERE id = :id");
            $updateBook->execute([':id' => $loan['book_id']]);
        }

        $stmt = $this->db->prepare("DELETE FROM loans WHERE id = :id");
        if ($stmt->execute([':id' => $id])) {
            return ["success" => true, "message" => "Emprunt supprimé"];
        }
        return ["success" => false, "message" => "Erreur lors de la suppression"];
    }
}
