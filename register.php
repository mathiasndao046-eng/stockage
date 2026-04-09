<?php
require 'config.php';

if (estConnecte()) {
    header("Location: index.php");
    exit;
}

$erreur = "";
$succes = "";

// Récupère les rôles disponibles
$pdo   = connexion();
$roles = $pdo->query("SELECT id_roles, nom_roles FROM roles")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom     = trim($_POST['nom']);
    $email   = trim($_POST['email']);
    $mdp     = $_POST['mdp'];
    $id_role = $_POST['id_role'];

    if (empty($nom) || empty($email) || empty($mdp) || empty($id_role)) {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif (strlen($mdp) < 6) {
        $erreur = "Le mot de passe doit faire au moins 6 caractères.";
    } else {
        // Récupère le nom du rôle choisi
        $stmt     = $pdo->prepare("SELECT nom_roles FROM roles WHERE id_roles = ?");
        $stmt->execute([$id_role]);
        $role     = $stmt->fetch();

        if (!$role) {
            $erreur = "Rôle invalide.";
        } else {
            // Vérifie si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id_users FROM users WHERE users_mail = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $erreur = "Cet email est déjà utilisé.";
            } else {
                // Crée le compte
                $hash = password_hash($mdp, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (users_name, users_mail, use_mdp, roles_id_roles, roles_nom_roles)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$nom, $email, $hash, $id_role, $role['nom_roles']]);
                $succes = "Compte créé avec succès !";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription — Gestion Boutique</title>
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
        .entete .icone {
            font-size: 40px;
            margin-bottom: 8px;
        }
        .entete h2 {
            color: #333;
            font-size: 22px;
        }
        .entete p {
            color: #888;
            font-size: 13px;
            margin-top: 4px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-size: 13px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        select {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 16px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            background: #fafafa;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #4CAF50;
            background: white;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover { background: #43A047; }

        .erreur {
            background: #fff0f0;
            border: 1px solid #ffcccc;
            color: #c0392b;
            padding: 10px 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .succes {
            background: #f0fff4;
            border: 1px solid #b2dfdb;
            color: #2e7d32;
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
        .lien a { color: #4CAF50; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="boite">

    <div class="entete">
        <div class="icone">🏪</div>
        <h2>Créer un compte</h2>
        <p>Gestion de boutique & stocks</p>
    </div>

    <?php if ($erreur): ?>
        <div class="erreur">⚠️ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php if ($succes): ?>
        <div class="succes">
            ✅ <?= $succes ?><br>
            <a href="login.php" style="color:#2e7d32;font-weight:bold;">→ Se connecter maintenant</a>
        </div>
    <?php else: ?>

    <form method="POST">

        <label>Nom complet</label>
        <input type="text" name="nom" placeholder="Jean Dupont" required>

        <label>Adresse email</label>
        <input type="email" name="email" placeholder="jean@boutique.fr" required>

        <label>Mot de passe</label>
        <input type="password" name="mdp" placeholder="Minimum 6 caractères" required>

        <label>Rôle</label>
        <select name="id_role" required>
            <option value="">-- Choisir un rôle --</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id_roles'] ?>">
                    <?= htmlspecialchars($r['nom_roles']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Créer mon compte</button>
    </form>

    <?php endif; ?>

    <p class="lien">Déjà un compte ? <a href="login.php">Se connecter</a></p>
</div>
</body>
</html>
