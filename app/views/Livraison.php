<?php
include('header.php');

?>

<body>

<form method="POST" action="Livraison.php?route=livraisons/store">

    <h2>Création d'une livraison</h2>

    <!-- COLIS (MULTIPLE) -->
    <label>Colis à livrer</label>
    <select name="colis[]" multiple required size="5">
        <?php foreach ($colis as $c) { ?>
            <option value="<?= $c['id_colis'] ?>">
                <?= $c['reference'] ?> — <?= $c['poids_kg'] ?> kg
            </option>
        <?php } ?>
    </select>

    <br><br>

    <!-- CHAUFFEUR -->
    <label>Chauffeur</label>
    <select name="id_chauffeur" required>
        <?php foreach ($chauffeur as $ch){  ?>
            <option value="<?= $ch['id_chauffeur'] ?>">
                <?= $ch['nom'] ?> <?= $ch['prenom'] ?>
            </option>
        <?php } ?>
    </select>

    <br><br>

    <!-- VÉHICULE -->
    <label>Véhicule</label>
    <select name="id_vehicule" required>
        <?php foreach ($car as $v) { ?>
            <option value="<?= $v['id_vehicule'] ?>">
                <?= $v['immatriculation'] ?> — <?= $v['modele'] ?>
            </option>
        <?php } ?>
    </select>

    <br><br>

    <!-- COÛT VOITURE PAR LIVRAISON -->
    <label>Coût voiture (pour cette livraison)</label>
    <input type="number" step="0.01" name="cout_voiture" required>

    <br><br>

    <!-- ENTREPÔT -->
    <input type="hidden" name="id_entrepot" value="1">

    <!-- ADRESSE DESTINATION -->
    <label>Adresse de destination</label>
    <input type="text" name="adresse_destination" required>

    <br><br>

    <!-- DATE DE LIVRAISON -->
    <label>Date de livraison</label>
    <input type="date" name="date_livraison" required>

    <br><br>

    <!-- STATUT -->
    <label>Statut</label>
    <select name="statut" required>
        <option value="en_attente">En attente</option>
        <option value="livre">Livré</option>
        <option value="annule">Annulé</option>
    </select>
    <br><br>
    <button type="submit">Créer la livraison</button>
</form>
</body>
</html>
