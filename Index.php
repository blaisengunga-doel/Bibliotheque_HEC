<?php
session_start();
require __DIR__ . '/db.php';

$user = $_SESSION['user'] ?? null;
$activeReservations = 0;
$totalReservations = 0;
$sallesDisponibles = 0;
$nextReservation = null;
$dashboardError = '';

try {
    $pdo = getPdo();

    $activeReservations = (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut = 'active'")->fetchColumn();
    $totalReservations = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
    $totalSalles = (int) $pdo->query('SELECT COUNT(*) FROM salles')->fetchColumn();
    $sallesDisponibles = max(0, $totalSalles - $activeReservations);

    if ($user) {
        $stmt = $pdo->prepare(
            "SELECT r.date_reservation, r.heure_debut, r.heure_fin, s.nom
             FROM reservations r
             JOIN salles s ON s.id = r.salle_id
             WHERE r.user_id = ? AND r.statut = 'active' AND r.date_reservation >= date('now')
             ORDER BY r.date_reservation, r.heure_debut
             LIMIT 1"
        );
        $stmt->execute([$user['id']]);
        $nextReservation = $stmt->fetch();
    }
} catch (PDOException $e) {
    $dashboardError = 'Impossible de charger les données du tableau de bord. Veuillez initialiser la base de données via install.php.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliothèque universitaire</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
            min-height: 100vh;
            background: #f2f4f8;
        }
        .content {
            flex: 1;
            padding: 32px;
        }
        .page-header {
            margin-top: 0;
            color: #0f1d40;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 24px;
        }
        .card {
            background: #fff;
            padding: 20px;
            border-radius: 18px;
            box-shadow: 0 18px 40px rgba(15,29,64,0.06);
        }
        .card a {
            color: #0a276d;
            text-decoration: none;
            font-weight: 600;
        }
        .dashboard-header p {
            margin: 8px 0 0;
            color: #4b5563;
            max-width: 600px;
            line-height: 1.6;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-top: 24px;
        }
        .stat-card {
            background: #fff;
            padding: 24px;
            border-radius: 18px;
            box-shadow: 0 18px 40px rgba(15,29,64,0.06);
            border: 1px solid rgba(15,29,64,0.08);
        }
        .stat-card-primary {
            border-color: #2d6cdf;
        }
        .stat-title {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .stat-value {
            font-size: 34px;
            font-weight: 700;
            color: #111827;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-top: 28px;
        }
        .panel {
            background: #fff;
            border-radius: 24px;
            padding: 26px;
            box-shadow: 0 18px 40px rgba(15,29,64,0.06);
            border: 1px solid rgba(15,29,64,0.08);
        }
        .panel-large {
            min-height: 320px;
        }
        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 22px;
        }
        .panel-header h2 {
            margin: 0;
            font-size: 18px;
            color: #111827;
        }
        .button-small {
            background: #ffffff;
            color: #0a276d;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .panel-empty {
            border: 1px dashed #d1d5db;
            border-radius: 22px;
            padding: 40px 32px;
            text-align: center;
        }
        .panel-empty .panel-icon {
            font-size: 28px;
            margin-bottom: 18px;
        }
        .panel-empty h3 {
            margin: 0;
            font-size: 20px;
            margin-bottom: 12px;
        }
        .panel-empty p {
            color: #6b7280;
            line-height: 1.7;
            margin: 0 0 22px;
        }
        .button-primary {
            display: inline-block;
            background: #0a276d;
            color: #fff;
            border-radius: 12px;
            padding: 12px 22px;
            text-decoration: none;
            font-weight: 600;
        }
        .panel-side {
            display: grid;
            gap: 20px;
        }
        .action-panel h3,
        .rules-panel h3 {
            margin-top: 0;
            font-size: 18px;
            color: #111827;
        }
        .action-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 18px;
            border-radius: 18px;
            background: #f8fafc;
            margin-bottom: 12px;
        }
        .action-item span {
            font-size: 20px;
            line-height: 1;
        }
        .action-item strong {
            display: block;
            margin-bottom: 6px;
            font-size: 15px;
        }
        .action-item p {
            margin: 0;
            color: #6b7280;
            line-height: 1.5;
            font-size: 14px;
        }
        .rules-panel {
            background: #eff6ff;
        }
        .rules-panel ul {
            padding-left: 18px;
            margin: 10px 0 0;
            color: #475569;
            line-height: 1.75;
        }
        .rules-panel li {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <?php $activeMenu = 'dashboard'; include __DIR__ . '/sidebar.php'; ?>

    <main class="content">
        <div class="dashboard-header">
            <div>
                <h1 class="page-header">Tableau de bord</h1>
                <p>Bienvenue sur le système de réservation de la bibliothèque universitaire.</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-title">Réservations Actives</div>
                <div class="stat-value"><?= $activeReservations ?></div>
            </div>
            <div class="stat-card stat-card-primary">
                <div class="stat-title">Salles Disponibles</div>
                <div class="stat-value"><?= $sallesDisponibles ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Total Réservations (Global)</div>
                <div class="stat-value"><?= $totalReservations ?></div>
            </div>
        </div>

        <div class="dashboard-grid">
            <section class="panel panel-large">
                <div class="panel-header">
                    <h2>Vos prochaines réservations</h2>
                    <a class="button-small" href="reservations.php">Voir tout</a>
                </div>
                <?php if ($user && $nextReservation): ?>
                    <div class="panel-empty">
                        <div class="panel-icon">📅</div>
                        <h3><?= htmlspecialchars($nextReservation['nom']) ?></h3>
                        <p>Le <?= htmlspecialchars($nextReservation['date_reservation']) ?> de <?= htmlspecialchars($nextReservation['heure_debut']) ?> à <?= htmlspecialchars($nextReservation['heure_fin']) ?>.</p>
                        <a class="button-primary" href="reservations.php">Voir mes réservations</a>
                    </div>
                <?php else: ?>
                    <div class="panel-empty">
                        <div class="panel-icon">📅</div>
                        <h3>Aucune réservation à venir</h3>
                        <p>Vous n'avez pas de réservation prévue prochainement. Réservez une salle pour votre prochaine session d'étude.</p>
                        <a class="button-primary" href="salles.php">Réserver une salle</a>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="panel-side">
                <div class="panel action-panel">
                    <h3>Actions rapides</h3>
                    <div class="action-item"><span>📚</span><div><strong>Explorer les salles</strong><p>Trouver l'espace idéal pour étudier</p></div></div>
                    <div class="action-item"><span>🗓️</span><div><strong>Gérer vos réservations</strong><p>Modifier ou annuler une session</p></div></div>
                </div>
                <div class="panel rules-panel">
                    <h3>Règlement</h3>
                    <ul>
                        <li>Respectez les horaires de votre réservation.</li>
                        <li>Annulez au moins 2 heures à l'avance si vous ne pouvez pas venir.</li>
                        <li>Le silence est de rigueur dans les salles communes.</li>
                    </ul>
                </div>
            </aside>
        </div>
    </main>

    </body>
</html>
