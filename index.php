<?php
require 'config.php';
proteger();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Accueil — Gestion Boutique</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, sans-serif;
            min-height: 100vh;
            background: #f0f4f8;
        }

        /* Barre du haut */
        nav {
            background: #1565C0;
            color: white;
            padding: 14px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        nav .titre { font-size: 18px; font-weight: bold; }
        nav .titre span { font-size: 22px; margin-right: 8px; }
        nav .infos-user { font-size: 13px; display: flex; align-items: center; gap: 15px; }
        nav .badge-role {
            background: rgba(255,255,255,0.2);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
        nav a {
            background: white;
            color: #1565C0;
            padding: 6px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }
        nav a:hover { background: #e3f2fd; }

        /* Contenu */
        .contenu {
            max-width: 700px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .carte {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 35px 40px;
            text-align: center;
        }

        .carte .icone { font-size: 50px; margin-bottom: 15px; }
        .carte h2 { color: #333; font-size: 24px; margin-bottom: 8px; }
        .carte p { color: #888; font-size: 15px; line-height: 1.6; }

        .infos-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 25px;
        }

        .info-bloc {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            text-align: left;
        }
        .info-bloc .label {
            font-size: 11px;
            color: #999;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .info-bloc .valeur {
            font-size: 15px;
            color: #333;
            font-weight: bold;
        }
        .btn-produits {
            display: inline-block;
            margin: 20px 0 10px;
            padding: 12px 30px;
            background: #1565C0;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-size: 15px;
            font-weight: bold;
        }
        .btn-produits:hover { background: #0d47a1; }
        .badge-role-grand {
            display: inline-block;
            background: #e3f2fd;
            color: #1565C0;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<nav>
    <div class="titre">
        <span>🏪</span> Gestion Boutique
    </div>
    <div class="infos-user">
        <span>👤 <?= htmlspecialchars($_SESSION['user_nom']) ?></span>
        <span class="badge-role"><?= htmlspecialchars($_SESSION['user_role']) ?></span>
        <a href="logout.php">Déconnexion</a>
    </div>
</nav>

<div class="contenu">
    <div class="carte">
        <div class="icone">✅</div>
        <h2>Bienvenue, <?= htmlspecialchars($_SESSION['user_nom']) ?> !</h2>
        <p>Vous êtes connecté à votre espace de gestion de boutique et de stocks.</p>

        <a href="produits.php" class="btn-produits">📦 Gérer les produits</a>

        <div class="infos-grid">
            <div class="info-bloc">
                <div class="label">Nom</div>
                <div class="valeur"><?= htmlspecialchars($_SESSION['user_nom']) ?></div>
            </div>
            <div class="info-bloc">
                <div class="label">Rôle</div>
                <div class="valeur">
                    <span class="badge-role-grand"><?= htmlspecialchars($_SESSION['user_role']) ?></span>
                </div>
            </div>
            <div class="info-bloc">
                <div class="label">ID utilisateur</div>
                <div class="valeur">#<?= $_SESSION['user_id'] ?></div>
            </div>
            <div class="info-bloc">
                <div class="label">Statut</div>
                <div class="valeur" style="color:#2e7d32">● Connecté</div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
