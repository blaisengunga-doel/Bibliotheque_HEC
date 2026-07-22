<?php
session_start();
require __DIR__ . '/db.php';

$user = $_SESSION['user'] ?? null;
$action = $_GET['action'] ?? '';
$room = ['id' => 0, 'nom' => '', 'capacite' => '', 'description' => '', 'emplacement' => '', 'equipements' => '', 'actif' => 1];
$error = '';
$success = '';
$editing = false;

try {
    $pdo = getPdo();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $roomId = (int) ($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $capacite = (int) ($_POST['capacite'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $emplacement = trim($_POST['emplacement'] ?? '');
        $equipements = trim($_POST['equipements'] ?? '');
        $actif = isset($_POST['actif']) ? 1 : 0;

        if ($nom === '' || $capacite <= 0) {
            $error = 'Le nom et la capacité sont obligatoires.';
        } else {
            if ($roomId > 0) {
                $stmt = $pdo->prepare('UPDATE salles SET nom = ?, capacite = ?, description = ?, emplacement = ?, equipements = ?, actif = ? WHERE id = ?');
                $stmt->execute([$nom, $capacite, $description, $emplacement, $equipements, $actif, $roomId]);
                $success = 'Salle mise à jour avec succès.';
                $action = '';
            } else {
                $stmt = $pdo->prepare('INSERT INTO salles (nom, capacite, description, emplacement, equipements, actif) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$nom, $capacite, $description, $emplacement, $equipements, $actif]);
                $success = 'Nouvelle salle créée avec succès.';
                $action = '';
            }
        }
    }

    if ($action === 'edit' && isset($_GET['id'])) {
        $editing = true;
        $roomId = (int) $_GET['id'];
        $stmt = $pdo->prepare('SELECT id, nom, capacite, description, emplacement, equipements, actif FROM salles WHERE id = ?');
        $stmt->execute([$roomId]);
        $room = $stmt->fetch() ?: $room;
    }

    if ($action === 'disable' && isset($_GET['id'])) {
        $stmt = $pdo->prepare('UPDATE salles SET actif = 0 WHERE id = ?');
        $stmt->execute([(int) $_GET['id']]);
        header('Location: salles.php?success=disabled');
        exit;
    }

    if ($action === 'enable' && isset($_GET['id'])) {
        $stmt = $pdo->prepare('UPDATE salles SET actif = 1 WHERE id = ?');
        $stmt->execute([(int) $_GET['id']]);
        header('Location: salles.php?success=enabled');
        exit;
    }

    if (!$success && isset($_GET['success'])) {
        if ($_GET['success'] === 'disabled') {
            $success = 'Salle désactivée.';
        } elseif ($_GET['success'] === 'enabled') {
            $success = 'Salle réactivée.';
        }
    }

    $stmt = $pdo->query('SELECT id, nom, capacite, description, emplacement, equipements, actif FROM salles ORDER BY actif DESC, nom');
    $rooms = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Impossible de charger les salles. Veuillez vérifier la base de données. (' . htmlspecialchars($e->getMessage()) . ')';
    @file_put_contents(__DIR__ . '/salles_error.log', date('c') . ' - ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
    $rooms = [];
}

$rooms = $rooms ?: [
    [ 'id' => 1, 'nom' => 'Salle Avicenne', 'capacite' => 20, 'description' => 'Salle de lecture silencieuse idéale pour le travail individuel', 'emplacement' => 'Bâtiment A - Rez-de-chaussée', 'equipements' => 'Wi-Fi, prises électriques, climatisation', 'equip' => ['Wi-Fi','prises électriques','climatisation'], 'actif' => 1 ],
    [ 'id' => 2, 'nom' => 'Salle Ibn Khaldoun', 'capacite' => 8, 'description' => 'Salle de travail en groupe avec tableau blanc', 'emplacement' => 'Bâtiment B - 1er étage', 'equipements' => 'Wi‑Fi, tableau blanc, vidéoprojecteur, climatisation', 'equip' => ['Wi‑Fi','tableau blanc','vidéoprojecteur','climatisation'], 'actif' => 1 ],
    [ 'id' => 3, 'nom' => 'Salle Farabi', 'capacite' => 4, 'description' => 'Petite salle de réunion pour discussions', 'emplacement' => 'Bâtiment C - 2e étage', 'equipements' => 'Wi‑Fi, tableau blanc', 'equip' => ['Wi‑Fi','tableau blanc'], 'actif' => 1 ],
    [ 'id' => 4, 'nom' => 'Salle Rushd', 'capacite' => 30, 'description' => 'Grande salle de lecture avec accès aux ressources numériques', 'emplacement' => 'Bâtiment A - 3e étage', 'equipements' => 'Wi‑Fi, ordinateurs, imprimante, climatisation', 'equip' => ['Wi‑Fi','ordinateurs','imprimante','climatisation'], 'actif' => 1 ],
    [ 'id' => 5, 'nom' => 'Salle Al-Kindi', 'capacite' => 6, 'description' => 'Salle de travail collaboratif', 'emplacement' => 'Bâtiment B - Sous-sol', 'equipements' => 'Wi‑Fi, écran interactif, prises électriques', 'equip' => ['Wi‑Fi','écran interactif','prises électriques'], 'actif' => 1 ],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Salles de lecture</title>
    <style>
        /* Reuse styles similar to Index.php */
        body { margin:0;font-family:Arial,Helvetica,sans-serif;display:flex;min-height:100vh;background:#f2f4f8;color:#0b1220 }
        .content{flex:1;min-width:0;padding:40px 56px}
        .page-header{margin:0 0 6px 0;font-size:28px}
        .page-sub{color:#64748b;margin:0 0 18px 0}

        .search-box{display:flex;justify-content:flex-end;margin-bottom:18px}
        .search-box input{width:100%;max-width:320px;padding:10px 12px;border-radius:8px;border:1px solid #e6edf5;background:#fff;box-sizing:border-box}
        .btn-primary{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;background:#0a276d;color:#fff;text-decoration:none;border:none;cursor:pointer}
        .btn-secondary{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;background:#fff;color:#0a276d;text-decoration:none;border:1px solid #d8e1ef;cursor:pointer}
        .form-panel{background:#fff;border-radius:18px;padding:24px;margin:20px 0;box-shadow:0 12px 30px rgba(2,6,23,0.05);border:1px solid rgba(15,23,42,0.08)}
        .form-panel h2{margin-top:0;margin-bottom:16px}
        .field{margin-bottom:16px}
        .field label{display:block;margin-bottom:8px;font-weight:600;color:#0f172a}
        .field input,.field textarea{width:100%;padding:12px 14px;border:1px solid #d8e1ef;border-radius:12px;background:#fff;font-family:inherit;box-sizing:border-box}
        .field textarea{min-height:120px;resize:vertical}
        .field-inline{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .message{padding:12px 14px;border-radius:12px;margin-bottom:16px}
        .message.success{background:#d1fae5;color:#065f46}
        .message.error{background:#fee2e2;color:#991b1b}

        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px;margin-top:12px}
        .room-card{background:#fff;border-radius:12px;padding:18px;box-shadow:0 12px 30px rgba(2,6,23,0.05);border:1px solid rgba(15,23,42,0.04);position:relative}
        .room-top{background:#0a276d;color:#fff;border-radius:8px;padding:10px 14px;position:absolute;left:16px;right:16px;top:-18px;display:flex;justify-content:space-between;align-items:center}
        .room-title{font-weight:700;font-size:16px;color:#0b1220;margin-top:14px}
        .room-meta{font-size:13px;color:#64748b;margin:8px 0}
        .room-desc{color:#475569;padding-top:12px;border-top:1px solid #eef2f7;margin-top:12px}
        .equip-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
        .tag{background:#f1f5f9;border-radius:999px;padding:6px 10px;font-size:12px;color:#334155}
        .status-pill{background:rgba(255,255,255,0.18);color:#fff;padding:4px 10px;border-radius:999px;font-size:11px;display:inline-flex;align-items:center;gap:6px}
        .see-btn{display:block;margin-top:16px;padding:10px 12px;border-radius:8px;border:1px solid #e6edf5;background:#fff;color:#0a276d;text-align:center;text-decoration:none}
        .see-btn.disabled{background:#f8fafc;color:#94a3b8;border-color:#e2e8f0;cursor:not-allowed}
        .badge{background:#e6eefc;color:#0a276d;padding:6px 8px;border-radius:999px;font-size:12px}
    </style>
</head>
<body>
    <?php $activeMenu = 'salles'; include __DIR__ . '/sidebar.php'; ?>

    <main class="content">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px">
            <div>
                <h1 class="page-header">Salles de lecture</h1>
                <p class="page-sub">Consultez les espaces disponibles et réservez votre place.</p>
            </div>
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                <a class="btn-primary" href="salles.php?action=new">Ajouter une salle</a>
                <div class="search-box">
                    <input type="search" placeholder="Rechercher une salle, équipement...">
                </div>
            </div>
        </div>

        <?php if ($action === 'new' || $editing): ?>
            <section class="form-panel">
                <h2><?= $editing ? 'Modifier la salle' : 'Nouvelle salle' ?></h2>
                <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                <form method="post" action="salles.php<?= $editing ? '?action=edit&id=' . urlencode($room['id']) : '?action=new' ?>">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($room['id']) ?>">
                    <div class="field">
                        <label for="nom">Nom de la salle</label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($room['nom']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="capacite">Capacité</label>
                        <input type="number" id="capacite" name="capacite" min="1" value="<?= htmlspecialchars($room['capacite']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="emplacement">Emplacement</label>
                        <input type="text" id="emplacement" name="emplacement" value="<?= htmlspecialchars($room['emplacement'] ?? '') ?>" placeholder="Bâtiment A - Rez-de-chaussée">
                    </div>
                    <div class="field">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4"><?= htmlspecialchars($room['description']) ?></textarea>
                    </div>
                    <div class="field">
                        <label for="equipements">Équipements</label>
                        <input type="text" id="equipements" name="equipements" value="<?= htmlspecialchars($room['equipements'] ?? '') ?>" placeholder="Wi-Fi, prises électriques, climatisation">
                        <small style="color:#64748b;display:block;margin-top:6px;font-size:13px">Séparez chaque équipement par une virgule.</small>
                    </div>
                    <div class="field field-inline">
                        <label><input type="checkbox" name="actif" value="1" <?= $room['actif'] ? 'checked' : '' ?>> Salle active</label>
                    </div>
                    <button class="btn-primary" type="submit"><?= $editing ? 'Enregistrer' : 'Créer' ?></button>
                    <a class="btn-secondary" href="salles.php">Annuler</a>
                </form>
            </section>
        <?php endif; ?>

        <div class="grid">
            <?php foreach ($rooms as $index => $r): ?>
                <div class="room-card">
                    <div class="room-top">
                        <div style="font-weight:700;color:#fff"><?= htmlspecialchars($r['nom'] ?? $r['title'] ?? 'Salle') ?></div>
                        <div style="display:flex;align-items:center;gap:8px">
                            <div class="badge"><?= htmlspecialchars($r['capacite'] ?? $r['places'] ?? '') ?> places</div>
                            <div class="status-pill"><?= $r['actif'] ? 'Active' : 'Désactivée' ?></div>
                        </div>
                    </div>
                    <div class="room-title"><?= htmlspecialchars($r['nom'] ?? $r['title'] ?? 'Salle') ?></div>
                    <div class="room-meta">📍 <?= htmlspecialchars($r['emplacement'] ?? $r['building'] ?? '') ?></div>
                    <div class="room-desc"><?= htmlspecialchars($r['description'] ?? $r['desc'] ?? '') ?></div>
                    <div class="equip-tags">
                        <?php
                        $equipmentTags = [];
                        if (!empty($r['equip']) && is_array($r['equip'])) {
                            $equipmentTags = $r['equip'];
                        } elseif (!empty($r['equipements'])) {
                            $equipmentTags = array_filter(array_map('trim', explode(',', $r['equipements'])));
                        }
                        foreach ($equipmentTags as $e): ?>
                            <div class="tag"><?= htmlspecialchars($e) ?></div>
                        <?php endforeach; ?>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:14px">
                        <?php if (!empty($r['actif'])): ?>
                            <a class="see-btn" href="salle.php?id=<?= htmlspecialchars($r['id'] ?? $index) ?>">Voir les disponibilités</a>
                        <?php else: ?>
                            <span class="see-btn disabled">Salle désactivée</span>
                        <?php endif; ?>
                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                            <a class="btn-secondary" href="salles.php?action=edit&id=<?= htmlspecialchars($r['id']) ?>">Modifier</a>
                            <?php if ($r['actif']): ?>
                                <a class="btn-secondary" href="salles.php?action=disable&id=<?= htmlspecialchars($r['id']) ?>">Désactiver</a>
                            <?php else: ?>
                                <a class="btn-secondary" href="salles.php?action=enable&id=<?= htmlspecialchars($r['id']) ?>">Réactiver</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    </body>
</html>
