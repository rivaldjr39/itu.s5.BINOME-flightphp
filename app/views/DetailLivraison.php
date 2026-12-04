<?php 
include('header.php');
?>
<style>
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        border: 1px solid #ddd;
        padding: 8px;
    }
    th {
        background-color: #f2f2f2;
        text-align: left;
    }
</style>
<body>
<?php if (!empty($result)) { ?>
    <table>
        <tr>
            <th>id_colis</th>
            <th>id_chauffeur</th>
            <th>id_vehicule</th>
            <th>id_entrepot</th>
            <th>adresse_destination</th>
            <th>statut</th>
            <th>date_livraison</th>
            <th>cout_revient</th>
            <th>reference</th>
            <th>chauffeur_nom</th>
            <th>chauffeur_prenom</th>
            <th>immatriculation</th>
        </tr>
        <?php foreach($result as $row) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['id_colis']); ?></td>
                <td><?php echo htmlspecialchars($row['id_chauffeur']); ?></td>
                <td><?php echo htmlspecialchars($row['id_vehicule']); ?></td>
                <td><?php echo htmlspecialchars($row['id_entrepot']); ?></td>
                <td><?php echo htmlspecialchars($row['adresse_destination']); ?></td>
                <td><?php echo htmlspecialchars($row['statut']); ?></td>
                <td><?php echo htmlspecialchars($row['date_livraison']); ?></td>
                <td><?php echo htmlspecialchars($row['cout_revient']); ?></td>
                <td><?php echo htmlspecialchars($row['reference']); ?></td>
                <td><?php echo htmlspecialchars($row['chauffeur_nom']); ?></td>
                <td><?php echo htmlspecialchars($row['chauffeur_prenom']); ?></td>
                <td><?php echo htmlspecialchars($row['immatriculation']); ?></td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>
</body>
</html>