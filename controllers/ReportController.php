<?php
class ReportController {
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function getStats() {
        // 1. Répartition par catégories
        $catQuery = "SELECT c.name, COUNT(b.id) as total 
                     FROM categories c 
                     LEFT JOIN books b ON c.id = b.category_id 
                     GROUP BY c.id";
        $catStmt = $this->db->prepare($catQuery);
        $catStmt->execute();
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Top 5 des livres les plus empruntés
        $topQuery = "SELECT b.title, COUNT(l.id) as count 
                     FROM loans l 
                     JOIN books b ON l.book_id = b.id 
                     GROUP BY l.book_id 
                     ORDER BY count DESC LIMIT 5";
        $topStmt = $this->db->prepare($topQuery);
        $topStmt->execute();
        $topBooks = $topStmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Fréquentation mensuelle (Prêts des 6 derniers mois)
        // Utilise loan_date pour compter l'activité par mois
        $freqQuery = "SELECT DATE_FORMAT(loan_date, '%b') as month, COUNT(*) as count 
                      FROM loans 
                      WHERE loan_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                      GROUP BY month 
                      ORDER BY loan_date ASC";
        $freqStmt = $this->db->prepare($freqQuery);
        $freqStmt->execute();
        $attendance = $freqStmt->fetchAll(PDO::FETCH_ASSOC);

        // 4. Derniers mouvements (Pour le Dashboard)
        $recentQuery = "SELECT l.user_name, b.title, l.status, l.loan_date 
                        FROM loans l 
                        JOIN books b ON l.book_id = b.id 
                        ORDER BY l.id DESC LIMIT 4";
        $recentStmt = $this->db->prepare($recentQuery);
        $recentStmt->execute();
        $recent = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

        // 5. Stats générales et calcul des retards
        $countBooks = $this->db->query("SELECT COUNT(*) FROM books")->fetchColumn();
        $countLoans = $this->db->query("SELECT COUNT(*) FROM loans WHERE status = 'En cours' OR status = 'En retard'")->fetchColumn();
        $countUsers = $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        
        $countDelays = $this->db->query("SELECT COUNT(*) FROM loans 
                                         WHERE status = 'En retard' 
                                         OR (status = 'En cours' AND due_date < CURDATE())")->fetchColumn();

        echo json_encode([
            "success" => true,
            "data" => [
                "categories" => $categories,
                "topBooks" => $topBooks,
                "attendance" => $attendance, // Données pour le BarChart
                "recent" => $recent,
                "summary" => [
                    "books" => $countBooks,
                    "loans" => $countLoans,
                    "users" => $countUsers,
                    "delays" => $countDelays
                ]
            ]
        ]);
    }
}
