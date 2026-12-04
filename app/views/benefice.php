<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bénéfices</title>
     <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="/assets/css/bootstrap/bootstrap.min.css">
    <script src="/assets/js/bootstrap/bootstrap.bundle.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
<?php include('header.php'); ?>

<h1>Page des bénéfices</h1>

<!-- ================= BENEFICE JOURNALIER ================= -->
<div class="section mt-5">
<div class="row d-flex justify-content-center mt-5">
        <div class="col-md-4 col-12" >
            <h2 class="">Bénéfices journaliers</h2>
            <?php if (!empty($beneficeData)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Jour</th>
                            <th>Bénéfice</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($beneficeData as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['jour']) ?></td>
                                <td class="<?= $row['benefice'] >= 0 ? 'benefice-positif' : 'benefice-negatif' ?>">
                                    <?= number_format($row['benefice'], 2, ',', ' ') ?> Ar
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucune donnée journalière disponible.</p>
            <?php endif; ?>
       
    </div>

    <!-- ================= BENEFICE MENSUEL ================= -->
        <div class="col-md-4 col-12" >
        <h2>Bénéfices mensuels</h2>

        <?php if (!empty($beneficeMensuel)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Année</th>
                        <th>Mois</th>
                        <th>Bénéfice</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($beneficeMensuel as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['annee']) ?></td>
                            <td><?= htmlspecialchars($row['mois']) ?></td>
                            <td class="<?= $row['benefice'] >= 0 ? 'benefice-positif' : 'benefice-negatif' ?>">
                                <?= number_format($row['benefice'], 2, ',', ' ') ?> Ar
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aucune donnée mensuelle disponible.</p>
        <?php endif; ?>
        </div>
    

    <!-- ================= BENEFICE ANNUEL ================= -->
    
        <div class="col-md-4 col-12" >
        <h2>Bénéfices annuels</h2>

        <?php if (!empty($beneficeAnnuel)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Année</th>
                        <th>Bénéfice</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($beneficeAnnuel as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['annee']) ?></td>
                            <td class="<?= $row['benefice'] >= 0 ? 'benefice-positif' : 'benefice-negatif' ?>">
                                <?= number_format($row['benefice'], 2, ',', ' ') ?> Ar
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aucune donnée annuelle disponible.</p>
        <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
