<?php
// 1. HEADERS CORS
header("Access-Control-Allow-Origin: *"); 
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// 3. INCLUDES
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../controllers/AuthorController.php';
require_once __DIR__ . '/../controllers/CategoryController.php';
require_once __DIR__ . '/../controllers/BookController.php';
require_once __DIR__ . '/../controllers/LoanController.php';
require_once __DIR__ . '/../controllers/ReservationController.php'; 
require_once __DIR__ . '/../controllers/ReportController.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(["success" => false, "message" => "Erreur de connexion à la base de données"]);
    exit();
}

// 4. ROUTAGE
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/'); 
$uri_segments = explode('/', $uri);
$endpoint = end($uri_segments); 

$data = json_decode(file_get_contents("php://input"), true);

// --- 5. AUTH / USERS ---
if ($endpoint === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController($db);
    echo json_encode($auth->login($data));
    exit();
} 

if (in_array($endpoint, ['users', 'utilisateurs', 'register'])) {
    $auth = new AuthController($db); 
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $db->prepare("SELECT id, name, first_name, email, registration_number, role, avatar FROM users ORDER BY id DESC");
        $stmt->execute();
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } 
    else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode($auth->register($data));
    }
    else if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        $query = "UPDATE users SET name=:n, first_name=:f, email=:e, registration_number=:reg, role=:r WHERE id=:id";
        $stmt = $db->prepare($query);
        $res = $stmt->execute([
            ':n' => $data['name'], ':f' => $data['first_name'], ':e' => $data['email'],
            ':reg' => $data['registration_number'], ':r' => $data['role'], ':id' => $data['id']
        ]);
        echo json_encode(["success" => $res]);
    }
    else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $res = $stmt->execute([$id]);
            echo json_encode(["success" => $res]);
        }
    }
    exit();
}

// --- 6. AUTEURS ---
if ($endpoint === 'authors') {
    $authorCtrl = new AuthorController($db);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') { $authorCtrl->getAll(); } 
    else if ($_SERVER['REQUEST_METHOD'] === 'POST') { echo json_encode($authorCtrl->create($data)); }
    else if ($_SERVER['REQUEST_METHOD'] === 'PUT') { echo json_encode($authorCtrl->update($data)); }
    else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') { echo json_encode($authorCtrl->delete($_GET['id'] ?? null)); }
    exit();
}

// --- 7. CATÉGORIES ---
if ($endpoint === 'categories') {
    $catCtrl = new CategoryController($db);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') { $catCtrl->getAll(); } 
    else if ($_SERVER['REQUEST_METHOD'] === 'POST') { echo json_encode($catCtrl->create($data)); }
    else if ($_SERVER['REQUEST_METHOD'] === 'PUT') { echo json_encode($catCtrl->update($data)); }
    else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') { echo json_encode($catCtrl->delete($_GET['id'] ?? null)); }
    exit();
}

// --- 8. LIVRES ---
if ($endpoint === 'books' || $endpoint === 'livres') {
    $bookCtrl = new BookController($db);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') { $bookCtrl->getAll(); } 
    else if ($_SERVER['REQUEST_METHOD'] === 'POST') { echo json_encode($bookCtrl->create($data)); }
    else if ($_SERVER['REQUEST_METHOD'] === 'PUT') { echo json_encode($bookCtrl->update($data)); }
    else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') { echo json_encode($bookCtrl->delete($_GET['id'] ?? null)); }
    exit();
}

// --- 9. EMPRUNTS (LOANS) ---
if ($endpoint === 'loans') {
    $loanCtrl = new LoanController($db);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // CORRECTION : On accepte 'matricule' (React) ou 'user_matricule'
        $matricule = $_GET['matricule'] ?? $_GET['user_matricule'] ?? null;
        if ($matricule) {
            $loanCtrl->getByUser($matricule); 
        } else {
            $loanCtrl->getAll(); 
        }
    } 
    else if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
        echo json_encode($loanCtrl->create($data)); 
    }
    else if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        if (isset($data['id']) && count($data) === 1) { 
            echo json_encode($loanCtrl->returnBook($data['id'])); 
        } 
        else { 
            echo json_encode($loanCtrl->update($data)); 
        }
    }
    else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') { 
        echo json_encode($loanCtrl->delete($_GET['id'] ?? null)); 
    }
    exit();
}

// --- 10. RÉSERVATIONS ---
if ($endpoint === 'reservations') {
    $resCtrl = new ReservationController($db);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // CORRECTION : On accepte 'matricule' (React) ou 'user_matricule'
        $matricule = $_GET['matricule'] ?? $_GET['user_matricule'] ?? null;
        if ($matricule) {
            $resCtrl->getByUser($matricule); 
        } else {
            $resCtrl->getAll(); 
        }
    } 
    else if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
        echo json_encode($resCtrl->create($data)); 
    }
    else if ($_SERVER['REQUEST_METHOD'] === 'PUT') { 
        echo json_encode($resCtrl->update($data)); 
    }
    else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') { 
        echo json_encode($resCtrl->delete($_GET['id'] ?? null)); 
    }
    exit();
}

// --- 11. RAPPORTS ---
if ($endpoint === 'reports') {
    $reportCtrl = new ReportController($db);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') { $reportCtrl->getStats(); }
    exit();
}

http_response_code(404);
echo json_encode(["success" => false, "message" => "Endpoint non reconnu"]);
