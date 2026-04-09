<?php
require 'config.php';
proteger();

// Seul l'Admin peut gérer les catégories
if ($_SESSION['user_role'] != 'Admin') {
    header("Location: ventes.php");
    exit;
}

$erreur = "";
$succes = "";
$pdo    = connexion();

// ── SUPPRIMER ──
if (isset($_GET['supprimer'])) {
    $id   = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM produits WHERE categories_id_categories = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        $erreur = "Impossible de supprimer : des produits utilisent cette catégorie.";
    } else {
        $pdo->prepare("DELETE FROM categories WHERE id_categories = ?")->execute([$id]);
        $succes = "Catégorie supprimée.";
    }
}

// ── CHARGER POUR MODIFICATION ──
$cat_edit = null;
if (isset($_GET['modifier'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id_categories = ?");
    $stmt->execute([(int)$_GET['modifier']]);
    $cat_edit = $stmt->fetch();
}

// ── ENREGISTRER ──
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom    = trim($_POST['nom']);
    $id_edit = $_POST['id_edit'] ?? null;

    if (empty($nom)) {
        $erreur = "Le nom de la catégorie est obligatoire.";
    } elseif ($id_edit) {
        // MODIFIER
        $pdo->prepare("UPDATE categories SET nom_categories = ? WHERE id_categories = ?")
            ->execute([$nom, $id_edit]);
        $succes   = "Catégorie modifiée avec succès !";
        $cat_edit = null;
    } else {
        // AJOUTER
        $pdo->prepare("INSERT INTO categories (nom_categories) VALUES (?)")->execute([$nom]);
        $succes = "Catégorie \"$nom\" ajoutée !";
    }
}

// ── LISTE ──
$categories = $pdo->query(
    "SELECT c.id_categories, c.nom_categories,
            COUNT(p.id_produits) as nb_produits
     FROM categories c
     LEFT JOIN produits p ON p.categories_id_categories = c.id_categories
     GROUP BY c.id_categories
     ORDER BY c.nom_categories"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Catégories — Gestion Boutique</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f4f8; min-height: 100vh; }

        nav {
            background: #1565C0; color: white;
            padding: 14px 30px;
            display: flex; justify-content: space-between; align-items: center;
        }
        nav .titre { font-size: 18px; font-weight: bold; }
        nav .titre span { font-size: 22px; margin-right: 8px; }
        nav .liens { display: flex; align-items: center; gap: 12px; }
        nav .user { font-size: 13px; opacity: .85; }
        nav a {
            background: white; color: #1565C0;
            padding: 6px 14px; border-radius: 6px;
            text-decoration: none; font-size: 13px; font-weight: bold;
        }
        nav a:hover { background: #e3f2fd; }

        .page { max-width: 750px; margin: 35px auto; padding: 0 20px; }

        .carte {
            background: white; border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 30px 35px; margin-bottom: 30px;
        }
        .carte.edition { border-left: 4px solid #f57c00; }
        .carte h2 {
            font-size: 18px; color: #333;
            margin-bottom: 20px; padding-bottom: 12px;
            border-bottom: 2px solid #f0f4f8;
        }
        .carte.edition h2 { color: #f57c00; }

        label { display: block; margin-bottom: 5px; color: #555; font-size: 13px; font-weight: bold; }
        input[type="text"] {
            width: 100%; padding: 10px 12px;
            border: 1px solid #ddd; border-radius: 7px;
            font-size: 14px; background: #fafafa; margin-bottom: 15px;
        }
        input:focus { outline: none; border-color: #1565C0; background: white; }

        .btns-form { display: flex; gap: 10px; }
        .btn-bleu {
            padding: 11px 28px; background: #1565C0; color: white;
            border: none; border-radius: 7px; font-size: 14px; cursor: pointer; font-weight: bold;
        }
        .btn-bleu:hover { background: #0d47a1; }
        .btn-orange {
            padding: 11px 28px; background: #f57c00; color: white;
            border: none; border-radius: 7px; font-size: 14px; cursor: pointer; font-weight: bold;
        }
        .btn-orange:hover { background: #e65100; }
        .btn-annuler {
            padding: 11px 20px; background: #f5f5f5; color: #666;
            border: 1px solid #ddd; border-radius: 7px; font-size: 14px;
            cursor: pointer; text-decoration: none; display: inline-block; font-weight: bold;
        }
        .btn-annuler:hover { background: #eee; }

        .erreur {
            background: #fff0f0; border: 1px solid #ffcccc; color: #c0392b;
            padding: 10px 14px; border-radius: 7px; font-size: 13px; margin-bottom: 16px;
        }
        .succes {
            background: #f0fff4; border: 1px solid #b2dfdb; color: #2e7d32;
            padding: 10px 14px; border-radius: 7px; font-size: 13px; margin-bottom: 16px;
        }

        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        thead tr { background: #1565C0; color: white; }
        thead th { padding: 12px 14px; text-align: left; font-size: 13px; }
        tbody tr { border-bottom: 1px solid #f0f4f8; }
        tbody tr:hover { background: #f8fbff; }
        tbody td { padding: 11px 14px; color: #444; }

        .badge-nb {
            background: #e8f5e9; color: #2e7d32;
            padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: bold;
        }
        .btn-edit {
            padding: 5px 11px; background: #fff3e0; color: #f57c00;
            border: 1px solid #ffcc80; border-radius: 5px;
            text-decoration: none; font-size: 12px; font-weight: bold; margin-right: 5px;
        }
        .btn-edit:hover { background: #ffe0b2; }
        .btn-del {
            padding: 5px 11px; background: #ffebee; color: #c0392b;
            border: 1px solid #ffcdd2; border-radius: 5px;
            text-decoration: none; font-size: 12px; font-weight: bold;
        }
        .btn-del:hover { background: #ffcdd2; }
        .vide { text-align: center; padding: 30px; color: #aaa; font-size: 14px; }
    </style>
</head>
<body>

<nav>
    <div class="titre"><span>🏪</span> Gestion Boutique</div>
    <div class="liens">
        <span class="user">👤 <?= htmlspecialchars($_SESSION['user_nom']) ?></span>
        <a href="index.php">Accueil</a>
        <a href="produits.php">Produits</a>
        <a href="ventes.php">Ventes</a>
        <a href="logout.php">Déconnexion</a>
    </div>
</nav>

<div class="page">

    <div class="carte <?= $cat_edit ? 'edition' : '' ?>">
        <h2><?= $cat_edit ? '✏️ Modifier la catégorie' : '🏷️ Ajouter une catégorie' ?></h2>

        <?php if ($erreur): ?><div class="erreur">⚠️ <?= htmlspecialchars($erreur) ?></div><?php endif; ?>
        <?php if ($succes): ?><div class="succes">✅ <?= htmlspecialchars($succes) ?></div><?php endif; ?>

        <form method="POST">
            <?php if ($cat_edit): ?>
                <input type="hidden" name="id_edit" value="<?= $cat_edit['id_categories'] ?>">
            <?php endif; ?>

            <label>Nom de la catégorie</label>
            <input type="text" name="nom"
                   value="<?= $cat_edit ? htmlspecialchars($cat_edit['nom_categories']) : '' ?>"
                   placeholder="Ex : Vêtements, Chaussures..." required>

            <div class="btns-form">
                <?php if ($cat_edit): ?>
                    <button type="submit" class="btn-orange">💾 Enregistrer</button>
                    <a href="categories.php" class="btn-annuler">✕ Annuler</a>
                <?php else: ?>
                    <button type="submit" class="btn-bleu">➕ Ajouter</button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="carte">
        <h2>📋 Liste des catégories (<?= count($categories) ?>)</h2>

        <?php if (empty($categories)): ?>
            <p class="vide">Aucune catégorie pour le moment.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nom</th>
                    <th>Nb produits</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td style="color:#aaa"><?= $c['id_categories'] ?></td>
                    <td><strong><?= htmlspecialchars($c['nom_categories']) ?></strong></td>
                    <td><span class="badge-nb"><?= $c['nb_produits'] ?> produit(s)</span></td>
                    <td>
                        <a href="categories.php?modifier=<?= $c['id_categories'] ?>" class="btn-edit">✏️ Modifier</a>
                        <a href="categories.php?supprimer=<?= $c['id_categories'] ?>"
                           class="btn-del"
                           onclick="return confirm('Supprimer cette catégorie ?')">🗑️ Supprimer</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
