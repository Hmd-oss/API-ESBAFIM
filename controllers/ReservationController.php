<?php
class ReservationController {
    private $db;

    public function __construct($db) { 
        $this->db = $db; 
    }

    // 1. LISTE GLOBALE (Pour l'Admin)
    public function getAll() {
        $query = "SELECT r.*, b.title as book_title FROM reservations r 
                  JOIN books b ON r.book_id = b.id 
                  ORDER BY r.reservation_date ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // 2. NOUVEAU : LISTE PAR UTILISATEUR (Pour le User Dashboard)
    public function getByUser($user_matricule) {
        $query = "SELECT r.*, b.title as book_title, b.cover 
                  FROM reservations r 
                  JOIN books b ON r.book_id = b.id 
                  WHERE r.user_matricule = :matricule 
                  ORDER BY r.reservation_date ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':matricule' => $user_matricule]);
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // 3. CRÉER UNE RÉSERVATION (POST)
    public function create($data) {
        if (empty($data['book_id']) || empty($data['user_matricule'])) {
            return ["success" => false, "message" => "Données incomplètes"];
        }

        // Si user_name n'est pas fourni (cas du User en direct), on met une valeur par défaut ou on gère
        $user_name = $data['user_name'] ?? 'Utilisateur';
        $reservation_date = !empty($data['reservation_date']) ? $data['reservation_date'] : date('Y-m-d');
        $priority = $data['priority'] ?? 'Normale';

        $query = "INSERT INTO reservations (book_id, user_name, user_matricule, reservation_date, priority, status) 
                  VALUES (:book_id, :user_name, :user_matricule, :reservation_date, :priority, 'En attente')";
        
        $stmt = $this->db->prepare($query);
        $res = $stmt->execute([
            ':book_id' => $data['book_id'],
            ':user_name' => $user_name,
            ':user_matricule' => $data['user_matricule'],
            ':reservation_date' => $reservation_date,
            ':priority' => $priority
        ]);
        return ["success" => $res, "message" => $res ? "Réservation effectuée" : "Erreur lors de la réservation"];
    }

    // 4. MODIFIER UNE RÉSERVATION (PUT)
    public function update($data) {
        if (empty($data['id'])) return ["success" => false, "message" => "ID manquant"];

        $query = "UPDATE reservations SET 
                    book_id = :book_id, 
                    user_name = :user_name, 
                    user_matricule = :user_matricule, 
                    reservation_date = :reservation_date, 
                    priority = :priority 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $res = $stmt->execute([
            ':book_id' => $data['book_id'],
            ':user_name' => $data['user_name'],
            ':user_matricule' => $data['user_matricule'],
            ':reservation_date' => $data['reservation_date'],
            ':priority' => $data['priority'],
            ':id' => $data['id']
        ]);
        return ["success" => $res, "message" => "Réservation mise à jour"];
    }

    // 5. SUPPRIMER / ANNULER (DELETE)
    public function delete($id) {
        if (!$id) return ["success" => false, "message" => "ID manquant"];
        $stmt = $this->db->prepare("DELETE FROM reservations WHERE id = ?");
        $res = $stmt->execute([$id]);
        return ["success" => $res, "message" => $res ? "Réservation annulée" : "Erreur lors de l'annulation"];
    }
}
