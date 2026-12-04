<?php include('header.php'); ?>
<body>
    <h2>Chiffre d'Affaire Total</h2>
</body>
<?php if (!empty($result)) { ?>
    <table>
        <tr>
            <th>id_livraison</th>
            <th>chiffre_affaire</th>
        </tr>
        <?php foreach ($result as $row) { ?>
            <tr>
                <td><?= htmlspecialchars($row['id_livraison']) ?></td>
                <td><?= htmlspecialchars($row['chiffre_affaire']) ?></td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>