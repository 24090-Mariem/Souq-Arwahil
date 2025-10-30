<?php
session_start();

// Redirection si l'utilisateur n'est pas connecté
if (!isset($_SESSION['utilisateur'])) {
    // Stocke l'URL actuelle pour redirection après connexion
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: connexion.php");
    exit();
}

// Récupérer les infos utilisateur depuis la session dans une variable locale
$utilisateur = $_SESSION['utilisateur'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Profil Utilisateur</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }

        header {
            background-color: #4a90e2;
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .logo {
            width: 60px;
            height: 60px;
            position: absolute;
            left: 20px;
            top: 10px;
        }

        .container {
            max-width: 500px;
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        h1 {
            color: #333;
        }

        .info {
            margin: 10px 0;
            font-size: 18px;
        }

        .logout {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .logout:hover {
            background: #c0392b;
        }
    </style>
</head>
<body>

<header>
    <img src="logo.png" alt="Logo" class="logo">
    <h2>Mon Profil</h2>
</header>

<div class="container">
    <h1>Bienvenue, <?= htmlspecialchars($utilisateur['nom'] ?? 'Utilisateur') ?> !</h1>

    <div class="info"><strong>Nom complet :</strong> <?= htmlspecialchars($utilisateur['nom'] ?? '-') ?></div>
    <div class="info"><strong>Email :</strong> <?= htmlspecialchars($utilisateur['email'] ?? '-') ?></div>
    <div class="info"><strong>Rôle :</strong> <?= htmlspecialchars($utilisateur['role'] ?? '-') ?></div>

    <a class="logout" href="logout.php">Se déconnecter</a>
</div>

</body>
</html>
