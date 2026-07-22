<?php
require __DIR__ . '/db.php';
session_start();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $message = 'Veuillez saisir votre email et votre mot de passe.';
        $messageType = 'error';
    } else {
        try {
            $pdo = getPdo();
            $stmt = $pdo->prepare('SELECT id, nom, prenom, email, password_hash FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $message = 'Email ou mot de passe incorrect.';
                $messageType = 'error';
            } else {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'nom' => $user['nom'],
                    'prenom' => $user['prenom'],
                    'email' => $user['email'],
                ];

                header('Location: menu.php');
                exit;
            }
        } catch (PDOException $e) {
            $message = 'Erreur de connexion : ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 32px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(23, 3, 84, 0.08);
        }
        .login-card h1 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 28px;
            color: #0f1d40;
        }
        .login-card p {
            margin-top: 0;
            margin-bottom: 28px;
            color: #6d7c95;
        }
        .login-card input {
            width: 100%;
            padding: 14px 16px;
            margin-bottom: 16px;
            border: 1px solid #d8e1ef;
            border-radius: 12px;
            font-size: 15px;
            outline: none;
            box-sizing: border-box;
        }
        .login-card button {
            width: 100%;
            padding: 14px 16px;
            border: none;
            border-radius: 12px;
            background: #0a276d;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
        }
        .login-card button:hover {
            background: #081f5b;
        }
        .login-card .link-button {
            width: 100%;
            margin-top: 10px;
            padding: 14px 16px;
            border: 1px solid #0a276d;
            border-radius: 12px;
            background: #ffffff;
            color: #0a276d;
            text-decoration: none;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            font-size: 16px;
        }
        .message {
            margin-bottom: 18px;
            padding: 12px 14px;
            border-radius: 12px;
            color: #fff;
        }
        .message.error {
            background: #d64545;
        }
        .message.success {
            background: #2d8a45;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h1>Bibliothèque Universitaire</h1>
        <p>Connectez-vous pour réserver une salle de lecture ou consulter vos réservations.</p>

        <?php if ($message !== ''): ?>
            <div class="message <?= $messageType === 'success' ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Mot de passe" required>
            <button type="submit">Se connecter</button>
        </form>

        <a class="link-button" href="register.php">Créer un compte</a>
    </div>
</body>
</html>
