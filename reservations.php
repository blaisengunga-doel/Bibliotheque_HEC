<?php
session_start();
require __DIR__ . '/db.php';

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: login.php');
    exit;
}

$pdo = getPdo();

// handle cancel action
if (isset($_GET['cancel'])) {
    $id = (int)$_GET['cancel'];
    // ensure reservation belongs to user
    $stmt = $pdo->prepare('SELECT id FROM reservations WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $user['id']]);
    if ($stmt->fetch()) {
        $upd = $pdo->prepare("UPDATE reservations SET statut = 'cancelled' WHERE id = ?");
        $upd->execute([$id]);
        header('Location: reservations.php?cancelled=1');
        exit;
    }
}

$stmt = $pdo->prepare('SELECT r.*, s.nom AS salle_nom FROM reservations r JOIN salles s ON s.id = r.salle_id WHERE r.user_id = ? ORDER BY r.date_reservation DESC, r.heure_debut');
$stmt->execute([$user['id']]);
$reservations = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mes réservations</title>
    <style>
        :root{--brand:#0a276d;--muted:#64748b}
        body{margin:0;font-family:Inter,Arial,Helvetica,sans-serif;display:flex;min-height:100vh;background:#f6f8fb;color:#0b1220}

        .main{flex:1;padding:32px 56px}
        .page-header{margin:0 0 8px 0;font-size:28px}
        .page-sub{color:var(--muted);margin:0 0 18px 0}

        .tabs{display:flex;gap:8px;margin-bottom:18px}
        .tab{background:#fff;padding:8px 12px;border-radius:8px;border:1px solid #eef2f6;color:var(--muted);cursor:pointer}
        .tab.active{background:#fff;border-color:#e0e7ff;color:var(--brand);font-weight:600}

        .empty-box{border:1px dashed #e6edf5;background:#fff;padding:48px;border-radius:10px;display:grid;place-items:center;color:var(--muted);min-height:160px}
        .empty-icon{width:48px;height:48px;background:#f1f5f9;border-radius:50%;display:grid;place-items:center;margin-bottom:12px}
        .empty-title{font-weight:700;margin-bottom:6px}
        .empty-desc{max-width:560px;text-align:center}

        .card{background:#fff;padding:18px;border-radius:12px;border:1px solid rgba(15,23,42,0.04);box-shadow:0 12px 30px rgba(2,6,23,0.04);margin-bottom:12px}
        .row{display:flex;justify-content:space-between;align-items:center}
        .meta{color:var(--muted);font-size:14px}
        .btn{background:#ef4444;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none}

        @media (max-width:900px){.main{padding:20px}}
    </style>
</head>
<body>
    <?php $activeMenu = 'reservations'; include __DIR__ . '/sidebar.php'; ?>

    <main class="main">
        <h1 class="page-header">Mes réservations</h1>
        <p class="page-sub">Gérez vos réservations passées et à venir.</p>

        <?php
        $tab = $_GET['tab'] ?? 'active';
        ?>
        <div class="tabs">
            <a class="tab <?= $tab === 'active' ? 'active' : '' ?>" href="reservations.php?tab=active">Actives</a>
            <a class="tab <?= $tab === 'all' ? 'active' : '' ?>" href="reservations.php?tab=all">Toutes</a>
            <a class="tab <?= $tab === 'cancelled' ? 'active' : '' ?>" href="reservations.php?tab=cancelled">Annulées</a>
        </div>

        <?php
        // filter according to tab
        $filtered = $reservations;
        if ($tab === 'active') {
            $filtered = array_filter($reservations, function($r){ return $r['statut'] === 'active'; });
        } elseif ($tab === 'cancelled') {
            $filtered = array_filter($reservations, function($r){ return $r['statut'] !== 'active'; });
        }
        ?>

        <?php if (empty($filtered)): ?>
            <div class="empty-box">
                <div style="text-align:center">
                    <div class="empty-icon">📅</div>
                    <div class="empty-title">Aucune réservation</div>
                    <div class="empty-desc">Vous n'avez aucune réservation correspondant à ce critère.</div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($filtered as $r): ?>
                <div class="card">
                    <div class="row">
                        <div>
                            <div style="font-weight:700"><?= htmlspecialchars($r['salle_nom']) ?></div>
                            <div class="meta"><?= htmlspecialchars($r['date_reservation']) ?> • <?= htmlspecialchars($r['heure_debut']) ?> - <?= htmlspecialchars($r['heure_fin']) ?></div>
                        </div>
                        <div style="text-align:right">
                            <div style="margin-bottom:6px;color:<?= $r['statut'] === 'active' ? '#047857' : '#9ca3af' ?>;font-weight:700"><?= htmlspecialchars($r['statut']) ?></div>
                            <?php if ($r['statut'] === 'active'): ?>
                                <a class="btn" href="reservations.php?cancel=<?= $r['id'] ?>">Annuler</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
