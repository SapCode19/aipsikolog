<?php
require_once 'config.php';

// ========== FUNGSI USER & SESSION ==========
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function login($pdo, $username, $password) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        return true;
    }
    return false;
}

function register($pdo, $username, $password) {
    // Cek username sudah ada
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) return false;
    
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
    if ($stmt->execute([$username, $hashed])) {
        $user_id = $pdo->lastInsertId();
        // Tambah milestones default untuk user baru
        insertDefaultMilestones($pdo, $user_id);
        return true;
    }
    return false;
}

// ========== FUNGSI DEFAULT MILESTONES ==========
function insertDefaultMilestones($pdo, $user_id) {
    // Data milestone default (nama, XP yang dibutuhkan)
    $defaults = [
        ['name' => 'Pemula', 'required_points' => 0],
        ['name' => 'Petualang', 'required_points' => 100],
        ['name' => 'Pejuang', 'required_points' => 300],
        ['name' => 'Ksatria', 'required_points' => 600],
        ['name' => 'Legenda', 'required_points' => 1000],
        ['name' => 'Mythic', 'required_points' => 1500],
        // Anda bisa tambah atau kurangi sesuai kebutuhan
    ];
    
    $sql = "INSERT INTO milestones (name, required_points, achieved, achieved_date, user_id) 
            VALUES (?, ?, 0, NULL, ?)";
    $stmt = $pdo->prepare($sql);
    
    foreach ($defaults as $milestone) {
        $stmt->execute([$milestone['name'], $milestone['required_points'], $user_id]);
    }
}


function logout() {
    session_destroy();
    return true;
}

// ... sisanya sama seperti functions.php Anda sebelumnya (untuk entries, milestones, dll)
// pastikan semua fungsi menggunakan user_id seperti yang sudah Anda miliki.

// ------------------- ENTRIES (dengan user_id) -------------------
function addEntry($pdo, $title, $category, $description, $points, $entry_date) {
    $user_id = $_SESSION['user_id'];
    $sql = "INSERT INTO entries (title, category, description, points, entry_date, user_id) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$title, $category, $description, $points, $entry_date, $user_id]);
    updateMilestoneAchievements($pdo);
    return $pdo->lastInsertId();
}

function updateEntry($pdo, $id, $title, $category, $description, $points, $entry_date) {
    $user_id = $_SESSION['user_id'];
    $sql = "UPDATE entries SET title = ?, category = ?, description = ?, points = ?, entry_date = ? WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$title, $category, $description, $points, $entry_date, $id, $user_id]);
    updateMilestoneAchievements($pdo);
}

function deleteEntry($pdo, $id) {
    $user_id = $_SESSION['user_id'];
    $sql = "DELETE FROM entries WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $user_id]);
    updateMilestoneAchievements($pdo);
}

function getEntryById($pdo, $id) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM entries WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $user_id]);
    return $stmt->fetch();
}

function getTotalEntriesCount($pdo, $categoryFilter = '') {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT COUNT(*) FROM entries WHERE user_id = ?";
    $params = [$user_id];
    if ($categoryFilter && $categoryFilter != 'Semua') {
        $sql .= " AND category = ?";
        $params[] = $categoryFilter;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function getEntriesPaginated($pdo, $limit, $offset, $categoryFilter = '') {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM entries WHERE user_id = ?";
    $params = [$user_id];
    if ($categoryFilter && $categoryFilter != 'Semua') {
        $sql .= " AND category = ?";
        $params[] = $categoryFilter;
    }
    $sql .= " ORDER BY entry_date DESC, id DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getTotalPoints($pdo) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT SUM(points) as total FROM entries WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return (int)($row['total'] ?? 0);
}

function getPointsPerDate($pdo, $limitDays = 30) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT entry_date, SUM(points) as total_points 
            FROM entries 
            WHERE user_id = ? AND entry_date >= CURDATE() - INTERVAL ? DAY
            GROUP BY entry_date 
            ORDER BY entry_date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $limitDays]);
    return $stmt->fetchAll();
}

// ------------------- MILESTONES (dengan user_id) -------------------
function addMilestone($pdo, $name, $required_points) {
    $user_id = $_SESSION['user_id'];
    $sql = "INSERT INTO milestones (name, required_points, achieved, achieved_date, user_id) VALUES (?, ?, 0, NULL, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $required_points, $user_id]);
    updateMilestoneAchievements($pdo);
}

function deleteMilestone($pdo, $id) {
    $user_id = $_SESSION['user_id'];
    $sql = "DELETE FROM milestones WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $user_id]);
    updateMilestoneAchievements($pdo);
}

function getMilestones($pdo) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM milestones WHERE user_id = ? ORDER BY required_points ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function updateMilestoneAchievements($pdo) {
    $user_id = $_SESSION['user_id'];
    $totalPoints = getTotalPoints($pdo);
    $sql = "UPDATE milestones SET achieved = 1, achieved_date = CURDATE() 
            WHERE user_id = ? AND achieved = 0 AND required_points <= ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $totalPoints]);
    $sql2 = "UPDATE milestones SET achieved = 0, achieved_date = NULL 
             WHERE user_id = ? AND achieved = 1 AND required_points > ?";
    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute([$user_id, $totalPoints]);
}

function getNextMilestone($pdo) {
    $user_id = $_SESSION['user_id'];
    $totalPoints = getTotalPoints($pdo);
    $sql = "SELECT * FROM milestones WHERE user_id = ? AND achieved = 0 ORDER BY required_points ASC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $next = $stmt->fetch();
    if ($next) {
        $next['progress_percent'] = min(100, round(($totalPoints / $next['required_points']) * 100));
        $next['remaining_points'] = max(0, $next['required_points'] - $totalPoints);
    }
    return $next;
}

// ------------------- FUTURE TARGETS (dengan user_id) -------------------
function addFutureTarget($pdo, $title, $description, $target_date) {
    $user_id = $_SESSION['user_id'];
    $sql = "INSERT INTO future_targets (title, description, target_date, user_id) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$title, $description, $target_date, $user_id]);
}

function deleteFutureTarget($pdo, $id) {
    $user_id = $_SESSION['user_id'];
    $sql = "DELETE FROM future_targets WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $user_id]);
}

function getFutureTargets($pdo) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM future_targets WHERE user_id = ? ORDER BY target_date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// ------------------- STATS (dengan user_id) -------------------
function getStats($pdo) {
    $totalPoints = getTotalPoints($pdo);
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM entries WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $totalEntries = $stmt->fetchColumn();
    $avgPoints = $totalEntries > 0 ? round($totalPoints / $totalEntries, 1) : 0;
    $stmt2 = $pdo->prepare("SELECT MAX(entry_date) FROM entries WHERE user_id = ?");
    $stmt2->execute([$user_id]);
    $lastActivity = $stmt2->fetchColumn();
    return compact('totalPoints', 'totalEntries', 'avgPoints', 'lastActivity');
}

function getCategoryEmoji($category) {
    $map = [
        'Work' => '💼',
        'Learning' => '📚',
        'Health' => '🏃‍♂️',
        'Finance' => '💰',
        'Lainnya' => '📌'
    ];
    return $map[$category] ?? '📌';
}
?>