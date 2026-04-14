<?php
/**
 * =====================================================
 * Lina Travel - REST API
 * Connecte le frontend (HTML/JS) à la base de données MySQL
 * =====================================================
 */

// CORS & Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ===== CONFIGURATION =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'lina_travel');
define('DB_USER', 'root');
define('DB_PASS', '');

// ===== PDO CONNECTION =====
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

function sanitize($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function mapHotel($h) {
    return [
        'id' => (int)$h['id'],
        'name' => $h['nom'],
        'city' => $h['ville_nom'] ?? $h['ville_id'],
        'stars' => (int)$h['etoiles'],
        'price' => (float)$h['prix_nuit'],
        'en_promo' => (int)($h['en_promo'] ?? 0),
        'prix_promo' => $h['prix_promo'] ? (float)$h['prix_promo'] : null,
        'rooms' => (int)$h['nb_chambres'],
        'desc' => $h['description'] ?? '',
        'amenities' => $h['equipements'] ?? '',
        'img' => $h['image'] ?? 'images/hotels/default.jpg',
        'status' => $h['statut'] ?? 'active',
        'rating' => (float)($h['rating'] ?? 4.0),
        'address' => $h['adresse'] ?? ''
    ];
}

function mapVoyage($v) {
    return [
        'id' => (int)$v['id'],
        'name' => $v['nom'],
        'destination' => $v['destination'],
        'country' => $v['pays'] ?? '',
        'duration' => (int)$v['duree_jours'],
        'price' => (float)$v['prix'],
        'en_promo' => (int)($v['en_promo'] ?? 0),
        'prix_promo' => $v['prix_promo'] ? (float)$v['prix_promo'] : null,
        'desc' => $v['description'] ?? '',
        'includes' => $v['inclut'] ?? '',
        'img' => $v['image'] ?? '',
        'places' => (int)($v['places_disponibles'] ?? 30),
        'status' => $v['statut'] ?? 'active'
    ];
}

// ===== ROUTING =====
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'hotels': getHotels(); break;
    case 'hotel': getHotel(); break;
    case 'search_hotels': searchHotels(); break;
    case 'cities': getCities(); break;
    case 'destinations': getDestinations(); break;
    case 'services': getServices(); break;
    case 'stats': getStats(); break;
    case 'create_reservation': createReservation(); break;
    case 'submit_contact': submitContact(); break;
    case 'search_billets': searchBillets(); break;
    case 'book_billet': bookBillet(); break;
    case 'voyages': getVoyages(); break;
    case 'faq': getFAQ(); break;
    default:
        jsonResponse(['success' => false, 'error' => 'Unknown action', 'available' => [
            'hotels', 'hotel', 'search_hotels', 'cities', 'destinations', 'services',
            'stats', 'create_reservation', 'submit_contact', 'search_billets', 'book_billet', 'voyages', 'faq'
        ]], 400);
}

// ===== ENDPOINTS =====

function getHotels() {
    try {
        $stmt = getDB()->query("SELECT h.*, v.nom AS ville_nom FROM hotels h JOIN villes v ON h.ville_id = v.id WHERE h.statut = 'active' ORDER BY h.etoiles DESC, h.prix_nuit ASC");
        $hotels = $stmt->fetchAll();
        jsonResponse(['success' => true, 'data' => array_map('mapHotel', $hotels)]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function getHotel() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) jsonResponse(['success' => false, 'error' => 'Invalid hotel ID'], 400);
    try {
        $stmt = getDB()->prepare("SELECT h.*, v.nom AS ville_nom FROM hotels h JOIN villes v ON h.ville_id = v.id WHERE h.id = ?");
        $stmt->execute([$id]);
        $hotel = $stmt->fetch();
        if (!$hotel) jsonResponse(['success' => false, 'error' => 'Hotel not found'], 404);
        jsonResponse(['success' => true, 'data' => mapHotel($hotel)]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function searchHotels() {
    $city = $_GET['city'] ?? '';
    $stars = intval($_GET['stars'] ?? 0);
    $priceMax = floatval($_GET['price_max'] ?? 0);
    $search = $_GET['search'] ?? '';
    $db = getDB();

    try {
        // Try stored procedure first
        $stmt = $db->prepare("CALL sp_search_hotels(?, ?, ?, ?)");
        $stmt->execute([$city ?: null, $stars ?: null, $priceMax > 0 ? $priceMax : null, $search ?: null]);
        $hotels = $stmt->fetchAll();
        $stmt->closeCursor();
    } catch (PDOException $e) {
        // Fallback to direct query
        try {
            $sql = "SELECT h.*, v.nom AS ville_nom FROM hotels h JOIN villes v ON h.ville_id = v.id WHERE h.statut = 'active'";
            $params = [];
            if ($city) { $sql .= " AND v.nom = ?"; $params[] = $city; }
            if ($stars) { $sql .= " AND h.etoiles = ?"; $params[] = $stars; }
            if ($priceMax > 0) { $sql .= " AND h.prix_nuit <= ?"; $params[] = $priceMax; }
            if ($search) { $sql .= " AND (h.nom LIKE ? OR v.nom LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
            $sql .= " ORDER BY h.etoiles DESC, h.prix_nuit ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $hotels = $stmt->fetchAll();
        } catch (PDOException $e2) {
            jsonResponse(['success' => false, 'error' => $e2->getMessage()], 500);
        }
    }
    jsonResponse(['success' => true, 'data' => array_map('mapHotel', $hotels ?? [])]);
}

function getCities() {
    try {
        $cities = getDB()->query("SELECT * FROM villes WHERE active = 1 ORDER BY nom")->fetchAll();
        jsonResponse(['success' => true, 'data' => $cities]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function getDestinations() {
    try {
        $destinations = getDB()->query("
            SELECT v.*, COUNT(h.id) AS nb_hotels
            FROM villes v
            LEFT JOIN hotels h ON h.ville_id = v.id AND h.statut = 'active'
            WHERE v.active = 1
            GROUP BY v.id
            ORDER BY nb_hotels DESC, v.nom ASC
        ")->fetchAll();

        $result = array_map(function($d) {
            return [
                'id' => (int)$d['id'],
                'name' => $d['nom'],
                'region' => $d['region'] ?? '',
                'desc' => $d['description'] ?? '',
                'img' => $d['image'] ?? 'images/destinations/default.jpg',
                'count' => (int)$d['nb_hotels']
            ];
        }, $destinations);

        jsonResponse(['success' => true, 'data' => $result]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function getServices() {
    try {
        $services = getDB()->query("SELECT * FROM services WHERE actif = 1 ORDER BY id")->fetchAll();
        jsonResponse(['success' => true, 'data' => $services]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function getStats() {
    $db = getDB();
    try {
        $nbHotels = $db->query("SELECT COUNT(*) FROM hotels WHERE statut='active'")->fetchColumn();
        $nbClients = $db->query("SELECT COUNT(*) FROM clients WHERE actif=1")->fetchColumn();
        $nbVilles = $db->query("SELECT COUNT(*) FROM villes WHERE active=1")->fetchColumn();
        jsonResponse(['success' => true, 'data' => [
            'hotels' => (int)$nbHotels,
            'clients' => max((int)$nbClients, 2500),
            'destinations' => max((int)$nbVilles, 15),
            'support' => '24/7'
        ]]);
    } catch (PDOException $e) {
        jsonResponse(['success' => true, 'data' => ['hotels' => 12, 'clients' => 2500, 'destinations' => 15, 'support' => '24/7']]);
    }
}

function createReservation() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $db = getDB();
    try {
        $db->beginTransaction();

        // Find or create client
        $clientEmail = sanitize($data['email'] ?? '');
        $stmt = $db->prepare("SELECT id FROM clients WHERE email = ?");
        $stmt->execute([$clientEmail]);
        $client = $stmt->fetch();

        if ($client) {
            $clientId = $client['id'];
        } else {
            $stmt = $db->prepare("INSERT INTO clients (nom, email, telephone, pays) VALUES (?, ?, ?, 'Tunisie')");
            $stmt->execute([sanitize($data['name'] ?? ''), $clientEmail, sanitize($data['phone'] ?? '')]);
            $clientId = $db->lastInsertId();
        }

        $hotelId = intval($data['hotel_id'] ?? 0);
        $dateFrom = sanitize($data['date_from'] ?? '');
        $dateTo = sanitize($data['date_to'] ?? '');
        $persons = intval($data['persons'] ?? 1);
        $notes = sanitize($data['notes'] ?? '');

        // Get hotel price
        $stmt = $db->prepare("SELECT prix_nuit FROM hotels WHERE id = ? AND statut = 'active'");
        $stmt->execute([$hotelId]);
        $hotel = $stmt->fetch();
        if (!$hotel) { $db->rollBack(); jsonResponse(['success' => false, 'error' => 'Hotel not found'], 404); }

        $pricePerNight = (float)$hotel['prix_nuit'];
        $nights = max(1, (strtotime($dateTo) - strtotime($dateFrom)) / 86400);
        $rooms = max(1, ceil($persons / 2));
        $total = $nights * $pricePerNight * $rooms;

        $stmt = $db->prepare("INSERT INTO reservations (client_id, hotel_id, date_arrivee, date_depart, nb_personnes, nb_chambres, type_chambre, prix_nuit, nb_nuits, total, statut, notes, source) VALUES (?, ?, ?, ?, ?, ?, 'standard', ?, ?, ?, 'pending', ?, 'site_web')");
        $stmt->execute([$clientId, $hotelId, $dateFrom, $dateTo, $persons, $rooms, $pricePerNight, $nights, $total, $notes]);

        $reservationId = $db->lastInsertId();
        $db->commit();

        jsonResponse(['success' => true, 'data' => [
            'id' => $reservationId, 'total' => $total, 'nights' => $nights,
            'price_per_night' => $pricePerNight, 'rooms' => $rooms
        ]]);
    } catch (PDOException $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function submitContact() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    try {
        $stmt = getDB()->prepare("INSERT INTO messages_contact (nom, email, sujet, message, statut) VALUES (?, ?, ?, ?, 'nouveau')");
        $stmt->execute([sanitize($data['name'] ?? ''), sanitize($data['email'] ?? ''), sanitize($data['subject'] ?? ''), sanitize($data['message'] ?? '')]);
        jsonResponse(['success' => true, 'data' => ['id' => getDB()->lastInsertId()]]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function searchBillets() {
    $from = sanitize($_GET['from'] ?? '');
    $to = sanitize($_GET['to'] ?? '');
    $type = sanitize($_GET['type'] ?? 'avion');
    $date = sanitize($_GET['date'] ?? '');

    if ($from === $to) jsonResponse(['success' => false, 'error' => 'Same departure and arrival'], 400);

    $companies = ['avion' => ['Tunisair', 'Nouvelair', 'Air France', 'Transavia'], 'train' => ['SNCFT'], 'bus' => ['SRTTT', 'ECT']];
    $basePrice = $type === 'avion' ? 250 : ($type === 'train' ? 35 : 25);
    $compList = $companies[$type] ?? $companies['avion'];

    $results = [];
    foreach ($compList as $i => $comp) {
        $h = (6 + $i * 3) % 23;
        $duration = $type === 'avion' ? (1.5 + $i * 0.5) : ($type === 'train' ? (3 + $i * 1.5) : (4 + $i * 2));
        $price = round($basePrice + $i * 50 + rand(0, 30));
        $results[] = [
            'company' => $comp, 'departure' => sprintf('%02d:%02d', $h, rand(0,1) * 30),
            'duration' => number_format($duration, 1), 'price' => $price,
            'type' => $type, 'from' => $from, 'to' => $to, 'date' => $date
        ];
    }
    usort($results, fn($a, $b) => $a['price'] - $b['price']]);
    jsonResponse(['success' => true, 'data' => $results]);
}

function bookBillet() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $db = getDB();
    try {
        $db->beginTransaction();

        $clientEmail = sanitize($data['email'] ?? '');
        $stmt = $db->prepare("SELECT id FROM clients WHERE email = ?");
        $stmt->execute([$clientEmail]);
        $client = $stmt->fetch();
        if ($client) {
            $clientId = $client['id'];
        } else {
            $stmt = $db->prepare("INSERT INTO clients (nom, email, telephone, pays) VALUES (?, ?, ?, 'Tunisie')");
            $stmt->execute([sanitize($data['name'] ?? ''), $clientEmail, sanitize($data['phone'] ?? '')]);
            $clientId = $db->lastInsertId();
        }

        $price = floatval($data['price'] ?? 0);
        $nbPassagers = intval($data['passengers'] ?? 1);
        $total = $price * $nbPassagers;
        $code = 'PNR-' . strtoupper(substr(md5(uniqid()), 0, 6));

        $stmt = $db->prepare("INSERT INTO billets (client_id, type_transport, compagnie, ville_depart, ville_arrivee, date_depart, heure_depart, duree, classe, nb_passagers, prix_unitaire, total, statut, code_reservation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'economique', ?, ?, ?, 'pending', ?)");
        $stmt->execute([$clientId, sanitize($data['type'] ?? 'avion'), sanitize($data['company'] ?? ''), sanitize($data['from'] ?? ''), sanitize($data['to'] ?? ''), sanitize($data['date'] ?? date('Y-m-d')), sanitize($data['departure_time'] ?? '08:00'), floatval($data['duration'] ?? 2), $nbPassagers, $price, $total, $code]);

        $db->commit();
        jsonResponse(['success' => true, 'data' => ['id' => $db->lastInsertId(), 'code' => $code, 'total' => $total]]);
    } catch (PDOException $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function getVoyages() {
    try {
        $voyages = getDB()->query("SELECT * FROM voyages_organises WHERE statut = 'active' ORDER BY en_promo DESC, prix ASC")->fetchAll();
        jsonResponse(['success' => true, 'data' => array_map('mapVoyage', $voyages)]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

function getFAQ() {
    jsonResponse(['success' => true, 'data' => [
        ['q' => 'Comment réserver un hôtel?', 'a' => "Parcourez notre liste d'hôtels, filtrez par ville, étoiles ou prix, puis cliquez sur 'Réserver' sur l'hôtel de votre choix. Remplissez le formulaire et votre réservation sera confirmée."],
        ['q' => 'Quelles sont les méthodes de paiement acceptées?', 'a' => 'Nous acceptons les cartes bancaires (Visa, Mastercard), les virements bancaires et le paiement en espèces à notre agence.'],
        ['q' => 'Puis-je annuler ma réservation?', 'a' => "Oui, l'annulation est gratuite jusqu'à 48h avant la date d'arrivée. Au-delà, des frais peuvent s'appliquer selon l'hôtel."],
        ['q' => 'Comment contacter le service client?', 'a' => 'Par téléphone au +216 71 123 456 (24/7), par email à contact@linatravel.tn, ou via notre chat en direct disponible sur le site.'],
        ['q' => 'Proposez-vous des transferts aéroport?', 'a' => 'Oui! Nous proposons des transferts privés depuis et vers tous les aéroports de Tunisie à partir de 40 DT.']
    ]]);
}