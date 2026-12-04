<?php

namespace app\controllers;

use flight\Engine;
use Flight;
use app\models\BeneficeModel;
class  BeneficeController{

	private $db;
    
    public function getBeneficeJournalier() {
        $beneficeModel = new BeneficeModel(Flight::db());
        $beneficeData = $beneficeModel->getBeneficeJournalier();
        $beneficeMensuel = $beneficeModel->getBeneficeMensuel();
        $beneficeAnnuel = $beneficeModel->getBeneficeAnnuel();
        Flight::render('benefice', [
            'beneficeData' => $beneficeData,
            'beneficeMensuel' => $beneficeMensuel,
            'beneficeAnnuel' => $beneficeAnnuel
        ]);
    }
    


}