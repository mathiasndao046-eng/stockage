<?php
require 'config.php';

if (estConnecte()) {
    header("Location: index.php");
    exit;
}

// Cookie "se souvenir de moi"
if (isset($_COOKIE['souvenir_gestion'])) {
    $pdo  = connexion();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_users = ?");
    $stmt->execute([$_COOKIE['souvenir_gestion']]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user_id']   = $user['id_users'];
        $_SESSION['user_nom']  = $user['users_name'];
        $_SESSION['user_role'] = $user['roles_nom_roles'];
        header("Location: index.php");
        exit;
    }
}

$erreur = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email']);
    $mdp      = $_POST['mdp'];
    $souvenir = isset($_POST['souvenir']);

    if (empty($email) || empty($mdp)) {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $pdo  = connexion();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE users_mail = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp, $user['use_mdp'])) {
            // Connexion réussie
            $_SESSION['user_id']   = $user['id_users'];
            $_SESSION['user_nom']  = $user['users_name'];
            $_SESSION['user_role'] = $user['roles_nom_roles'];

            // Cookie 30 jours
            if ($souvenir) {
                setcookie('souvenir_gestion', $user['id_users'], time() + (30 * 24 * 60 * 60), '/');
            }

            header("Location: index.php");
            exit;
        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion — Gestion Boutique</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f0f4f8;
        }

        .boite {
            background: white;
            padding: 35px 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            width: 380px;
        }

        .entete {
            text-align: center;
            margin-bottom: 25px;
        }
        .entete .icone { font-size: 40px; margin-bottom: 8px; }
        .entete h2 { color: #333; font-size: 22px; }
        .entete p { color: #888; font-size: 13px; margin-top: 4px; }

        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-size: 13px;
            font-weight: bold;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 16px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            background: #fafafa;
        }

        input:focus {
            outline: none;
            border-color: #2196F3;
            background: white;
        }

        .souvenir {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            font-size: 13px;
            color: #666;
            cursor: pointer;
        }
        .souvenir input { width: auto; margin: 0; }

        button {
            width: 100%;
            padding: 12px;
            background: #2196F3;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover { background: #1976D2; }

        .erreur {
            background: #fff0f0;
            border: 1px solid #ffcccc;
            color: #c0392b;
            padding: 10px 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .lien {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #888;
        }
        .lien a { color: #2196F3; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="boite">

    <div class="entete">
        <div class="icone">🏪</div>
        <h2>Connexion</h2>
        <p>Gestion de boutique & stocks</p>
    </div>

    <?php if ($erreur): ?>
        <div class="erreur">⚠️ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST">

        <label>Adresse email</label>
        <input type="email" name="email" placeholder="jean@boutique.fr" required>

        <label>Mot de passe</label>
        <input type="password" name="mdp" placeholder="Votre mot de passe" required>

        <label class="souvenir">
            <input type="checkbox" name="souvenir">
            Se souvenir de moi pendant 30 jours
        </label>

        <button type="submit">Se connecter</button>
    </form>

    <p class="lien">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
</div>
</body>
</html>
