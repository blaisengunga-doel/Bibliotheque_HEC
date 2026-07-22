<?php
require __DIR__ . '/db.php';

session_start();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($nom === '' || $prenom === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $message = 'Veuillez remplir tous les champs.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Adresse email invalide.';
        $messageType = 'error';
    } elseif (strlen($password) < 6) {
        $message = 'Le mot de passe doit contenir au moins 6 caractères.';
        $messageType = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = 'Les mots de passe ne correspondent pas.';
        $messageType = 'error';
    } else {
        try {
            $pdo = getPdo();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $message = 'Cette adresse email est déjà utilisée.';
                $messageType = 'error';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (nom, prenom, email, password_hash) VALUES (?, ?, ?, ?)');
                $stmt->execute([$nom, $prenom, $email, $passwordHash]);

                $message = 'Inscription réussie. Vous pouvez maintenant vous connecter.';
                $messageType = 'success';
            }
        } catch (PDOException $e) {
            $message = 'Une erreur est survenue : ' . $e->getMessage();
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
    <title>Créer un compte</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f5f7fb;
            font-family: Arial, sans-serif;
            color: #1f2937;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 28px;
            box-shadow: 0 18px 50px rgba(15, 23, 42, 0.08);
            padding: 36px 32px;
            box-sizing: border-box;
        }
        .card h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }
        .card p.subtitle {
            margin: 10px 0 28px;
            color: #6b7280;
            font-size: 15px;
            line-height: 1.6;
        }
        .button-google,
        .button-primary,
        .button-outline {
            width: 100%;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 15px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s ease, border-color 0.2s ease;
            text-decoration: none;
        }
        .button-google {
            background: #f8fafc;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            margin-bottom: 18px;
        }
        .button-google:hover {
            background: #edf2f7;
        }
        .button-google span {
            margin-left: 10px;
        }
        .button-primary {
            background: #0b4da7;
            color: #ffffff;
            border: 1px solid #0b4da7;
        }
        .button-primary:hover {
            background: #0a3d8a;
        }
        .button-outline {
            background: #ffffff;
            color: #0b4da7;
            border: 1px solid #0b4da7;
            margin-top: 12px;
        }
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            color: #9ca3af;
            margin: 24px 0;
        }
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }
        .divider:not(:empty)::before {
            margin-right: 12px;
        }
        .divider:not(:empty)::after {
            margin-left: 12px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: #374151;
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid #d2d6dc;
            font-size: 15px;
            color: #0f172a;
            box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none;
            border-color: #0b4da7;
            box-shadow: 0 0 0 3px rgba(11, 77, 167, 0.12);
        }
        .message {
            margin-bottom: 20px;
            padding: 14px 16px;
            border-radius: 12px;
            font-size: 14px;
        }
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .footer-text {
            text-align: center;
            margin-top: 20px;
            color: #6b7280;
            font-size: 14px;
        }
        .footer-link {
            color: #0b4da7;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>Créer votre compte</h1>
        <p class="subtitle">Welcome! Please fill in the details to get started.</p>

        <?php if ($message !== ''): ?>
            <div class="message <?= $messageType === 'success' ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php">
            <button type="button" class="button-google">
                <img src="https://www.google.com/favicon.ico" alt="Google" width="18" height="18">
                <span>Continue with Google</span>
            </button>

            <div class="divider">or</div>

            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" placeholder="Entrez votre nom" required>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" placeholder="Entrez votre prénom" required>
            </div>

            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Create a password" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
            </div>

            <button type="submit" class="button-primary">Continue</button>
        </form>

        <div class="footer-text">
            Already have an account? <a class="footer-link" href="login.php">Sign in</a>
        </div>
    </div>
</body>
</html>
