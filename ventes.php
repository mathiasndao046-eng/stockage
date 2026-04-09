<?php
require 'config.php';
proteger();

$erreur = "";
$succes = "";
$pdo    = connexion();

// Produits avec stock disponible
$produits = $pdo->query(
    "SELECT p.id_produits, p.nom_produit, p.prix_produit, COALESCE(s.qte, 0) as qte
     FROM produits p
     LEFT JOIN stocks s ON s.produits_id_produits = p.id_produits
     ORDER BY p.nom_produit"
)->fetchAll();

// ── ENREGISTRER UNE VENTE ──
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom_client  = trim($_POST['nom_client']);
    $produit_ids = $_POST['produit_id'] ?? [];
    $quantites   = $_POST['quantite']   ?? [];

    if (empty($nom_client)) {
        $erreur = "Veuillez entrer le nom du client.";
    } elseif (empty($produit_ids)) {
        $erreur = "Ajoutez au moins un produit.";
    } else {
        // Vérifie les stocks
        $ok = true;
        foreach ($produit_ids as $i => $id_produit) {
            $qte = (int)$quantites[$i];
            $stmt = $pdo->prepare(
                "SELECT p.nom_produit, COALESCE(s.qte,0) as stock
                 FROM produits p LEFT JOIN stocks s ON s.produits_id_produits = p.id_produits
                 WHERE p.id_produits = ?"
            );
            $stmt->execute([$id_produit]);
            $row = $stmt->fetch();
            if (!$row || $row['stock'] < $qte) {
                $erreur = "Stock insuffisant pour \"" . htmlspecialchars($row['nom_produit']) . "\" (disponible : " . ($row['stock'] ?? 0) . ")";
                $ok = false;
                break;
            }
        }

        if ($ok) {
            // Crée la vente
            $pdo->prepare("INSERT INTO ventes (date_vente, nom_client, users_id_users) VALUES (NOW(),?,?)")
                ->execute([$nom_client, $_SESSION['user_id']]);
            $id_vente = $pdo->lastInsertId();

            foreach ($produit_ids as $i => $id_produit) {
                $qte = (int)$quantites[$i];

                // Prix unitaire
                $stmt = $pdo->prepare("SELECT prix_produit FROM produits WHERE id_produits = ?");
                $stmt->execute([$id_produit]);
                $prix_total = $stmt->fetchColumn() * $qte;

                // Détail vente
                $pdo->prepare("INSERT INTO detail_v (qte, prix_v, ventes_id_ventes, produits_id_produits) VALUES (?,?,?,?)")
                    ->execute([$qte, $prix_total, $id_vente, $id_produit]);

                // Réduit le stock
                $pdo->prepare("UPDATE stocks SET qte = qte - ? WHERE produits_id_produits = ?")
                    ->execute([$qte, $id_produit]);
            }

            $succes = "Vente enregistrée pour \"$nom_client\" !";

            // Recharge les produits avec stocks mis à jour
            $produits = $pdo->query(
                "SELECT p.id_produits, p.nom_produit, p.prix_produit, COALESCE(s.qte,0) as qte
                 FROM produits p LEFT JOIN stocks s ON s.produits_id_produits = p.id_produits
                 ORDER BY p.nom_produit"
            )->fetchAll();
        }
    }
}

// Dernières ventes
$ventes = $pdo->query(
    "SELECT v.id_ventes, v.date_vente, v.nom_client, u.users_name,
            SUM(d.prix_v) as total,
            GROUP_CONCAT(p.nom_produit, ' x', d.qte SEPARATOR ' | ') as produits_liste
     FROM ventes v
     JOIN users u    ON u.id_users         = v.users_id_users
     JOIN detail_v d ON d.ventes_id_ventes = v.id_ventes
     JOIN produits p ON p.id_produits      = d.produits_id_produits
     GROUP BY v.id_ventes
     ORDER BY v.date_vente DESC
     LIMIT 15"
)->fetchAll();

// Stocks actuels
$stocks = $pdo->query(
    "SELECT p.nom_produit, c.nom_categories, COALESCE(s.qte,0) as qte, p.prix_produit
     FROM produits p
     JOIN categories c ON c.id_categories = p.categories_id_categories
     LEFT JOIN stocks s ON s.produits_id_produits = p.id_produits
     ORDER BY s.qte ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ventes — Gestion Boutique</title>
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

        .page { max-width: 1000px; margin: 35px auto; padding: 0 20px; }

        /* Grille 2 colonnes pour vente + stocks */
        .grille-page {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .carte {
            background: white; border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 25px 30px; margin-bottom: 25px;
        }
        .carte h2 {
            font-size: 17px; color: #333;
            margin-bottom: 18px; padding-bottom: 12px;
            border-bottom: 2px solid #f0f4f8;
        }

        label { display: block; margin-bottom: 5px; color: #555; font-size: 13px; font-weight: bold; }

        input[type="text"], select, input[type="number"] {
            width: 100%; padding: 9px 12px;
            border: 1px solid #ddd; border-radius: 7px;
            font-size: 13px; background: #fafafa;
        }
        input:focus, select:focus { outline: none; border-color: #1565C0; background: white; }

        .champ { margin-bottom: 14px; }

        .ligne-produit {
            background: #f8fbff; border: 1px solid #e3f2fd;
            border-radius: 8px; padding: 10px 12px;
            margin-bottom: 10px;
            display: grid; grid-template-columns: 2fr 1fr auto;
            gap: 8px; align-items: end;
        }
        .btn-suppr {
            padding: 9px 12px; background: #ffebee; color: #c0392b;
            border: none; border-radius: 6px; cursor: pointer; font-size: 14px;
        }
        .btn-suppr:hover { background: #ffcdd2; }

        .btn-ajouter {
            padding: 8px 16px; background: #e8f5e9; color: #2e7d32;
            border: 1px dashed #81c784; border-radius: 7px;
            cursor: pointer; font-size: 13px; font-weight: bold;
            margin-bottom: 14px;
        }
        .btn-ajouter:hover { background: #c8e6c9; }

        .btn-valider {
            width: 100%; padding: 12px; background: #1565C0; color: white;
            border: none; border-radius: 7px; font-size: 15px;
            cursor: pointer; font-weight: bold;
        }
        .btn-valider:hover { background: #0d47a1; }

        .erreur {
            background: #fff0f0; border: 1px solid #ffcccc; color: #c0392b;
            padding: 10px 12px; border-radius: 7px; font-size: 13px; margin-bottom: 14px;
        }
        .succes {
            background: #f0fff4; border: 1px solid #b2dfdb; color: #2e7d32;
            padding: 10px 12px; border-radius: 7px; font-size: 13px; margin-bottom: 14px;
        }

        /* Tableau stocks */
        .stock-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 9px 0; border-bottom: 1px solid #f0f4f8; font-size: 13px;
        }
        .stock-item:last-child { border-bottom: none; }
        .stock-nom { color: #333; font-weight: bold; }
        .stock-cat { color: #999; font-size: 11px; }
        .qte-ok   { background: #e8f5e9; color: #2e7d32; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .qte-bas  { background: #fff3e0; color: #f57c00; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .qte-zero { background: #ffebee; color: #c0392b; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }

        /* Tableau ventes */
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead tr { background: #1565C0; color: white; }
        thead th { padding: 11px 13px; text-align: left; }
        tbody tr { border-bottom: 1px solid #f0f4f8; }
        tbody tr:hover { background: #f8fbff; }
        tbody td { padding: 10px 13px; color: #444; }
        .total { font-weight: bold; color: #1565C0; }
        .produits-liste { color: #888; font-size: 12px; }
        .vide { text-align: center; padding: 25px; color: #aaa; font-size: 14px; }
    </style>
</head>
<body>

<nav>
    <div class="titre"><span>🏪</span> Gestion Boutique</div>
    <div class="liens">
        <span class="user">👤 <?= htmlspecialchars($_SESSION['user_nom']) ?></span>
        <a href="index.php">Accueil</a>
        <?php if ($_SESSION['user_role'] == 'Admin'): ?>
            <a href="categories.php">Catégories</a>
            <a href="produits.php">Produits</a>
        <?php endif; ?>
        <a href="logout.php">Déconnexion</a>
    </div>
</nav>

<div class="page">

    <div class="grille-page">

        <!-- ── FORMULAIRE VENTE ── -->
        <div class="carte">
            <h2>🛒 Nouvelle vente</h2>

            <?php if ($erreur): ?><div class="erreur">⚠️ <?= htmlspecialchars($erreur) ?></div><?php endif; ?>
            <?php if ($succes): ?><div class="succes">✅ <?= htmlspecialchars($succes) ?></div><?php endif; ?>

            <form method="POST" id="form-vente">
                <div class="champ">
                    <label>Nom du client</label>
                    <input type="text" name="nom_client" placeholder="Ex : Marie Kofi" required>
                </div>

                <label>Produits</label>
                <div id="lignes">
                    <div class="ligne-produit">
                        <div>
                            <label>Produit</label>
                            <select name="produit_id[]" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($produits as $p): ?>
                                    <option value="<?= $p['id_produits'] ?>"
                                        <?= $p['qte'] <= 0 ? 'disabled' : '' ?>>
                                        <?= htmlspecialchars($p['nom_produit']) ?>
                                        (<?= $p['qte'] ?> dispo — <?= number_format($p['prix_produit'], 0, ',', ' ') ?> FCFA)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label>Qté</label>
                            <input type="number" name="quantite[]" min="1" value="1" required>
                        </div>
                        <button type="button" class="btn-suppr" onclick="supprimerLigne(this)">✕</button>
                    </div>
                </div>

                <button type="button" class="btn-ajouter" onclick="ajouterLigne()">➕ Ajouter un produit</button>
                <button type="submit" class="btn-valider">✔ Valider la vente</button>
            </form>
        </div>

        <!-- ── STOCKS EN TEMPS RÉEL ── -->
        <div class="carte">
            <h2>📦 Stocks disponibles</h2>
            <?php if (empty($stocks)): ?>
                <p class="vide">Aucun produit enregistré.</p>
            <?php else: ?>
                <?php foreach ($stocks as $s): ?>
                <div class="stock-item">
                    <div>
                        <div class="stock-nom"><?= htmlspecialchars($s['nom_produit']) ?></div>
                        <div class="stock-cat"><?= htmlspecialchars($s['nom_categories']) ?></div>
                    </div>
                    <?php if ($s['qte'] <= 0): ?>
                        <span class="qte-zero">Rupture ❌</span>
                    <?php elseif ($s['qte'] <= 5): ?>
                        <span class="qte-bas"><?= $s['qte'] ?> restants ⚠️</span>
                    <?php else: ?>
                        <span class="qte-ok"><?= $s['qte'] ?> en stock</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

    <!-- ── HISTORIQUE DES VENTES ── -->
    <div class="carte">
        <h2>📋 Historique des ventes</h2>

        <?php if (empty($ventes)): ?>
            <p class="vide">Aucune vente enregistrée.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Produits</th>
                    <th>Vendeur</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ventes as $v): ?>
                <tr>
                    <td style="color:#aaa"><?= $v['id_ventes'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($v['date_vente'])) ?></td>
                    <td><strong><?= htmlspecialchars($v['nom_client']) ?></strong></td>
                    <td class="produits-liste"><?= htmlspecialchars($v['produits_liste']) ?></td>
                    <td><?= htmlspecialchars($v['users_name']) ?></td>
                    <td class="total"><?= number_format($v['total'], 0, ',', ' ') ?> FCFA</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div>

<script>
const optionsProduits = `<?php foreach ($produits as $p): ?><option value="<?= $p['id_produits'] ?>" <?= $p['qte'] <= 0 ? 'disabled' : '' ?>><?= htmlspecialchars($p['nom_produit']) ?> (<?= $p['qte'] ?> dispo — <?= number_format($p['prix_produit'], 0, ',', ' ') ?> FCFA)</option><?php endforeach; ?>`;

function ajouterLigne() {
    const div = document.createElement('div');
    div.className = 'ligne-produit';
    div.innerHTML = `
        <div>
            <label>Produit</label>
            <select name="produit_id[]" required>
                <option value="">-- Choisir --</option>
                ${optionsProduits}
            </select>
        </div>
        <div>
            <label>Qté</label>
            <input type="number" name="quantite[]" min="1" value="1" required>
        </div>
        <button type="button" class="btn-suppr" onclick="supprimerLigne(this)">✕</button>
    `;
    document.getElementById('lignes').appendChild(div);
}

function supprimerLigne(btn) {
    if (document.querySelectorAll('.ligne-produit').length > 1) {
        btn.closest('.ligne-produit').remove();
    }
}
</script>

</body>
</html>
