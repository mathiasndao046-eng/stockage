<?php
require 'config.php';
proteger();

if ($_SESSION['user_role'] != 'Admin') {
    header("Location: ventes.php");
    exit;
}

$erreur = "";
$succes = "";
$pdo = connexion();

$categories = $pdo->query("SELECT id_categories, nom_categories FROM categories")->fetchAll();

// ── SUPPRIMER ──
if (isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM detail_v WHERE produits_id_produits = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        $erreur = "Impossible de supprimer : ce produit est lié à des ventes.";
    } else {
        $pdo->prepare("DELETE FROM stocks  WHERE produits_id_produits = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM produits WHERE id_produits = ?")->execute([$id]);
        $succes = "Produit supprimé avec succès.";
    }
}

// ── CHARGER POUR MODIFICATION ──
$produit_edit = null;
if (isset($_GET['modifier'])) {
    $id = (int)$_GET['modifier'];
    $stmt = $pdo->prepare(
        "SELECT p.*, s.qte FROM produits p
         LEFT JOIN stocks s ON s.produits_id_produits = p.id_produits
         WHERE p.id_produits = ?"
    );
    $stmt->execute([$id]);
    $produit_edit = $stmt->fetch();
}

// ── ENREGISTRER (ajout ou modif) ──
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom          = trim($_POST['nom']);
    $id_categorie = $_POST['id_categorie'];
    $prix         = $_POST['prix'];
    $quantite     = $_POST['quantite'];
    $id_edit      = $_POST['id_edit'] ?? null;

    if (empty($nom) || empty($id_categorie) || $prix === '' || $quantite === '') {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif (!is_numeric($prix) || $prix < 0) {
        $erreur = "Le prix doit être un nombre valide.";
    } elseif (!is_numeric($quantite) || $quantite < 0) {
        $erreur = "La quantité doit être un nombre valide.";
    } elseif ($id_edit) {
        // MODIFICATION
        $pdo->prepare("UPDATE produits SET nom_produit=?, prix_produit=?, categories_id_categories=? WHERE id_produits=?")
            ->execute([$nom, $prix, $id_categorie, $id_edit]);
        $pdo->prepare("UPDATE stocks SET qte=? WHERE produits_id_produits=?")
            ->execute([$quantite, $id_edit]);
        $succes = "Produit \"$nom\" modifié avec succès !";
        $produit_edit = null;
    } else {
        // AJOUT
        $pdo->prepare("INSERT INTO produits (nom_produit, prix_produit, categories_id_categories) VALUES (?,?,?)")
            ->execute([$nom, $prix, $id_categorie]);
        $id_produit = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO stocks (qte, date_entre, produits_id_produits) VALUES (?, NOW(), ?)")
            ->execute([$quantite, $id_produit]);
        $succes = "Produit \"$nom\" ajouté avec succès !";
    }
}

// Liste produits
$produits = $pdo->query(
    "SELECT p.id_produits, p.nom_produit, p.prix_produit, p.categories_id_categories,
            c.nom_categories, s.qte
     FROM produits p
     JOIN categories c ON c.id_categories = p.categories_id_categories
     LEFT JOIN stocks s ON s.produits_id_produits = p.id_produits
     ORDER BY p.id_produits DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Produits — Gestion Boutique</title>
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

        .page { max-width: 960px; margin: 35px auto; padding: 0 20px; }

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

        .grille { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .champ-plein { grid-column: 1 / -1; }

        label { display: block; margin-bottom: 5px; color: #555; font-size: 13px; font-weight: bold; }

        input[type="text"], input[type="number"], select {
            width: 100%; padding: 10px 12px;
            border: 1px solid #ddd; border-radius: 7px;
            font-size: 14px; background: #fafafa;
        }
        input:focus, select:focus { outline: none; border-color: #1565C0; background: white; }

        .btns-form { display: flex; gap: 10px; margin-top: 18px; }

        .btn-bleu {
            padding: 11px 28px; background: #1565C0; color: white;
            border: none; border-radius: 7px; font-size: 14px;
            cursor: pointer; font-weight: bold;
        }
        .btn-bleu:hover { background: #0d47a1; }

        .btn-orange {
            padding: 11px 28px; background: #f57c00; color: white;
            border: none; border-radius: 7px; font-size: 14px;
            cursor: pointer; font-weight: bold;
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
            padding: 10px 14px; border-radius: 7px; font-size: 13px; margin-bottom: 18px;
        }
        .succes {
            background: #f0fff4; border: 1px solid #b2dfdb; color: #2e7d32;
            padding: 10px 14px; border-radius: 7px; font-size: 13px; margin-bottom: 18px;
        }
        .alerte-info {
            background: #fff8e1; border: 1px solid #ffe082; color: #f57f17;
            padding: 10px 14px; border-radius: 7px; font-size: 13px; margin-bottom: 18px;
        }

        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        thead tr { background: #1565C0; color: white; }
        thead th { padding: 12px 14px; text-align: left; font-size: 13px; }
        tbody tr { border-bottom: 1px solid #f0f4f8; }
        tbody tr:hover { background: #f8fbff; }
        tbody td { padding: 11px 14px; color: #444; }

        .badge-cat {
            background: #e3f2fd; color: #1565C0;
            padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: bold;
        }
        .badge-qte { font-weight: bold; color: #2e7d32; }
        .badge-qte.bas { color: #c0392b; }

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
        <a href="ventes.php">Ventes</a>
        <a href="logout.php">Déconnexion</a>
    </div>
</nav>

<div class="page">

    <!-- FORMULAIRE -->
    <div class="carte <?= $produit_edit ? 'edition' : '' ?>">
        <h2><?= $produit_edit ? '✏️ Modifier le produit' : '📦 Ajouter un produit' ?></h2>

        <?php if ($erreur): ?>
            <div class="erreur">⚠️ <?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        <?php if ($succes): ?>
            <div class="succes">✅ <?= htmlspecialchars($succes) ?></div>
        <?php endif; ?>
        <?php if (empty($categories)): ?>
            <div class="alerte-info">
                ⚠️ Aucune catégorie trouvée. Ajoutez-en dans phpMyAdmin :<br>
                <code>INSERT INTO categories (nom_categories) VALUES ('Vêtements');</code>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?php if ($produit_edit): ?>
                <input type="hidden" name="id_edit" value="<?= $produit_edit['id_produits'] ?>">
            <?php endif; ?>

            <div class="grille">
                <div class="champ-plein">
                    <label>Nom du produit</label>
                    <input type="text" name="nom"
                           value="<?= $produit_edit ? htmlspecialchars($produit_edit['nom_produit']) : '' ?>"
                           placeholder="Ex : T-shirt blanc" required>
                </div>
                <div>
                    <label>Catégorie</label>
                    <select name="id_categorie" required>
                        <option value="">-- Choisir --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id_categories'] ?>"
                                <?= ($produit_edit && $produit_edit['categories_id_categories'] == $cat['id_categories']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nom_categories']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Prix (FCFA)</label>
                    <input type="number" name="prix" min="0"
                           value="<?= $produit_edit ? $produit_edit['prix_produit'] : '' ?>"
                           placeholder="Ex : 5000" required>
                </div>
                <div>
                    <label>Quantité en stock</label>
                    <input type="number" name="quantite" min="0"
                           value="<?= $produit_edit ? $produit_edit['qte'] : '' ?>"
                           placeholder="Ex : 50" required>
                </div>
            </div>

            <div class="btns-form">
                <?php if ($produit_edit): ?>
                    <button type="submit" class="btn-orange">💾 Enregistrer les modifications</button>
                    <a href="produits.php" class="btn-annuler">✕ Annuler</a>
                <?php else: ?>
                    <button type="submit" class="btn-bleu">➕ Ajouter le produit</button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- LISTE -->
    <div class="carte">
        <h2>📋 Liste des produits (<?= count($produits) ?>)</h2>

        <?php if (empty($produits)): ?>
            <p class="vide">Aucun produit enregistré pour le moment.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nom du produit</th>
                    <th>Catégorie</th>
                    <th>Prix</th>
                    <th>Quantité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                <tr>
                    <td style="color:#aaa"><?= $p['id_produits'] ?></td>
                    <td><strong><?= htmlspecialchars($p['nom_produit']) ?></strong></td>
                    <td><span class="badge-cat"><?= htmlspecialchars($p['nom_categories']) ?></span></td>
                    <td><?= number_format($p['prix_produit'], 0, ',', ' ') ?> FCFA</td>
                    <td>
                        <span class="badge-qte <?= $p['qte'] <= 5 ? 'bas' : '' ?>">
                            <?= $p['qte'] ?> unités <?= $p['qte'] <= 5 ? '⚠️' : '' ?>
                        </span>
                    </td>
                    <td>
                        <a href="produits.php?modifier=<?= $p['id_produits'] ?>" class="btn-edit">✏️ Modifier</a>
                        <a href="produits.php?supprimer=<?= $p['id_produits'] ?>"
                           class="btn-del"
                           onclick="return confirm('Supprimer ce produit ?')">🗑️ Supprimer</a>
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
