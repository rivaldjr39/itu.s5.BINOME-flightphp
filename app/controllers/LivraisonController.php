<?php

namespace app\controllers;

use app\models\LivraisonModel;
use flight\Engine;
use Flight;
use app\models\TaxibeModel;
class LivraisonController {

	private $db;
    private $model;

    public function __construct($db) {
        $this->db = $db;
        $this->model = new LivraisonModel($db);
    }

    /* =========================
       Affichage du formulaire
       ========================= */
    public function create() {
        Flight::render('livraison/create', [
            'colis'     => $this->model->getColis(),
            'chauffeur' => $this->model->getListeChauffeur(),
            'car'       => $this->model->getListeVehicule(),
            
        ]);
    }

    /* =========================
       Enregistrement livraison
       ========================= */
    public function store() {
            $this->db->beginTransaction();
            
            $colisSelected = isset($_POST['colis']) ? $_POST['colis'] : [];
            $firstColis = $colisSelected[0];
            $idLivraison = $this->model->insertLivraison([
                'id_colis'           => $firstColis,
                'id_chauffeur'       => $_POST['id_chauffeur'],
                'id_vehicule'        => $_POST['id_vehicule'],
                'id_entrepot'        => $_POST['id_entrepot'],
                'adresse_destination'=> $_POST['adresse_destination'],
                'statut'             => $_POST['statut'],
                'date_livraison'     => $_POST['date_livraison'],
                'cout_voiture'       => $_POST['cout_voiture'],
            ]);

            /* 2. Coûts par livraison */
            $this->model->insertLivraisonCouts(
                $idLivraison,
                $_POST['cout_voiture'],
                $this->model->getSalaireJournalierChauffeur($_POST['id_chauffeur'])
            );

            /* 3. Association colis */
            $this->model->insertLivraisonColis(
                $idLivraison,
                $_POST['colis']
            );
            $this->db->commit();
            Flight::redirect('/livraisons/create?success=1');
    }
    
    public function LivraisonDetail() {
        $taxibeModel = new LivraisonModel(Flight::db());        
        $detail = $taxibeModel->getLivraisonAll();
        Flight::render('DetailLivraison', [
            'result'   => $detail
        ]);
    }
    public function createLivraison() {
        $create = new LivraisonModel(Flight::db());
        $colis = $create->getcolis();
        $chauffeur = $create->getListeChauffeur();
        $car = $create->getListeVehicule();
        Flight::render('livraison/create', [
            'colis' => $colis,
            'chauffeur' => $chauffeur,
            'car' => $car
        ]);
    }

    public function chiffreAffaire() {
        $taxibeModel = new LivraisonModel(Flight::db());        
        $chiffre = $taxibeModel->CalculChiffreAffaire();
        Flight::render('ChiffreAffaire', [
            'result'   => $chiffre
        ]);
    }


}