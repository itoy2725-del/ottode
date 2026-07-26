<?php
// admin/ban_ip.php
require __DIR__ . '/../db.php';
session_start();
// Simple auth check – assume admin flag in session
if (empty($_SESSION['admin'])) {
    header('Location: /');
    exit;
}

$action = $_GET['action'] ?? '';
if ($action === 'add' && !empty($_POST['ip'])) {
    ip_ban_ekle($_POST['ip']);
    header('Location: ban_ip.php');
    exit;
}
if ($action === 'delete' && !empty($_GET['ip'])) {
    ip_ban_kaldir($_GET['ip']);
    header('Location: ban_ip.php');
    exit;
}

// Fetch banned IPs from DB
global $pdo;
$stmt = $pdo->query('SELECT ip FROM tapu_ip_banlist');
$bannedIps = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>IP Ban Yönetimi</title>
    <link rel="stylesheet" href="ban_ip.css">
</head>
<body>
    <h1>IP Ban Yönetimi</h1>
    <section>
        <h2>Mevcut Banlı IP'ler</h2>
        <ul>
            <?php foreach ($bannedIps as $ip): ?>
                <li><?= htmlspecialchars($ip) ?> <a href="?action=delete&ip=<?= urlencode($ip) ?>" onclick="return confirm('Bu IP\'yi kaldırmak istediğinizden emin misiniz?');">Kaldır</a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section>
        <h2>Yeni IP Ekle</h2>
        <form method="post" action="?action=add">
            <label for="ip">IP:</label>
            <input type="text" name="ip" id="ip" required pattern="^\d{1,3}(\.\d{1,3}){3}$" placeholder="123.45.67.89">
            <button type="submit">Ekle</button>
        </form>
    </section>
</body>
</html>
