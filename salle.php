<?php
session_start();
require __DIR__ . '/db.php';

$user = $_SESSION['user'] ?? null;

// load salle from DB by id
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$room = false;
try {
    $pdo = getPdo();
    $stmt = $pdo->prepare('SELECT id, nom, capacite, description, emplacement, equipements, actif FROM salles WHERE id = ? AND actif = 1');
    $stmt->execute([$id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) 
{
    $room = false;
}

if (!$room) 
{
    header('Location: salles.php');
    exit;
}

// handle reservation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    $date = $_POST['date'] ?? '';
    $start = $_POST['start'] ?? '';
    $end = $_POST['end'] ?? '';
    $notes = $_POST['notes'] ?? '';
    if (!$date || !$start) {
        $postError = 'Date ou créneau manquant.';
    } else {
        if (empty($end)) $end = $start;
        // normalize to HH:MM
        $start = substr($start,0,5);
        $end = substr($end,0,5);
        if ($end < $start) {
            $postError = 'Le créneau de fin doit être après le créneau de début.';
        } else {
            try {
                // check overlap: same salle, same date, active, and NOT (existing_end <= new_start OR existing_start >= new_end)
                $check = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE salle_id = ? AND date_reservation = ? AND statut = 'active' AND NOT (heure_fin <= ? OR heure_debut >= ?)");
                $check->execute([$room['id'], $date, $start, $end]);
                $conflict = (int) $check->fetchColumn();
                if ($conflict > 0) {
                    $postError = 'Ce créneau est déjà réservé. Choisissez un autre horaire.';
                } else {
                    $ins = $pdo->prepare('INSERT INTO reservations (user_id, salle_id, date_reservation, heure_debut, heure_fin, statut) VALUES (?, ?, ?, ?, ?, ?)');
                    $ins->execute([$user['id'], $room['id'], $date, $start, $end, 'active']);
                    header('Location: reservations.php?created=1');
                    exit;
                }
            } catch (Exception $e) {
                $postError = 'Impossible d\'enregistrer la réservation.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($room['nom']) ?> — Réservation</title>
    <style>
        :root{--sidebar-width:260px;--brand-color:#0a276d;--muted:#64748b}
        body{margin:0;font-family:Inter,Arial,Helvetica,sans-serif;display:flex;min-height:100vh;background:#f2f4f8;color:#0b1220}

        .content{flex:1;padding:32px 56px}
        .back{color:#0b1220;text-decoration:none;display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:8px;margin-bottom:14px;background:#fff;border:1px solid rgba(15,23,42,0.06);box-shadow:0 6px 18px rgba(2,6,23,0.04);transition:transform .18s ease,box-shadow .18s ease}
        .back:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(2,6,23,0.08)}
        .back svg{width:16px;height:16px;flex:0 0 16px}

        main.content{transition:transform .32s ease,opacity .32s ease}
        main.content.transition-leave{transform:translateX(24px);opacity:0}

        .panel{background:#fff;border-radius:12px;padding:20px;border:1px solid rgba(15,23,42,0.04);box-shadow:0 12px 30px rgba(2,6,23,0.04);}
        .header-row{display:flex;justify-content:space-between;align-items:center;gap:20px}
        .room-title{font-size:22px;font-weight:700;margin:0}
        .room-meta{color:var(--muted);margin-top:6px}
        .tags{display:flex;gap:8px}
        .tag{background:#f1f5f9;border-radius:999px;padding:6px 10px;font-size:12px;color:#334155}
        .layout{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px;margin-top:18px;align-items:start}
        .slots{display:grid;grid-template-columns:repeat(auto-fit,minmax(100px,1fr));gap:10px;padding:12px}
        .slot{border:1px solid #e6edf5;padding:10px;border-radius:8px;text-align:center;cursor:pointer;background:#fff}
        .slot.selected{background:var(--brand-color);color:#fff;border-color:var(--brand-color)}
        .confirm{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:12px}
        .btn{background:var(--brand-color);color:#fff;padding:10px 14px;border-radius:8px;border:none;cursor:pointer}
        .btn.secondary{background:#fff;color:var(--brand-color);border:1px solid #e6edf5}
        .calendar{padding:12px}
        textarea{width:100%;min-height:80px;padding:10px;border-radius:8px;border:1px solid #e6edf5}

        @media (max-width:900px){
            .sidebar{width:80px;padding:18px 10px}
            .brand-text{display:none}
            .profile-box{display:none}
            .content{padding:20px}
            .layout{grid-template-columns:1fr;}
        }
    </style>
</head>
<body>
    <?php $activeMenu = 'salles'; include __DIR__ . '/sidebar.php'; ?>
    <main class="content">
        <a id="backBtn" class="back" href="salles.php">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path d="M15 18l-6-6 6-6" stroke="#0b1220" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Retour aux salles</span>
        </a>
        <?php if (!empty($postError)): ?>
            <div style="margin-top:12px;color:#b91c1c;font-weight:600"><?= htmlspecialchars($postError) ?></div>
        <?php endif; ?>

        <div class="panel">
            <div class="header-row">
                <div>
                    <h1 class="room-title"><?= htmlspecialchars($room['nom']) ?></h1>
                    <div class="room-meta">📍 <?= htmlspecialchars($room['emplacement'] ?? '') ?> &nbsp; • &nbsp; <?= htmlspecialchars($room['capacite']) ?> places</div>
                </div>
                <div class="tags">
                    <?php 
                    $equipements = !empty($room['equipements']) ? json_decode($room['equipements'], true) : [];
                    if (!empty($equipements) && is_array($equipements)): foreach ($equipements as $e): ?>
                        <div class="tag"><?= htmlspecialchars($e) ?></div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div style="margin-top:14px;color:#475569"><?= htmlspecialchars($room['description']) ?></div>
        </div>

        <form id="resForm" method="post">
        <div class="layout">
            <div class="panel">
                <h3>Date de réservation</h3>
                <div class="calendar">
                    <input id="resDate" name="date" type="date" value="<?= date('Y-m-d') ?>">
                </div>
            </div>

            <div class="panel">
                <h3>Créneaux horaires</h3>
                <p style="color:#64748b;margin:6px 0 12px 0">Sélectionnez un créneau de départ, puis (optionnel) un créneau de fin pour réserver plusieurs heures.</p>
                <div class="slots" id="slots">
                    <?php
                    $times = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00'];
                    foreach ($times as $t): ?>
                        <div class="slot" data-time="<?= $t ?>"><?= $t ?></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="panel">
                <h3>Confirmer la réservation</h3>
                <label style="display:block;margin-bottom:8px;color:#64748b">Notes (optionnel)</label>
                <textarea id="notes" name="notes" placeholder="Ex: Réunion de groupe pour projet..."></textarea>
                <input type="hidden" name="start" id="startInput" value="">
                <input type="hidden" name="end" id="endInput" value="">
                <div class="confirm">
                    <button class="btn secondary" id="cancelBtn" type="button">Annuler</button>
                    <button class="btn" id="confirmBtn" type="button">Valider la réservation</button>
                </div>
            </div>
        </div>
        </form>

        <script>
            (function(){
                var slots = Array.from(document.querySelectorAll('.slot'));
                var selected = [];
                slots.forEach(function(s){
                    s.addEventListener('click', function(){
                        var time = s.getAttribute('data-time');
                        if (s.classList.contains('selected')) {
                            s.classList.remove('selected');
                            selected = selected.filter(function(t){ return t !== time; });
                        } else {
                            if (selected.length >= 2) {
                                slots.forEach(function(x){ x.classList.remove('selected'); });
                                selected = [];
                            }
                            s.classList.add('selected');
                            selected.push(time);
                        }
                    });
                });

                document.getElementById('confirmBtn').addEventListener('click', function(){
                    var date = document.getElementById('resDate').value;
                    if (!date) { alert('Veuillez choisir une date'); return; }
                    if (selected.length === 0) { alert('Veuillez sélectionner au moins un créneau horaire'); return; }
                    var start = selected[0];
                    var end = selected.length === 2 ? selected[1] : selected[0];
                    document.getElementById('startInput').value = start;
                    document.getElementById('endInput').value = end;
                    // submit form
                    document.getElementById('resForm').submit();
                });

                document.getElementById('cancelBtn').addEventListener('click', function(){
                    slots.forEach(function(x){ x.classList.remove('selected'); });
                    selected = [];
                    document.getElementById('notes').value = '';
                });
            })();
        </script>
            <script>
                // Back button with transition
                (function(){
                    var back = document.getElementById('backBtn');
                    var container = document.querySelector('main.content');
                    if (!back || !container) return;
                    back.addEventListener('click', function(e){
                        e.preventDefault();
                        container.classList.add('transition-leave');
                        setTimeout(function(){
                            if (history.length > 1) {
                                history.back();
                            } else {
                                window.location.href = back.getAttribute('href');
                            }
                        }, 320);
                    });
                })();
            </script>
    </main>
</body>
</html>