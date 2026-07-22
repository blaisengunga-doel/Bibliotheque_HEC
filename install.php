<?php
require __DIR__ . '/db.php';

try {
    $pdo = getPdo();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL,
            prenom TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS salles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL UNIQUE,
            capacite INTEGER NOT NULL,
            description TEXT,
            emplacement TEXT,
            equipements TEXT,
            actif INTEGER NOT NULL DEFAULT 1
        )"
    );

    $columns = $pdo->query("PRAGMA table_info(salles)")->fetchAll(PDO::FETCH_ASSOC);
    $required = ['actif' => "ALTER TABLE salles ADD COLUMN actif INTEGER NOT NULL DEFAULT 1",
                 'emplacement' => "ALTER TABLE salles ADD COLUMN emplacement TEXT",
                 'equipements' => "ALTER TABLE salles ADD COLUMN equipements TEXT"];
    foreach ($required as $name => $alter) {
        $has = false;
        foreach ($columns as $column) {
            if ($column['name'] === $name) {
                $has = true;
                break;
            }
        }
        if (!$has) {
            $pdo->exec($alter);
        }
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS reservations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            salle_id INTEGER NOT NULL,
            date_reservation TEXT NOT NULL,
            heure_debut TEXT NOT NULL,
            heure_fin TEXT NOT NULL,
            statut TEXT NOT NULL DEFAULT 'active',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(user_id) REFERENCES users(id),
            FOREIGN KEY(salle_id) REFERENCES salles(id)
        )"
    );

    $pdo->exec(
        "INSERT OR IGNORE INTO salles (id, nom, capacite, description, emplacement, equipements, actif) VALUES
        (1, 'Salle 101', 10, 'Salle de lecture individuelle', 'Bâtiment A - Rez-de-chaussée', 'Wi-Fi, prises électriques, climatisation', 1),
        (2, 'Salle 202', 20, 'Salle de travail de groupe', 'Bâtiment B - 1er étage', 'Wi-Fi, tableau blanc, vidéoprojecteur', 1),
        (3, 'Salle 303', 15, 'Salle de lecture calme', 'Bâtiment C - 2e étage', 'Wi-Fi, projecteur, prises électriques', 1)"
    );

    echo "Base de données initialisée avec succès.\n";
} catch (PDOException $e) {
    echo 'Erreur d\'initialisation : ' . $e->getMessage() . "\n";
    exit(1);
}
