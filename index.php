<?php
require_once 'functions.php';

// Jika belum login, redirect ke halaman login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// ... sisanya sama persis seperti index.php yang Anda berikan, hanya TAMBAHKAN tombol logout di header

// Inisialisasi pesan
$msg = '';
$msgType = 'success';

// Proses POST (tambah, edit, tambah milestone, tambah target)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    try {
        switch ($action) {
            case 'add_entry':
                addEntry($pdo, $_POST['title'], $_POST['category'], $_POST['description'], (int)$_POST['points'], $_POST['entry_date']);
                $msg = "✅ Quest berhasil ditambahkan! +{$_POST['points']} XP";
                break;
            case 'edit_entry':
                updateEntry($pdo, (int)$_POST['id'], $_POST['title'], $_POST['category'], $_POST['description'], (int)$_POST['points'], $_POST['entry_date']);
                $msg = "✏️ Quest diperbarui!";
                // Ambil page dan category dari hidden input
                $page = $_POST['page'] ?? 1;
                $category = $_POST['category'] ?? 'Semua';
                header("Location: index.php?msg=" . urlencode($msg) . "&type=success&page=$page&category=" . urlencode($category));
                exit;
                break;
            case 'add_milestone':
                addMilestone($pdo, $_POST['name'], (int)$_POST['required_points']);
                $msg = "🏆 Level baru ditambahkan!";
                break;
            case 'add_target':
                addFutureTarget($pdo, $_POST['title'], $_POST['description'], $_POST['target_date']);
                $msg = "🎯 Misi baru ditambahkan!";
                break;
        }
    } catch (Exception $e) {
        $msg = "Error: " . $e->getMessage();
        $msgType = 'danger';
    }
    // Untuk action selain edit_entry, redirect biasa tanpa page & category
    if ($action != 'edit_entry') {
        header("Location: index.php?msg=" . urlencode($msg) . "&type=" . $msgType);
        exit;
    }
}

// Proses GET (hapus entry, milestone, target)
if (isset($_GET['delete_entry'])) {
    deleteEntry($pdo, (int)$_GET['delete_entry']);
    $msg = "🗑️ Quest dihapus & XP diperbarui!";
    header("Location: index.php?msg=" . urlencode($msg) . "&type=info&page=" . ($_GET['page'] ?? 1) . "&category=" . urlencode($_GET['category'] ?? 'Semua'));
    exit;
}
if (isset($_GET['delete_milestone'])) {
    deleteMilestone($pdo, (int)$_GET['delete_milestone']);
    $msg = "🏅 Level dihapus (XP tidak berubah)";
    header("Location: index.php?msg=" . urlencode($msg) . "&type=warning");
    exit;
}
if (isset($_GET['delete_target'])) {
    deleteFutureTarget($pdo, (int)$_GET['delete_target']);
    $msg = "📅 Misi dihapus";
    header("Location: index.php?msg=" . urlencode($msg) . "&type=info");
    exit;
}

// Ambil data untuk tampilan
$msg = $_GET['msg'] ?? '';
$msgType = $_GET['type'] ?? 'success';
$categoryFilter = $_GET['category'] ?? 'Semua';

// === PAGINATION ===
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 5;
$offset = ($page - 1) * $perPage;

$totalEntriesCount = getTotalEntriesCount($pdo, $categoryFilter);
$totalPages = ceil($totalEntriesCount / $perPage);
$entries = getEntriesPaginated($pdo, $perPage, $offset, $categoryFilter);

$milestones = getMilestones($pdo);
$targets = getFutureTargets($pdo);
$stats = getStats($pdo);
$nextMilestone = getNextMilestone($pdo);
$pointsPerDate = getPointsPerDate($pdo, 30);
$chartLabels = array_column($pointsPerDate, 'entry_date');
$chartData = array_column($pointsPerDate, 'total_points');
$categories = ['Semua', 'Work', 'Learning', 'Health', 'Finance', 'Lainnya'];
$editEntry = isset($_GET['edit_entry']) ? getEntryById($pdo, (int)$_GET['edit_entry']) : null;

// Hitung level saat ini (milestone tertinggi yang tercapai)
$currentLevel = 0;
$currentLevelName = 'Pemula';
foreach ($milestones as $m) {
    if ($m['achieved']) {
        $currentLevel = $m['required_points'];
        $currentLevelName = $m['name'];
    }
}
// XP untuk level berikutnya
$nextXP = $nextMilestone ? $nextMilestone['required_points'] : $currentLevel;
$currentXP = $stats['totalPoints'];
$xpPercent = $nextMilestone ? $nextMilestone['progress_percent'] : 100;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>🎮 RPG Tracker | Level Up Your Life</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* (style sama seperti kode Anda, tidak diubah) */
        @import url('https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Press+Start+2P&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #0a0f1e;
            background-image: radial-gradient(circle at 10% 20%, rgba(25, 35, 55, 0.8) 0%, #0a0f1e 90%);
            font-family: 'Inter', sans-serif;
            color: #e2e8f0;
            padding: 1.5rem;
            min-height: 100vh;
        }
        
        .rpg-card {
            background: rgba(20, 28, 40, 0.85);
            backdrop-filter: blur(4px);
            border-radius: 24px;
            border: 1px solid rgba(255, 215, 0, 0.3);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 215, 0, 0.1) inset;
            transition: all 0.2s ease;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        
        .rpg-card:hover {
            transform: translateY(-3px);
            border-color: rgba(255, 215, 0, 0.6);
            box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.6);
        }
        
        .card-header-rpg {
            padding: 1rem 1.5rem;
            background: rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid rgba(255, 215, 0, 0.2);
            font-weight: 800;
            font-size: 1.2rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #ffd966;
        }
        
        .stat-block {
            background: rgba(0, 0, 0, 0.4);
            border-radius: 20px;
            padding: 0.8rem;
            text-align: center;
            border: 1px solid rgba(255, 215, 0, 0.2);
        }
        .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #ffd966;
            margin: 0;
            line-height: 1.2;
        }
        .stat-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
        }
        
        .xp-bar-container {
            background: #1e293b;
            border-radius: 30px;
            height: 20px;
            overflow: hidden;
            border: 1px solid #ffd966;
        }
        .xp-bar-fill {
            background: linear-gradient(90deg, #f59e0b, #fbbf24);
            width: 0%;
            height: 100%;
            border-radius: 30px;
            transition: width 0.5s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            position: relative;
        }
        .xp-bar-fill::after {
            content: "⚡";
            position: absolute;
            right: 5px;
            top: -2px;
            font-size: 0.8rem;
            color: white;
            text-shadow: 0 0 2px black;
        }
        
        .quest-card {
            background: rgba(30, 41, 59, 0.7);
            border-radius: 20px;
            padding: 1rem;
            margin-bottom: 0.8rem;
            border-left: 4px solid #f59e0b;
            transition: all 0.15s;
        }
        .quest-card:hover {
            background: rgba(30, 41, 59, 0.9);
            transform: translateX(5px);
        }
        .quest-title {
            font-weight: 700;
            font-size: 1rem;
        }
        .quest-xp {
            color: #fbbf24;
            font-weight: bold;
        }
        .badge-category {
            background: #0f172a;
            padding: 0.2rem 0.6rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        
        .pagination-rpg .page-link {
            background: #1e293b;
            border: 1px solid #ffd966;
            color: #ffd966;
            margin: 0 3px;
            border-radius: 12px;
        }
        .pagination-rpg .page-item.active .page-link {
            background: #f59e0b;
            border-color: #f59e0b;
            color: #0f172a;
        }
        .pagination-rpg .page-link:hover {
            background: #f59e0b;
            color: #0f172a;
        }
        
        .btn-rpg {
            background: #1e293b;
            border: 1px solid #ffd966;
            color: #ffd966;
            border-radius: 40px;
            padding: 6px 16px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-rpg:hover {
            background: #f59e0b;
            color: #0f172a;
            transform: scale(0.96);
        }
        
        .avatar {
            width: 60px;
            height: 60px;
            background: #f59e0b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            border: 2px solid #ffd966;
            box-shadow: 0 0 10px rgba(245, 158, 11, 0.5);
        }
        
        footer {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.7rem;
            color: #64748b;
        }
        
        @media (max-width: 768px) {
            body { padding: 1rem; }
            .stat-value { font-size: 1.2rem; }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Header RPG -->
    <div class="row align-items-center mb-4">
        <div class="col-auto">
            <div class="avatar">
                <i class="fas fa-dragon"></i>
            </div>
        </div>
        <div class="col">
            <h1 class="display-6 fw-bold" style="letter-spacing: 2px; text-shadow: 0 0 5px #f59e0b;">
                <i class="fas fa-gamepad me-2"></i>Life RPG Tracker
            </h1>
            <p class="text-secondary">Selesaikan quest, naikkan level, raih prestasi</p>
        </div>
        <div class="col-auto">
            <div class="bg-dark bg-opacity-50 px-3 py-2 rounded-pill">
                <i class="far fa-calendar-alt me-1"></i> <?= date('d F Y') ?>
            </div>
        </div><div class="col-auto">
    <div class="dropdown">
        <button class="btn btn-rpg dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['username']) ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-dark">
            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
</div>
    </div>

    <!-- Notifikasi -->
    <?php if($msg): ?>
        <div class="alert alert-<?= $msgType == 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show rounded-4 mb-4" role="alert">
            <i class="fas fa-scroll me-2"></i> <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Character Panel: Level, XP Bar -->
    <div class="rpg-card mb-4">
        <div class="card-header-rpg">
            <i class="fas fa-user-astronaut me-2"></i> Karakter Petualang
        </div>
        <div class="p-4">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <div class="stat-block">
                        <div class="stat-value">Lv. <?= floor($currentXP / 50) + 1 ?></div>
                        <div class="stat-label">Level Petualang</div>
                        <div class="small mt-1"><?= $currentLevelName ?></div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="d-flex justify-content-between mb-1">
                        <span><i class="fas fa-star-of-life text-warning"></i> XP: <?= $currentXP ?> / <?= $nextXP ?></span>
                        <span><?= $xpPercent ?>% menuju <?= $nextMilestone ? $nextMilestone['name'] : 'Max Level' ?></span>
                    </div>
                    <div class="xp-bar-container">
                        <div class="xp-bar-fill" style="width: <?= $xpPercent ?>%;"></div>
                    </div>
                    <?php if($nextMilestone): ?>
                        <div class="mt-2 small text-secondary">⚔️ Sisa <?= $nextMilestone['remaining_points'] ?> XP untuk mencapai <strong><?= $nextMilestone['name'] ?></strong></div>
                    <?php else: ?>
                        <div class="mt-2 small text-success">🏆 Selamat! Anda telah mencapai level tertinggi!</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik ala RPG (4 atribut) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-block">
                <i class="fas fa-dice-d20 fs-2 text-warning"></i>
                <div class="stat-value"><?= $stats['totalPoints'] ?></div>
                <div class="stat-label">Total XP</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-block">
                <i class="fas fa-scroll fs-2 text-info"></i>
                <div class="stat-value"><?= $stats['totalEntries'] ?></div>
                <div class="stat-label">Quest Selesai</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-block">
                <i class="fas fa-chart-line fs-2 text-success"></i>
                <div class="stat-value"><?= $stats['avgPoints'] ?></div>
                <div class="stat-label">Rata-rata XP/Quest</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-block">
                <i class="fas fa-hourglass-half fs-2 text-secondary"></i>
                <div class="stat-value"><?= $stats['lastActivity'] ? date('d/m', strtotime($stats['lastActivity'])) : '-' ?></div>
                <div class="stat-label">Aktivitas Terakhir</div>
            </div>
        </div>
    </div>

    <!-- Grafik XP per Hari (tetap) -->
    <div class="rpg-card mb-4">
        <div class="card-header-rpg"><i class="fas fa-chart-line me-2"></i> 📈 Grafik XP per Hari</div>
        <div class="p-3">
            <canvas id="pointsChart" height="100" style="max-height: 250px;"></canvas>
        </div>
    </div>

    <div class="row g-4">
        <!-- KOLOM KIRI: Quest Log (Entry) -->
        <div class="col-lg-6">
            <!-- Form Tambah Quest -->
            <div class="rpg-card">
                <div class="card-header-rpg"><i class="fas fa-plus-circle me-2"></i> 📜 Quest Baru</div>
                <div class="p-4">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_entry">
                        <div class="mb-3"><input type="text" name="title" class="form-control bg-dark text-light border-warning" placeholder="Nama Quest" required></div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <select name="category" class="form-select bg-dark text-light border-warning">
                                    <option value="Work">💼 Work</option><option value="Learning">📚 Learning</option>
                                    <option value="Health">🏃‍♂️ Health</option><option value="Finance">💰 Finance</option>
                                    <option value="Lainnya">📌 Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-6"><input type="number" name="points" class="form-control bg-dark text-light border-warning" placeholder="XP Reward" value="10" required></div>
                        </div>
                        <div class="mb-3"><textarea name="description" class="form-control bg-dark text-light border-warning" rows="2" placeholder="Deskripsi Quest (opsional)"></textarea></div>
                        <div class="row g-2">
                            <div class="col-md-6"><input type="date" name="entry_date" class="form-control bg-dark text-light border-warning" value="<?= date('Y-m-d') ?>" required></div>
                            <div class="col-md-6"><button type="submit" class="btn btn-rpg w-100"><i class="fas fa-save me-1"></i> Tambah Quest</button></div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Daftar Quest dengan Filter dan Pagination -->
            <div class="rpg-card mt-4">
                <div class="card-header-rpg d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span><i class="fas fa-list-ul me-2"></i> 📋 Quest Log</span>
                    <select id="categoryFilter" class="form-select form-select-sm bg-dark text-light border-warning" style="width: auto;">
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat ?>" <?= $categoryFilter == $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="p-3">
                    <?php if(count($entries) > 0): ?>
                        <?php foreach($entries as $entry): ?>
                            <div class="quest-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="quest-title"><?= htmlspecialchars($entry['title']) ?></div>
                                        <div class="small text-secondary mb-1">
                                            <i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y', strtotime($entry['entry_date'])) ?>
                                            <span class="badge-category ms-2"><?= getCategoryEmoji($entry['category']) ?> <?= $entry['category'] ?></span>
                                        </div>
                                        <div class="small"><?= nl2br(htmlspecialchars($entry['description'])) ?></div>
                                    </div>
                                    <div class="text-end ms-3">
                                        <div class="quest-xp">+<?= $entry['points'] ?> XP</div>
                                        <div class="mt-2">
                                            <a href="?edit_entry=<?= $entry['id'] ?>&page=<?= $page ?>&category=<?= urlencode($categoryFilter) ?>" class="btn btn-sm btn-rpg me-1"><i class="fas fa-edit"></i></a>
                                            <button class="btn btn-sm btn-rpg text-danger delete-entry" data-id="<?= $entry['id'] ?>" data-page="<?= $page ?>" data-cat="<?= urlencode($categoryFilter) ?>"><i class="fas fa-trash-alt"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Pagination RPG -->
                        <?php if($totalPages > 1): ?>
                        <nav class="mt-3 d-flex justify-content-center">
                            <ul class="pagination pagination-rpg">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?category=<?= urlencode($categoryFilter) ?>&page=<?= $page-1 ?>">« Prev</a>
                                </li>
                                <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?category=<?= urlencode($categoryFilter) ?>&page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?category=<?= urlencode($categoryFilter) ?>&page=<?= $page+1 ?>">Next »</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        <div class="text-center text-secondary small mt-2">
                            Menampilkan <?= count($entries) ?> dari <?= $totalEntriesCount ?> quest
                        </div>
                    <?php else: ?>
                        <p class="text-center text-secondary py-3">📭 Belum ada quest. Mulai petualanganmu!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Milestone (Level) & Target Misi -->
        <div class="col-lg-6">
            <!-- Daftar Level (Milestone) -->
            <div class="rpg-card">
                <div class="card-header-rpg"><i class="fas fa-trophy me-2"></i> 🏅 Pencapaian (Level)</div>
                <div class="p-4">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover">
                            <thead><tr><th>Level</th><th>XP Required</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach($milestones as $m): ?>
                                <tr>
                                    <td><?= htmlspecialchars($m['name']) ?></td>
                                    <td><?= $m['required_points'] ?> XP</td>
                                    <td><?= $m['achieved'] ? '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Tercapai</span>' : '<span class="badge bg-secondary">🔒 Terkunci</span>' ?></td>
                                    <td><a href="?delete_milestone=<?= $m['id'] ?>" class="text-danger delete-milestone"><i class="fas fa-trash-alt"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <hr class="border-secondary">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_milestone">
                        <div class="row g-2">
                            <div class="col-7"><input type="text" name="name" class="form-control form-control-sm bg-dark text-light border-warning" placeholder="Nama Level" required></div>
                            <div class="col-3"><input type="number" name="required_points" class="form-control form-control-sm bg-dark text-light border-warning" placeholder="XP" required></div>
                            <div class="col-2"><button type="submit" class="btn btn-rpg btn-sm w-100">+</button></div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Target Masa Depan (Misi) -->
            <div class="rpg-card mt-4">
                <div class="card-header-rpg"><i class="fas fa-calendar-week me-2"></i> 🎯 Misi Besar</div>
                <div class="p-4">
                    <?php if(count($targets) > 0): ?>
                        <ul class="list-unstyled mb-3">
                            <?php foreach($targets as $t): ?>
                                <li class="d-flex justify-content-between align-items-center border-bottom border-secondary py-2">
                                    <div>
                                        <i class="fas fa-flag-checkered text-warning me-2"></i>
                                        <strong><?= htmlspecialchars($t['title']) ?></strong><br>
                                        <small><?= htmlspecialchars($t['description']) ?> - 📅 <?= date('d M Y', strtotime($t['target_date'])) ?></small>
                                    </div>
                                    <a href="?delete_target=<?= $t['id'] ?>" class="text-danger delete-target"><i class="fas fa-trash-alt"></i></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-secondary small">Belum ada misi. Rencanakan masa depanmu!</p>
                    <?php endif; ?>
                    <hr class="border-secondary">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_target">
                        <div class="mb-2"><input type="text" name="title" class="form-control form-control-sm bg-dark text-light border-warning" placeholder="Nama Misi" required></div>
                        <div class="mb-2"><textarea name="description" class="form-control form-control-sm bg-dark text-light border-warning" rows="2" placeholder="Deskripsi misi"></textarea></div>
                        <div class="row g-2">
                            <div class="col-8"><input type="date" name="target_date" class="form-control form-control-sm bg-dark text-light border-warning" required></div>
                            <div class="col-4"><button type="submit" class="btn btn-rpg btn-sm w-100">Tambah</button></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <footer>
        <i class="fas fa-dice-d20 me-1"></i> Setiap quest membawa XP menuju level selanjutnya. Teruslah bertualang!
    </footer>
</div>

<!-- Modal Edit Entry -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark text-light rounded-4 border-warning">
      <div class="modal-header border-warning">
        <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Quest</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="action" value="edit_entry">
          <input type="hidden" name="page" value="<?= htmlspecialchars($_GET['page'] ?? 1) ?>">
          <input type="hidden" name="category" value="<?= htmlspecialchars($_GET['category'] ?? 'Semua') ?>">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3"><label>Nama Quest</label><input type="text" name="title" id="edit_title" class="form-control bg-dark text-light border-warning" required></div>
          <div class="mb-3"><label>Kategori</label><select name="category" id="edit_category" class="form-select bg-dark text-light border-warning"><?php foreach(['Work','Learning','Health','Finance','Lainnya'] as $cat) echo "<option value=\"$cat\">$cat</option>"; ?></select></div>
          <div class="mb-3"><label>Deskripsi</label><textarea name="description" id="edit_description" class="form-control bg-dark text-light border-warning" rows="2"></textarea></div>
          <div class="row"><div class="col-6"><label>XP Reward</label><input type="number" name="points" id="edit_points" class="form-control bg-dark text-light border-warning" required></div><div class="col-6"><label>Tanggal</label><input type="date" name="entry_date" id="edit_entry_date" class="form-control bg-dark text-light border-warning" required></div></div>
        </div>
        <div class="modal-footer border-warning">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-rpg">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Grafik XP per Hari
    const ctx = document.getElementById('pointsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'XP',
                data: <?= json_encode($chartData) ?>,
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245,158,11,0.1)',
                borderWidth: 2.5,
                pointRadius: 4,
                pointBackgroundColor: '#ffd966',
                pointBorderColor: '#0a0f1e',
                pointBorderWidth: 1.5,
                tension: 0.2,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => `${ctx.raw} XP` } } },
            scales: { y: { beginAtZero: true, grid: { color: '#334155' } }, x: { ticks: { color: '#cbd5e1' } } }
        }
    });

    // Filter kategori dengan reset page
    document.getElementById('categoryFilter').addEventListener('change', function() {
        window.location.href = 'index.php?category=' + encodeURIComponent(this.value) + '&page=1';
    });

    // Hapus quest dengan SweetAlert
    document.querySelectorAll('.delete-entry').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            let id = this.getAttribute('data-id');
            let page = this.getAttribute('data-page') || 1;
            let cat = this.getAttribute('data-cat') || 'Semua';
            Swal.fire({
                title: 'Hapus quest?',
                text: "XP akan berkurang dan level bisa turun!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?delete_entry=' + id + '&page=' + page + '&category=' + cat;
                }
            });
        });
    });

    // Konfirmasi hapus milestone & target
    document.querySelectorAll('.delete-milestone, .delete-target').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            let url = this.getAttribute('href');
            Swal.fire({
                title: 'Konfirmasi hapus',
                text: "Data akan dihapus permanen.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal'
            }).then((res) => {
                if (res.isConfirmed) window.location.href = url;
            });
        });
    });

    // Modal edit - menggunakan json_encode untuk keamanan data
    <?php if($editEntry): ?>
    var editModal = new bootstrap.Modal(document.getElementById('editModal'));
    document.getElementById('edit_id').value = <?= json_encode($editEntry['id']) ?>;
    document.getElementById('edit_title').value = <?= json_encode($editEntry['title']) ?>;
    document.getElementById('edit_category').value = <?= json_encode($editEntry['category']) ?>;
    document.getElementById('edit_description').value = <?= json_encode($editEntry['description']) ?>;
    document.getElementById('edit_points').value = <?= json_encode($editEntry['points']) ?>;
    document.getElementById('edit_entry_date').value = <?= json_encode($editEntry['entry_date']) ?>;
    editModal.show();
    <?php endif; ?>
</script>
</body>
</html>