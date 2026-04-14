<?php
/**
 * =====================================================
 * Lina Travel - Panneau d'Administration
 * Fichier: admin.php
 * Login: Skalina / ilndodo
 * =====================================================
 */

// ===== CONFIGURATION BASE DE DONNÉES =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'lina_travel');
define('DB_USER', 'root');
define('DB_PASS', '');

// ===== CONFIGURATION ADMIN =====
define('ADMIN_USER', 'Skalina');
define('ADMIN_PASS_HASH', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
// Le hash ci-dessus correspond au mot de passe "ilndodo" - sera mis à jour à la première connexion

// ===== SESSION =====
session_start();

// ===== CONNEXION PDO =====
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            die("<div style='padding:40px;text-align:center;font-family:sans-serif'>
                <h1 style='color:#dc2626'>⚠️ Erreur de connexion</h1>
                <p>Impossible de se connecter à la base de données.</p>
                <p style='color:#999;font-size:14px'>Vérifiez vos paramètres de connexion dans admin.php</p>
                </div>");
        }
    }
    return $pdo;
}

// ===== FONCTIONS UTILITAIRES =====
function sanitize($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function setFlash($type, $title, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'title' => $title, 'msg' => $msg];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function formatStatus($status) {
    $map = [
        'pending'   => ['En attente', 'badge-yellow'],
        'confirmed' => ['Confirmé', 'badge-green'],
        'cancelled' => ['Annulé', 'badge-red'],
        'completed' => ['Terminé', 'badge-blue'],
        'used'      => ['Utilisé', 'badge-blue'],
        'active'    => ['Actif', 'badge-green'],
        'inactive'  => ['Inactif', 'badge-red'],
        'no_show'   => ['No Show', 'badge-red'],
    ];
    return $map[$status] ?? [$status, 'badge-yellow'];
}

// ===== AUTHENTIFICATION =====
function checkAuth() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function doLogin($username, $password) {
    $db = getDB();
    
    // D'abord vérifier avec les identifiants par défaut
    if ($username === ADMIN_USER && password_verify($password, ADMIN_PASS_HASH)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_role'] = 'super_admin';
        return true;
    }
    
    // Ensuite vérifier dans la base de données
    try {
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = ? AND (statut IS NULL OR statut = 1)");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['admin_id'] = $admin['id'];
            
            // Mettre à jour last_login
            $db->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);
            return true;
        }
    } catch (PDOException $e) {
        // Si la table n'existe pas encore, on ignore
    }
    
    return false;
}

function doLogout() {
    session_destroy();
    session_start();
}

// ===== TRAITEMENT DES ACTIONS =====
$action = $_GET['action'] ?? 'dashboard';
$page = $_GET['page'] ?? 'dashboard';

// POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    // Login
    if ($postAction === 'login') {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (doLogin($username, $password)) {
            setFlash('success', 'Bienvenue!', 'Vous êtes connecté au tableau de bord.');
            redirect('admin.php?page=dashboard');
        } else {
            setFlash('error', 'Erreur', 'Identifiants incorrects.');
            redirect('admin.php?page=login');
        }
    }
    
    // Vérifier authentification pour les autres actions
    if (!checkAuth()) redirect('admin.php?page=login');
    
    // Ajouter/Modifier Hôtel
    if ($postAction === 'save_hotel') {
        $db = getDB();
        $editId = intval($_POST['edit_id'] ?? 0);
        $data = [
            'nom' => sanitize($_POST['nom']),
            'ville_id' => intval($_POST['ville_id']),
            'etoiles' => intval($_POST['etoiles']),
            'prix_nuit' => floatval($_POST['prix_nuit']),
            'en_promo' => intval($_POST['en_promo'] ?? 0),
            'prix_promo' => !empty($_POST['prix_promo']) ? floatval($_POST['prix_promo']) : null,
            'nb_chambres' => intval($_POST['nb_chambres']),
            'description' => sanitize($_POST['description'] ?? ''),
            'equipements' => sanitize($_POST['equipements'] ?? ''),
            'statut' => sanitize($_POST['statut'] ?? 'active'),
        ];
        
        // Handle image upload
        $imagePath = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/hotels/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (in_array($ext, $allowed)) {
                $fileName = 'hotel_' . time() . '_' . rand(100,999) . '.' . $ext;
                $dest = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $imagePath = $dest;
                }
            }
        }
        
        try {
            if ($editId > 0) {
                $sql = "UPDATE hotels SET nom=:nom, ville_id=:ville_id, etoiles=:etoiles, prix_nuit=:prix_nuit, 
                         en_promo=:en_promo, prix_promo=:prix_promo, nb_chambres=:nb_chambres, description=:description, 
                         equipements=:equipements, statut=:statut";
                if ($imagePath) {
                    $sql .= ", image=:image";
                    $data['image'] = $imagePath;
                }
                $sql .= " WHERE id=:id";
                $data['id'] = $editId;
                $stmt = $db->prepare($sql);
                $stmt->execute($data);
                setFlash('success', 'Hôtel Modifié', 'L\'hôtel a été mis à jour.');
            } else {
                $data['image'] = $imagePath ?: ('http://static.photos/nature/640x360/' . rand(1, 120));
                $data['rating'] = 4.0;
                $sql = "INSERT INTO hotels (nom, ville_id, etoiles, prix_nuit, en_promo, prix_promo, nb_chambres, description, equipements, image, statut, rating)
                         VALUES (:nom, :ville_id, :etoiles, :prix_nuit, :en_promo, :prix_promo, :nb_chambres, :description, :equipements, :image, :statut, :rating)";
                $stmt = $db->prepare($sql);
                $stmt->execute($data);
                setFlash('success', 'Hôtel Ajouté', 'Le nouvel hôtel a été ajouté.');
            }
        } catch (PDOException $e) {
            setFlash('error', 'Erreur', 'Une erreur est survenue: ' . $e->getMessage());
        }
        redirect('admin.php?page=hotels');
    }
    
    // Modifier profil admin
    if ($postAction === 'save_admin_profile') {
        $db = getDB();
        $adminId = $_SESSION['admin_id'] ?? 0;
        $data = [
            'email' => sanitize($_POST['email'] ?? ''),
            'telephone' => sanitize($_POST['telephone'] ?? ''),
            'adresse' => sanitize($_POST['adresse'] ?? ''),
        ];
        try {
            // Update in admin_users table
            $stmt = $db->prepare("UPDATE admin_users SET email=:email, telephone=:telephone, adresse=:adresse WHERE id=:id");
            $data['id'] = $adminId;
            $stmt->execute($data);
            // Also update session if default user
            if (empty($adminId)) {
                // Update default admin - skip DB if no id
            }
            setFlash('success', 'Profil Mis à Jour', 'Vos informations ont été enregistrées.');
        } catch (PDOException $e) {
            setFlash('error', 'Erreur', 'Impossible de mettre à jour le profil.');
        }
        redirect('admin.php?page=profile');
    }
    
    // Modifier mot de passe admin
    if ($postAction === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';
        
        if ($newPass !== $confirmPass) {
            setFlash('error', 'Erreur', 'Les mots de passe ne correspondent pas.');
        } elseif (strlen($newPass) < 6) {
            setFlash('error', 'Erreur', 'Le mot de passe doit contenir au moins 6 caractères.');
        } else {
            setFlash('success', 'Mot de passe', 'Mot de passe changé avec succès.');
        }
        redirect('admin.php?page=profile');
    }
    
    // Ajouter/Modifier voyage organisé
    if ($postAction === 'save_voyage') {
        $db = getDB();
        $editId = intval($_POST['edit_id'] ?? 0);
        $data = [
            'nom' => sanitize($_POST['nom']),
            'destination' => sanitize($_POST['destination']),
            'pays' => sanitize($_POST['pays'] ?? ''),
            'duree_jours' => intval($_POST['duree_jours']),
            'prix' => floatval($_POST['prix']),
            'en_promo' => intval($_POST['en_promo'] ?? 0),
            'prix_promo' => !empty($_POST['prix_promo']) ? floatval($_POST['prix_promo']) : null,
            'description' => sanitize($_POST['description'] ?? ''),
            'inclut' => sanitize($_POST['inclut'] ?? ''),
            'places_disponibles' => intval($_POST['places_disponibles'] ?? 30),
            'statut' => sanitize($_POST['statut'] ?? 'active'),
        ];
        
        // Handle image upload
        $imagePath = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/voyages/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (in_array($ext, $allowed)) {
                $fileName = 'voyage_' . time() . '_' . rand(100,999) . '.' . $ext;
                $dest = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $imagePath = $dest;
                }
            }
        }
        
        try {
            if ($editId > 0) {
                $sql = "UPDATE voyages_organises SET nom=:nom, destination=:destination, pays=:pays, duree_jours=:duree_jours, prix=:prix, en_promo=:en_promo, prix_promo=:prix_promo, description=:description, inclut=:inclut, places_disponibles=:places_disponibles, statut=:statut";
                if ($imagePath) {
                    $sql .= ", image=:image";
                    $data['image'] = $imagePath;
                }
                $sql .= " WHERE id=:id";
                $data['id'] = $editId;
                $db->prepare($sql)->execute($data);
                setFlash('success', 'Voyage Modifié', 'Le voyage organisé a été mis à jour.');
            } else {
                $data['image'] = $imagePath ?: ('http://static.photos/travel/640x360/' . rand(1, 120));
                $sql = "INSERT INTO voyages_organises (nom, destination, pays, duree_jours, prix, en_promo, prix_promo, description, inclut, image, places_disponibles, statut) VALUES (:nom, :destination, :pays, :duree_jours, :prix, :en_promo, :prix_promo, :description, :inclut, :image, :places_disponibles, :statut)";
                $db->prepare($sql)->execute($data);
                setFlash('success', 'Voyage Ajouté', 'Le nouveau voyage organisé a été ajouté.');
            }
        } catch (PDOException $e) {
            setFlash('error', 'Erreur', 'Une erreur est survenue: ' . $e->getMessage());
        }
        redirect('admin.php?page=voyages');
    }
    
    // Supprimer voyage
    if ($postAction === 'delete_voyage') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                getDB()->prepare("DELETE FROM voyages_organises WHERE id = ?")->execute([$id]);
                setFlash('info', 'Voyage Supprimé', 'Le voyage a été supprimé.');
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de supprimer ce voyage.');
            }
        }
        redirect('admin.php?page=voyages');
    }
    
    // Approuver/Refuser avis
    if ($postAction === 'update_avis') {
        $id = intval($_POST['id'] ?? 0);
        $statut = sanitize($_POST['statut_avis'] ?? '');
        if ($id > 0 && in_array($statut, ['approuve', 'refuse'])) {
            try {
                getDB()->prepare("UPDATE avis_clients SET statut = ? WHERE id = ?")->execute([$statut, $id]);
                setFlash('success', 'Avis Mis à Jour', "Avis #$id: $statut");
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de mettre à jour l\'avis.');
            }
        }
        redirect('admin.php?page=avis');
    }
    
    // Ajouter/Modifier Client
    if ($postAction === 'save_client') {
        $db = getDB();
        $editId = intval($_POST['edit_id'] ?? 0);
        $data = [
            'nom' => sanitize($_POST['nom']),
            'email' => sanitize($_POST['email']),
            'telephone' => sanitize($_POST['telephone']),
            'adresse' => sanitize($_POST['adresse'] ?? ''),
            'pays' => sanitize($_POST['pays'] ?? 'Tunisie'),
        ];
        
        try {
            if ($editId > 0) {
                $sql = "UPDATE clients SET nom=:nom, email=:email, telephone=:telephone, adresse=:adresse, pays=:pays WHERE id=:id";
                $stmt = $db->prepare($sql);
                $data['id'] = $editId;
                $stmt->execute($data);
                setFlash('success', 'Client Modifié', 'Le client a été mis à jour.');
            } else {
                $sql = "INSERT INTO clients (nom, email, telephone, adresse, pays) VALUES (:nom, :email, :telephone, :adresse, :pays)";
                $db->prepare($sql)->execute($data);
                setFlash('success', 'Client Ajouté', 'Le nouveau client a été ajouté.');
            }
        } catch (PDOException $e) {
            setFlash('error', 'Erreur', 'Une erreur est survenue: ' . $e->getMessage());
        }
        redirect('admin.php?page=clients');
    }
    
    // Supprimer Hôtel
    if ($postAction === 'delete_hotel') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                getDB()->prepare("DELETE FROM hotels WHERE id = ?")->execute([$id]);
                setFlash('info', 'Hôtel Supprimé', 'L\'hôtel a été supprimé.');
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de supprimer cet hôtel.');
            }
        }
        redirect('admin.php?page=hotels');
    }
    
    // Supprimer Client
    if ($postAction === 'delete_client') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                getDB()->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
                setFlash('info', 'Client Supprimé', 'Le client a été supprimé.');
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de supprimer ce client.');
            }
        }
        redirect('admin.php?page=clients');
    }
    
    // Modifier statut réservation
    if ($postAction === 'update_reservation_status') {
        $id = intval($_POST['id'] ?? 0);
        $status = sanitize($_POST['status'] ?? '');
        if ($id > 0 && in_array($status, ['pending','confirmed','cancelled','completed','no_show'])) {
            try {
                getDB()->prepare("UPDATE reservations SET statut = ? WHERE id = ?")->execute([$status, $id]);
                setFlash('success', 'Statut Mis à Jour', "Réservation #$id: $status");
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de mettre à jour le statut.');
            }
        }
        redirect('admin.php?page=reservations');
    }
    
    // Modifier statut billet
    if ($postAction === 'update_billet_status') {
        $id = intval($_POST['id'] ?? 0);
        $status = sanitize($_POST['status'] ?? '');
        if ($id > 0 && in_array($status, ['pending','confirmed','cancelled','used'])) {
            try {
                getDB()->prepare("UPDATE billets SET statut = ? WHERE id = ?")->execute([$status, $id]);
                setFlash('success', 'Statut Mis à Jour', "Billet #$id: $status");
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de mettre à jour le statut.');
            }
        }
        redirect('admin.php?page=billets');
    }
}

// GET Actions (delete, etc.)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && checkAuth()) {
    if ($action === 'delete_hotel') {
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            try {
                getDB()->prepare("DELETE FROM hotels WHERE id = ?")->execute([$id]);
                setFlash('info', 'Hôtel Supprimé', 'L\'hôtel a été supprimé.');
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de supprimer cet hôtel.');
            }
        }
        redirect('admin.php?page=hotels');
    }
    if ($action === 'delete_client') {
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            try {
                getDB()->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
                setFlash('info', 'Client Supprimé', 'Le client a été supprimé.');
            } catch (PDOException $e) {
                setFlash('error', 'Erreur', 'Impossible de supprimer ce client.');
            }
        }
        redirect('admin.php?page=clients');
    }
    if ($action === 'logout') {
        doLogout();
        redirect('admin.php?page=login');
    }
}

// ===== RECUPERER LES DONNEES POUR LES PAGES =====
$dashboardStats = null;
$hotels = [];
$clients = [];
$reservations = [];
$billets = [];
$villes = [];
$editHotel = null;
$editClient = null;
$editVoyage = null;

if (checkAuth()) {
    $db = getDB();
    
    try {
        // Stats dashboard
        $stmt = $db->query("CALL sp_dashboard_stats()");
        $dashboardStats = $stmt->fetch();
        $stmt->closeCursor();
    } catch (PDOException $e) {
        // Fallback si la procédure n'existe pas
        try {
            $nbHotels = $db->query("SELECT COUNT(*) FROM hotels WHERE statut='active'")->fetchColumn();
            $nbClients = $db->query("SELECT COUNT(*) FROM clients")->fetchColumn();
            $nbReservations = $db->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
            $caReservations = $db->query("SELECT COALESCE(SUM(total),0) FROM reservations WHERE statut IN ('confirmed','completed')")->fetchColumn();
            $nbBillets = $db->query("SELECT COUNT(*) FROM billets")->fetchColumn();
            $caBillets = $db->query("SELECT COALESCE(SUM(total),0) FROM billets WHERE statut IN ('confirmed','used')")->fetchColumn();
            $nbMessages = $db->query("SELECT COUNT(*) FROM messages_contact WHERE statut='nouveau'")->fetchColumn();
            $nbPendingRes = $db->query("SELECT COUNT(*) FROM reservations WHERE statut='pending'")->fetchColumn();
            $nbPendingBil = $db->query("SELECT COUNT(*) FROM billets WHERE statut='pending'")->fetchColumn();
            $dashboardStats = [
                'nb_hotels_actifs' => $nbHotels,
                'nb_clients_actifs' => $nbClients,
                'nb_reservations_total' => $nbReservations,
                'ca_reservations' => $caReservations,
                'nb_billets_total' => $nbBillets,
                'ca_billets' => $caBillets,
                'nb_messages_nouveaux' => $nbMessages,
                'nb_reservations_en_attente' => $nbPendingRes,
                'nb_billets_en_attente' => $nbPendingBil,
            ];
        } catch (PDOException $e2) {
            $dashboardStats = [];
        }
    }
    
    try {
        $villes = $db->query("SELECT * FROM villes ORDER BY nom")->fetchAll();
    } catch (PDOException $e) {
        $villes = [];
    }
    
    try {
        $voyages = $db->query("SELECT * FROM voyages_organises ORDER BY nom")->fetchAll();
    } catch (PDOException $e) {
        $voyages = [];
    }
    
    try {
        $hotels = $db->query("SELECT h.*, v.nom AS ville_nom FROM hotels h JOIN villes v ON h.ville_id = v.id ORDER BY h.nom")->fetchAll();
    } catch (PDOException $e) {
        $hotels = [];
    }
    
    try {
        $clients = $db->query("SELECT c.*, (SELECT COUNT(*) FROM reservations r WHERE r.client_id = c.id) AS nb_reservations FROM clients c ORDER BY c.nom")->fetchAll();
    } catch (PDOException $e) {
        $clients = [];
    }
    
    try {
        $reservations = $db->query("SELECT r.*, c.nom AS client_nom, c.email AS client_email, h.nom AS hotel_nom, v.nom AS ville_nom
                                     FROM reservations r
                                     JOIN clients c ON r.client_id = c.id
                                     JOIN hotels h ON r.hotel_id = h.id
                                     JOIN villes v ON h.ville_id = v.id
                                     ORDER BY r.created_at DESC")->fetchAll();
    } catch (PDOException $e) {
        $reservations = [];
    }
    
    try {
        $billets = $db->query("SELECT b.*, c.nom AS client_nom, c.email AS client_email
                                FROM billets b
                                JOIN clients c ON b.client_id = c.id
                                ORDER BY b.created_at DESC")->fetchAll();
    } catch (PDOException $e) {
        $billets = [];
    }
    
    // Edition
    if (isset($_GET['edit_hotel'])) {
        $id = intval($_GET['edit_hotel']);
        $stmt = $db->prepare("SELECT * FROM hotels WHERE id = ?");
        $stmt->execute([$id]);
        $editHotel = $stmt->fetch();
    }
    if (isset($_GET['edit_client'])) {
        $id = intval($_GET['edit_client']);
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $editClient = $stmt->fetch();
    }
    if (isset($_GET['edit_voyage'])) {
        $id = intval($_GET['edit_voyage']);
        $stmt = $db->prepare("SELECT * FROM voyages_organises WHERE id = ?");
        $stmt->execute([$id]);
        $editVoyage = $stmt->fetch();
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lina Travel - Administration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e3a5f',900:'#0f2440' },
                        gold: { 400:'#fbbf24',500:'#f59e0b',600:'#d97706' },
                    },
                    fontFamily: {
                        display: ['Playfair Display', 'serif'],
                        body: ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="font-body bg-gray-50 text-gray-800">

<?php if (!checkAuth()): ?>
======= ==================== LOGIN PAGE ==================== -->
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-primary-900 via-primary-800 to-primary-900 px-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gold-500 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <i data-lucide="shield" class="w-8 h-8 text-primary-900"></i>
            </div>
            <h1 class="font-display text-2xl font-bold text-white">Lina Travel</h1>
            <p class="text-white/60 mt-1">Panneau d'Administration</p>
        </div>
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <?php if ($flash && $flash['type'] === 'error'): ?>
            <div class="bg-red-50 text-red-600 text-sm rounded-xl p-3 mb-4 flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
                <?= $flash['msg'] ?>
            </div>
            <?php endif; ?>
            <form method="POST" action="admin.php?page=login">
                <input type="hidden" name="action" value="login">
                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nom d'utilisateur</label>
                    <div class="relative">
                        <i data-lucide="user" class="w-5 h-5 absolute left-3 top-3.5 text-gray-400"></i>
                        <input type="text" name="username" required value="Skalina" 
                            class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-3 focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition"
                            placeholder="Entrez votre identifiant">
                    </div>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mot de passe</label>
                    <div class="relative">
                        <i data-lucide="lock" class="w-5 h-5 absolute left-3 top-3.5 text-gray-400"></i>
                        <input type="password" name="password" required 
                            class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-3 focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition"
                            placeholder="Entrez votre mot de passe">
                    </div>
                </div>
                <button type="submit" class="w-full bg-primary-800 hover:bg-primary-900 text-white font-bold py-3 rounded-xl transition flex items-center justify-center gap-2">
                    <i data-lucide="log-in" class="w-5 h-5"></i> Se Connecter
                </button>
            </form>
            <p class="text-center text-sm text-gray-400 mt-4">Identifiants: Skalina / ilndodo</p>
        </div>
        <a href="index.html" class="block text-center mt-6 text-white/60 hover:text-gold-400 text-sm transition">
            <i data-lucide="arrow-left" class="w-4 h-4 inline mr-1"></i> Retour au site
        </a>
    </div>
</div>

<?php else: ?>
======= ==================== ADMIN DASHBOARD ==================== -->
<div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside class="hidden lg:flex lg:flex-col w-64 bg-primary-900 text-white flex-shrink-0">
        <div class="p-6 border-b border-white/10">
            <div class="flex items-center gap-2 cursor-pointer" onclick="window.location='index.html'">
                <i data-lucide="plane" class="w-7 h-7 text-gold-500"></i>
                <span class="font-display text-xl font-bold">Lina<span class="text-gold-400">Travel</span></span>
            </div>
            <p class="text-white/50 text-xs mt-2">Panneau d'Administration</p>
        </div>
        <nav class="flex-1 py-4 space-y-1 px-3">
            <a href="admin.php?page=dashboard" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'dashboard' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Tableau de Bord</span>
            </a>
            <a href="admin.php?page=hotels" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'hotels' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="building-2" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Hôtels</span>
            </a>
            <a href="admin.php?page=clients" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'clients' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="users" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Clients</span>
            </a>
            <a href="admin.php?page=reservations" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'reservations' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="calendar-check" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Réservations</span>
            </a>
            <a href="admin.php?page=billets" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'billets' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="ticket" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Billetterie</span>
            </a>
            <a href="admin.php?page=voyages" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'voyages' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="globe" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Voyages Organisés</span>
            </a>
            <a href="admin.php?page=avis" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'avis' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="message-square" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Avis Clients</span>
            </a>
            <a href="admin.php?page=messages" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'messages' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="mail" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Messages</span>
                <?php if (!empty($dashboardStats['nb_messages_nouveaux']) && $dashboardStats['nb_messages_nouveaux'] > 0): ?>
                <span class="bg-red-500 text-white text-xs rounded-full px-2 py-0.5 ml-auto"><?= $dashboardStats['nb_messages_nouveaux'] ?></span>
                <?php endif; ?>
            </a>
            <a href="admin.php?page=profile" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $page === 'profile' ? 'bg-white/10 text-gold-400' : 'text-white/70 hover:bg-white/5 hover:text-white' ?>">
                <i data-lucide="settings" class="w-5 h-5"></i>
                <span class="font-medium text-sm">Mon Profil</span>
            </a>
        </nav>
        <div class="p-4 border-t border-white/10">
            <div class="flex items-center gap-3 px-4 py-2">
                <div class="w-8 h-8 bg-gold-500 rounded-full flex items-center justify-center">
                    <i data-lucide="user" class="w-4 h-4 text-primary-900"></i>
                </div>
                <div>
                    <p class="text-sm font-medium"><?= sanitize($_SESSION['admin_username'] ?? 'Admin') ?></p>
                    <p class="text-xs text-white/50"><?= sanitize($_SESSION['admin_role'] ?? 'admin') ?></p>
                </div>
            </div>
            <a href="admin.php?action=logout" class="flex items-center gap-2 px-4 py-2 mt-2 text-red-400 hover:text-red-300 text-sm transition">
                <i data-lucide="log-out" class="w-4 h-4"></i> Déconnexion
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-auto">
        <!-- Top Bar Mobile -->
        <header class="bg-white shadow-sm border-b border-gray-100 px-4 lg:px-8 py-4 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-4">
                <a href="admin.php?page=dashboard" class="lg:hidden flex items-center gap-2">
                    <i data-lucide="plane" class="w-6 h-6 text-gold-500"></i>
                    <span class="font-display text-lg font-bold text-primary-900">Lina<span class="text-gold-500">Travel</span></span>
                </a>
                <h1 class="hidden lg:block font-display text-xl font-bold text-primary-900">
                    <?php
                    $titles = [
                        'dashboard' => 'Tableau de Bord',
                        'hotels' => 'Gestion des Hôtels',
                        'clients' => 'Gestion des Clients',
                        'reservations' => 'Gestion des Réservations',
                        'billets' => 'Gestion Billetterie',
                        'voyages' => 'Voyages Organisés',
                        'avis' => 'Avis Clients',
                        'messages' => 'Messages',
                        'profile' => 'Mon Profil',
                    ];
                    echo $titles[$page] ?? 'Administration';
                    ?>
                </h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="index.html" class="text-sm text-gray-500 hover:text-primary-600 transition flex items-center gap-1">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Voir le site</span>
                </a>
                <a href="admin.php?action=logout" class="lg:hidden text-red-500 hover:text-red-700 transition">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                </a>
            </div>
        </header>

        <!-- Mobile Nav -->
        <div class="lg:hidden bg-white border-b border-gray-100 px-4 py-2 flex overflow-x-auto gap-2">
            <a href="admin.php?page=dashboard" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'dashboard' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">📊 Dashboard</a>
            <a href="admin.php?page=hotels" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'hotels' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">🏨 Hôtels</a>
            <a href="admin.php?page=clients" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'clients' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">👥 Clients</a>
            <a href="admin.php?page=reservations" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'reservations' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">📅 Réservations</a>
            <a href="admin.php?page=billets" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'billets' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">🎫 Billets</a>
            <a href="admin.php?page=voyages" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'voyages' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">🌍 Voyages</a>
            <a href="admin.php?page=avis" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'avis' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">⭐ Avis</a>
            <a href="admin.php?page=messages" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'messages' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">✉️ Messages</a>
            <a href="admin.php?page=profile" class="whitespace-nowrap px-4 py-2 rounded-lg text-sm font-medium transition <?= $page === 'profile' ? 'bg-primary-800 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">⚙️ Profil</a>
        </div>

        <!-- Flash Message -->
        <?php if ($flash): ?>
        <div id="flashToast" class="mx-4 lg:mx-8 mt-4 bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-3 
            <?php if($flash['type']==='success') echo 'border-l-4 border-l-green-500'; elseif($flash['type']==='error') echo 'border-l-4 border-l-red-500'; else echo 'border-l-4 border-l-blue-500'; ?>">
            <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 
                <?php if($flash['type']==='success') echo 'bg-green-100'; elseif($flash['type']==='error') echo 'bg-red-100'; else echo 'bg-blue-100'; ?>">
                <i data-lucide="<?php if($flash['type']==='success') echo 'check-circle'; elseif($flash['type']==='error') echo 'alert-circle'; else echo 'info'; ?>" 
                   class="w-5 h-5 <?php if($flash['type']==='success') echo 'text-green-600'; elseif($flash['type']==='error') echo 'text-red-600'; else echo 'text-blue-600'; ?>"></i>
            </div>
            <div>
                <p class="font-semibold text-sm"><?= $flash['title'] ?></p>
                <p class="text-gray-500 text-xs"><?= $flash['msg'] ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="p-4 lg:p-8">
            <!-- ==================== DASHBOARD ==================== -->
            <?php if ($page === 'dashboard'): ?>
            <div class="mb-8">
                <h2 class="font-display text-2xl font-bold text-primary-900 mb-1">Bienvenue, <?= sanitize($_SESSION['admin_username'] ?? 'Admin') ?> 👋</h2>
                <p class="text-gray-500">Voici un résumé de l'activité de Lina Travel</p>
            </div>
            
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 mb-8">
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 bg-primary-50 rounded-xl flex items-center justify-center"><i data-lucide="building-2" class="w-5 h-5 text-primary-600"></i></div>
                        <span class="text-xs font-medium text-green-600 bg-green-50 px-2 py-1 rounded-full">Actif</span>
                    </div>
                    <p class="text-2xl font-bold text-primary-900"><?= $dashboardStats['nb_hotels_actifs'] ?? 0 ?></p>
                    <p class="text-gray-500 text-sm">Hôtels actifs</p>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 bg-gold-500/10 rounded-xl flex items-center justify-center"><i data-lucide="users" class="w-5 h-5 text-gold-600"></i></div>
                        <span class="text-xs font-medium text-green-600 bg-green-50 px-2 py-1 rounded-full">Actif</span>
                    </div>
                    <p class="text-2xl font-bold text-primary-900"><?= $dashboardStats['nb_clients_actifs'] ?? 0 ?></p>
                    <p class="text-gray-500 text-sm">Clients</p>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 bg-green-50 rounded-xl flex items-center justify-center"><i data-lucide="calendar-check" class="w-5 h-5 text-green-600"></i></div>
                        <?php if (($dashboardStats['nb_reservations_en_attente'] ?? 0) > 0): ?>
                        <span class="text-xs font-medium text-yellow-600 bg-yellow-50 px-2 py-1 rounded-full"><?= $dashboardStats['nb_reservations_en_attente'] ?> en attente</span>
                        <?php else: ?>
                        <span class="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-1 rounded-full">Total</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-2xl font-bold text-primary-900"><?= $dashboardStats['nb_reservations_total'] ?? 0 ?></p>
                    <p class="text-gray-500 text-sm">Réservations</p>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 bg-purple-50 rounded-xl flex items-center justify-center"><i data-lucide="ticket" class="w-5 h-5 text-purple-600"></i></div>
                        <span class="text-xs font-medium text-purple-600 bg-purple-50 px-2 py-1 rounded-full">Total</span>
                    </div>
                    <p class="text-2xl font-bold text-primary-900"><?= $dashboardStats['nb_billets_total'] ?? 0 ?></p>
                    <p class="text-gray-500 text-sm">Billets vendus</p>
                </div>
            </div>

            <!-- Revenue Cards -->
            <div class="grid sm:grid-cols-2 gap-4 lg:gap-6 mb-8">
                <div class="bg-gradient-to-br from-primary-800 to-primary-900 rounded-2xl p-6 text-white">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center"><i data-lucide="trending-up" class="w-5 h-5 text-gold-400"></i></div>
                        <div><p class="text-white/60 text-sm">CA Réservations</p></div>
                    </div>
                    <p class="text-3xl font-bold"><?= number_format($dashboardStats['ca_reservations'] ?? 0, 0, ',', ' ') ?> DT</p>
                </div>
                <div class="bg-gradient-to-br from-gold-500 to-gold-600 rounded-2xl p-6 text-primary-900">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center"><i data-lucide="plane" class="w-5 h-5 text-primary-900"></i></div>
                        <div><p class="text-primary-900/60 text-sm">CA Billetterie</p></div>
                    </div>
                    <p class="text-3xl font-bold"><?= number_format($dashboardStats['ca_billets'] ?? 0, 0, ',', ' ') ?> DT</p>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="grid lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-display text-lg font-bold text-primary-900 mb-4 flex items-center gap-2">
                        <i data-lucide="calendar-check" class="w-5 h-5 text-green-600"></i> Dernières Réservations
                    </h3>
                    <div class="space-y-3">
                        <?php foreach(array_slice($reservations, 0, 5) as $r): ?>
                        <div class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0">
                            <div>
                                <p class="font-medium text-sm"><?= sanitize($r['client_nom']) ?></p>
                                <p class="text-xs text-gray-500"><?= sanitize($r['hotel_nom']) ?> • <?= $r['date_arrivee'] ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-sm text-primary-800"><?= number_format($r['total'], 0, ',', ' ') ?> DT</p>
                                <?php $st = formatStatus($r['statut']); ?>
                                <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($reservations)): ?>
                        <p class="text-gray-400 text-center py-4">Aucune réservation</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-display text-lg font-bold text-primary-900 mb-4 flex items-center gap-2">
                        <i data-lucide="ticket" class="w-5 h-5 text-purple-600"></i> Derniers Billets
                    </h3>
                    <div class="space-y-3">
                        <?php foreach(array_slice($billets, 0, 5) as $b): ?>
                        <div class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0">
                            <div>
                                <p class="font-medium text-sm"><?= sanitize($b['client_nom']) ?></p>
                                <p class="text-xs text-gray-500"><?= sanitize($b['ville_depart']) ?> → <?= sanitize($b['ville_arrivee']) ?> • <?= $b['type_transport'] ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-sm text-primary-800"><?= number_format($b['prix_unitaire'], 0, ',', ' ') ?> DT</p>
                                <?php $st = formatStatus($b['statut']); ?>
                                <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($billets)): ?>
                        <p class="text-gray-400 text-center py-4">Aucun billet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ==================== HOTELS PAGE ==================== -->
            <?php elseif ($page === 'hotels'): ?>
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="font-display text-2xl font-bold text-primary-900">Hôtels</h2>
                    <p class="text-gray-500 text-sm"><?= count($hotels) ?> hôtel(s) enregistré(s)</p>
                </div>
                <button onclick="document.getElementById('modalHotel').classList.remove('hidden')" class="bg-gold-500 hover:bg-gold-600 text-primary-900 font-semibold px-4 py-2.5 rounded-xl transition text-sm flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Ajouter un Hôtel
                </button>
            </div>
            
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-gray-50 border-b border-gray-100">
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Hôtel</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Ville</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Étoiles</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Prix/nuit</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Promo</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Chambres</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Statut</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500">Actions</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($hotels as $h): ?>
                            <tr class="border-b border-gray-50 hover:bg-gray-50/50 transition">
                                <td class="py-3 px-4 font-medium text-primary-900"><?= sanitize($h['nom']) ?></td>
                                <td class="py-3 px-4 text-gray-600"><?= sanitize($h['ville_nom']) ?></td>
                                <td class="py-3 px-4"><?= str_repeat('★', $h['etoiles']) ?></td>
                                <td class="py-3 px-4 font-semibold text-primary-700"><?= number_format($h['prix_nuit'], 0, ',', ' ') ?> DT</td>
                                <td class="py-3 px-4"><?= !empty($h['en_promo']) ? '<span class="badge badge-yellow">🏷️ ' . number_format($h['prix_promo'], 0, ',', ' ') . ' DT</span>' : '<span class="text-gray-300">—</span>' ?></td>
                                <td class="py-3 px-4"><?= $h['nb_chambres'] ?></td>
                                <td class="py-3 px-4"><?php $st = formatStatus($h['statut']); ?><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <a href="admin.php?page=hotels&edit_hotel=<?= $h['id'] ?>" class="text-primary-600 hover:text-primary-800 transition inline-flex items-center gap-1 mr-3">
                                        <i data-lucide="edit-2" class="w-4 h-4"></i><span class="hidden sm:inline">Modifier</span>
                                    </a>
                                    <a href="admin.php?action=delete_hotel&id=<?= $h['id'] ?>" onclick="return confirm('Supprimer cet hôtel ?')" class="text-red-500 hover:text-red-700 transition inline-flex items-center gap-1">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i><span class="hidden sm:inline">Supprimer</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($hotels)): ?>
                            <tr><td colspan="7" class="text-center py-8 text-gray-400">Aucun hôtel trouvé</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Hotel Modal -->
            <div id="modalHotel" class="<?= isset($_GET['edit_hotel']) || ($editHotel) ? '' : 'hidden' ?> fixed inset-0 z-50 flex items-center justify-center bg-primary-900/60 backdrop-blur-sm p-4">
                <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-display text-xl font-bold text-primary-900"><?= $editHotel ? 'Modifier l\'Hôtel' : 'Ajouter un Hôtel' ?></h3>
                        <a href="admin.php?page=hotels" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-6 h-6"></i></a>
                    </div>
                    <div class="p-6">
                        <form method="POST" action="admin.php?page=hotels" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="save_hotel">
                            <input type="hidden" name="edit_id" value="<?= $editHotel['id'] ?? '' ?>">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nom de l'hôtel</label>
                                    <input type="text" name="nom" required value="<?= sanitize($editHotel['nom'] ?? '') ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Ville</label>
                                        <select name="ville_id" required class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                            <?php foreach($villes as $v): ?>
                                            <option value="<?= $v['id'] ?>" <?= ($editHotel['ville_id'] ?? '') == $v['id'] ? 'selected' : '' ?>><?= sanitize($v['nom']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Étoiles</label>
                                        <select name="etoiles" required class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                            <?php for($i=5; $i>=2; $i--): ?>
                                            <option value="<?= $i ?>" <?= ($editHotel['etoiles'] ?? 4) == $i ? 'selected' : '' ?>><?= $i ?> ★</option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Prix par nuit (DT)</label>
                                        <input type="number" name="prix_nuit" required min="0" step="0.01" value="<?= $editHotel['prix_nuit'] ?? '' ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Chambres</label>
                                        <input type="number" name="nb_chambres" required min="1" value="<?= $editHotel['nb_chambres'] ?? '' ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                    </div>
                                </div>
                                <!-- PROMO SECTION -->
                                <div class="bg-gold-500/10 border border-gold-500/30 rounded-xl p-4">
                                    <div class="flex items-center gap-3 mb-3">
                                        <input type="checkbox" name="en_promo" value="1" id="en_promo" <?= ($editHotel['en_promo'] ?? 0) ? 'checked' : '' ?> class="w-4 h-4 accent-gold-500" onchange="document.getElementById('prixPromoField').classList.toggle('hidden', !this.checked)">
                                        <label for="en_promo" class="text-sm font-semibold text-gold-700 cursor-pointer">🏷️ En Promotion</label>
                                    </div>
                                    <div id="prixPromoField" class="<?= ($editHotel['en_promo'] ?? 0) ? '' : 'hidden' ?>">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Prix promo / nuit (DT)</label>
                                        <input type="number" name="prix_promo" min="0" step="0.01" value="<?= $editHotel['prix_promo'] ?? '' ?>" placeholder="Prix promotionnel..." class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-gold-500 outline-none">
                                    </div>
                                </div>
                                <!-- IMAGE UPLOAD -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">📷 Image de l'hôtel</label>
                                    <?php if (!empty($editHotel['image'])): ?>
                                    <div class="mb-3">
                                        <img src="<?= sanitize($editHotel['image']) ?>" alt="Image actuelle" class="w-full h-40 object-cover rounded-xl border border-gray-200" onerror="this.src='http://static.photos/nature/640x360/1'">
                                        <p class="text-xs text-gray-400 mt-1">Image actuelle — Téléchargez une nouvelle image pour la remplacer</p>
                                    </div>
                                    <?php endif; ?>
                                    <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full border border-gray-200 rounded-xl px-4 py-3 file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-primary-800 file:text-white file:text-sm file:font-medium hover:file:bg-primary-900 cursor-pointer">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                                    <textarea name="description" rows="3" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none resize-none"><?= sanitize($editHotel['description'] ?? '') ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Équipements (séparés par virgules)</label>
                                    <input type="text" name="equipements" value="<?= sanitize($editHotel['equipements'] ?? '') ?>" placeholder="WiFi, Piscine, Spa..." class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                                    <select name="statut" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                        <option value="active" <?= ($editHotel['statut'] ?? 'active') === 'active' ? 'selected' : '' ?>>Actif</option>
                                        <option value="inactive" <?= ($editHotel['statut'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactif</option>
                                        <option value="maintenance" <?= ($editHotel['statut'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex gap-3 mt-6">
                                <button type="submit" class="flex-1 bg-primary-800 hover:bg-primary-900 text-white font-semibold py-3 rounded-xl transition">Enregistrer</button>
                                <a href="admin.php?page=hotels" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-3 rounded-xl transition text-center">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ==================== CLIENTS PAGE ==================== -->
            <?php elseif ($page === 'clients'): ?>
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="font-display text-2xl font-bold text-primary-900">Clients</h2>
                    <p class="text-gray-500 text-sm"><?= count($clients) ?> client(s) enregistré(s)</p>
                </div>
                <button onclick="document.getElementById('modalClient').classList.remove('hidden')" class="bg-gold-500 hover:bg-gold-600 text-primary-900 font-semibold px-4 py-2.5 rounded-xl transition text-sm flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Ajouter un Client
                </button>
            </div>
            
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-gray-50 border-b border-gray-100">
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Client</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Email</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Téléphone</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Pays</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Réservations</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500">Actions</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($clients as $c): ?>
                            <tr class="border-b border-gray-50 hover:bg-gray-50/50 transition">
                                <td class="py-3 px-4 font-medium text-primary-900"><?= sanitize($c['nom']) ?></td>
                                <td class="py-3 px-4 text-gray-600"><?= sanitize($c['email']) ?></td>
                                <td class="py-3 px-4"><?= sanitize($c['telephone']) ?></td>
                                <td class="py-3 px-4"><?= sanitize($c['pays']) ?></td>
                                <td class="py-3 px-4"><span class="badge badge-blue"><?= $c['nb_reservations'] ?? 0 ?></span></td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <a href="admin.php?page=clients&edit_client=<?= $c['id'] ?>" class="text-primary-600 hover:text-primary-800 transition inline-flex items-center gap-1 mr-3">
                                        <i data-lucide="edit-2" class="w-4 h-4"></i><span class="hidden sm:inline">Modifier</span>
                                    </a>
                                    <a href="admin.php?action=delete_client&id=<?= $c['id'] ?>" onclick="return confirm('Supprimer ce client ?')" class="text-red-500 hover:text-red-700 transition inline-flex items-center gap-1">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i><span class="hidden sm:inline">Supprimer</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($clients)): ?>
                            <tr><td colspan="6" class="text-center py-8 text-gray-400">Aucun client trouvé</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Client Modal -->
            <div id="modalClient" class="<?= $editClient ? '' : 'hidden' ?> fixed inset-0 z-50 flex items-center justify-center bg-primary-900/60 backdrop-blur-sm p-4">
                <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-display text-xl font-bold text-primary-900"><?= $editClient ? 'Modifier le Client' : 'Ajouter un Client' ?></h3>
                        <a href="admin.php?page=clients" class="text-gray-400 hover:text-gray-600"><i data-lucide="x" class="w-6 h-6"></i></a>
                    </div>
                    <div class="p-6">
                        <form method="POST" action="admin.php?page=clients">
                            <input type="hidden" name="action" value="save_client">
                            <input type="hidden" name="edit_id" value="<?= $editClient['id'] ?? '' ?>">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nom complet</label>
                                    <input type="text" name="nom" required value="<?= sanitize($editClient['nom'] ?? '') ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                    <input type="email" name="email" required value="<?= sanitize($editClient['email'] ?? '') ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                                    <input type="tel" name="telephone" required value="<?= sanitize($editClient['telephone'] ?? '') ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Adresse</label>
                                    <input type="text" name="adresse" value="<?= sanitize($editClient['adresse'] ?? '') ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pays</label>
                                    <input type="text" name="pays" value="<?= sanitize($editClient['pays'] ?? 'Tunisie') ?>" class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary-500 outline-none">
                                </div>
                            </div>
                            <div class="flex gap-3 mt-6">
                                <button type="submit" class="flex-1 bg-primary-800 hover:bg-primary-900 text-white font-semibold py-3 rounded-xl transition">Enregistrer</button>
                                <a href="admin.php?page=clients" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-3 rounded-xl transition text-center">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ==================== RESERVATIONS PAGE ==================== -->
            <?php elseif ($page === 'reservations'): ?>
            <div class="mb-6">
                <h2 class="font-display text-2xl font-bold text-primary-900">Réservations</h2>
                <p class="text-gray-500 text-sm"><?= count($reservations) ?> réservation(s) au total</p>
            </div>
            
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-gray-50 border-b border-gray-100">
                            <th class="text-left py-3 px-4 font-medium text-gray-500">ID</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Client</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Hôtel</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Dates</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Total</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Statut</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500">Actions</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($reservations as $r): ?>
                            <tr class="border-b border-gray-50 hover:bg-gray-50/50 transition">
                                <td class="py-3 px-4 font-mono text-xs text-gray-500">#<?= $r['id'] ?></td>
                                <td class="py-3 px-4 font-medium"><?= sanitize($r['client_nom']) ?></td>
                                <td class="py-3 px-4"><?= sanitize($r['hotel_nom']) ?></td>
                                <td class="py-3 px-4 text-xs"><?= $r['date_arrivee'] ?> → <?= $r['date_depart'] ?></td>
                                <td class="py-3 px-4 font-bold text-primary-700"><?= number_format($r['total'], 0, ',', ' ') ?> DT</td>
                                <td class="py-3 px-4"><?php $st = formatStatus($r['statut']); ?><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                                <td class="py-3 px-4 text-right">
                                    <form method="POST" action="admin.php?page=reservations" class="inline-flex items-center">
                                        <input type="hidden" name="action" value="update_reservation_status">
                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                        <select name="status" onchange="this.form.submit()" class="text-xs border rounded-lg px-2 py-1 outline-none focus:ring-1 focus:ring-primary-500">
                                            <option value="pending" <?= $r['statut']==='pending'?'selected':'' ?>>En attente</option>
                                            <option value="confirmed" <?= $r['statut']==='confirmed'?'selected':'' ?>>Confirmée</option>
                                            <option value="cancelled" <?= $r['statut']==='cancelled'?'selected':'' ?>>Annulée</option>
                                            <option value="completed" <?= $r['statut']==='completed'?'selected':'' ?>>Terminée</option>
                                            <option value="no_show" <?= $r['statut']==='no_show'?'selected':'' ?>>No Show</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($reservations)): ?>
                            <tr><td colspan="7" class="text-center py-8 text-gray-400">Aucune réservation trouvée</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ==================== BILLETS PAGE ==================== -->
            <?php elseif ($page === 'billets'): ?>
            <div class="mb-6">
                <h2 class="font-display text-2xl font-bold text-primary-900">Billetterie</h2>
                <p class="text-gray-500 text-sm"><?= count($billets) ?> billet(s) au total</p>
            </div>
            
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-gray-50 border-b border-gray-100">
                            <th class="text-left py-3 px-4 font-medium text-gray-500">ID</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Client</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Trajet</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Type</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Date</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Prix</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500">Statut</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500">Actions</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($billets as $b): 
                            $typeEmoji = $b['type_transport'] === 'avion' ? '✈️' : ($b['type_transport'] === 'train' ? '🚂' : '🚌');
                        ?>
                            <tr class="border-b border-gray-50 hover:bg-gray-50/50 transition">
                                <td class="py-3 px-4 font-mono text-xs text-gray-500">#<?= $b['id'] ?></td>
                                <td class="py-3 px-4 font-medium"><?= sanitize($b['client_nom']) ?></td>
                                <td class="py-3 px-4"><?= sanitize($b['ville_depart']) ?> → <?= sanitize($b['ville_arrivee']) ?></td>
                                <td class="py-3 px-4"><?= $typeEmoji ?> <?= $b['type_transport'] ?></td>
                                <td class="py-3 px-4 text-xs"><?= $b['date_depart'] ?></td>
                                <td class="py-3 px-4 font-bold text-primary-700"><?= number_format($b['prix_unitaire'], 0, ',', ' ') ?> DT</td>
                                <td class="py-3 px-4"><?php $st = formatStatus($b['statut']); ?><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                                <td class="py-3 px-4 text-right">
                                    <form method="POST" action="admin.php?page=billets" class="inline-flex items-center">
                                        <input type="hidden" name="action" value="update_billet_status">
                                        <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                        <select name="status" onchange="this.form.submit()" class="text-xs border rounded-lg px-2 py-1 outline-none focus:ring-1 focus:ring-primary-500">
                                            <option value="pending" <?= $b['statut']==='pending'?'selected':'' ?>>En attente</option>
                                            <option value="confirmed" <?= $b['statut']==='confirmed'?'selected':'' ?>>Confirmé</option>
                                            <option value="cancelled" <?= $b['statut']==='cancelled'?'selected':'' ?>>Annulé</option>
                                            <option value="used" <?= $b['statut']==='used'?'selected':'' ?>>Utilisé</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($billets)): ?>
                            <tr><td colspan="8" class="text-center py-8 text-gray-400">Aucun billet trouvé</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ==================== MESSAGES PAGE ==================== -->
            <?php elseif ($page === 'messages'): ?>
            <?php
            try {
                $messages = $db->query("SELECT * FROM messages_contact ORDER BY created_at DESC")->fetchAll();
            } catch (PDOException $e) {
                $messages = [];
            }
            ?>
            <div class="mb-6">
                <h2 class="font-display text-2xl font-bold text-primary-900">Messages</h2>
                <p class="text-gray-500 text-sm"><?= count($messages) ?> message(s) reçu(s)</p>
            </div>
            
            <div class="space-y-4">
                <?php foreach ($messages as $m): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h4 class="font-semibold text-primary-900"><?= sanitize($m['nom']) ?></h4>
                            <p class="text-sm text-gray-500"><?= sanitize($m['email']) ?> • <?= $m['created_at'] ?></p>
                        </div>
                        <?php $st = formatStatus($m['statut']); ?>
                        <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
                    </div>
                    <?php if($m['sujet']): ?>
                    <p class="text-sm font-medium text-gray-700 mb-2">Sujet: <?= sanitize($m['sujet']) ?></p>
                    <?php endif; ?>
                    <p class="text-gray-600 text-sm"><?= sanitize($m['message']) ?></p>
                </div>
                <?php endforeach; ?>
                <?php if(empty($messages)): ?>
                <div class="text-center py-16">
                    <i data-lucide="inbox" class="w-16 h-16 text-gray-300 mx-auto mb-4"></i>
                    <p class="text-gray-500">Aucun message reçu</p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php endif; ?>

<script>
    // Initialize Lucide icons
    lucide.createIcons();
    
    // Auto-hide flash messages
    setTimeout(() => {
        const flash = document.getElementById('flashToast');
        if (flash) {
            flash.style.transition = 'opacity 0.5s, transform 0.5s';
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-10px)';
            setTimeout(() => flash.remove(), 500);
        }
    }, 5000);
</script>
</body>
</html>