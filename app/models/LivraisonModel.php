<?php

namespace app\models;

use flight\Engine;

class LivraisonModel{

	private $db;

	public function __construct($db) {
		$this->db = $db;
	}

    public function getcolis() {
        $stmt = $this->db->query("SELECT * FROM colis;");
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function getListeChauffeur(){
         $stmt = $this->db->query("SELECT * FROM chauffeurs;");
         return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function getListeVehicule(){
         $stmt = $this->db->query("SELECT * FROM vehicules;");
         return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function getSalaireJournalierChauffeur($id_chauffeur) {
        $stmt = $this->db->prepare("SELECT salaire_journalier FROM chauffeurs WHERE id_chauffeur = ?;");
        $stmt->execute([$id_chauffeur]);
        return ($stmt->fetch())['salaire_journalier'];
    }

    public function getBeneficeJournalier(){
         $stmt = $this->db->query("SELECT l.date_livraison AS jour,
                                    SUM(
                                        (c.poids_kg * p.prix_par_kg)
                                        - l.cout_revient
                                        - ch.salaire_journalier
                                    ) AS benefice
                                FROM livraisons l
                                JOIN colis c ON l.id_colis = c.id_colis
                                JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
                                JOIN parametres p
                                WHERE l.statut = 'livre'
                                GROUP BY l.date_livraison;");
         return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    function getLivraisonAll(){
        $stmt = $this->db->query("SELECT l.*, c.reference, ch.nom AS chauffeur_nom, ch.prenom AS chauffeur_prenom, v.immatriculation
                                  FROM livraisons l
                                  JOIN colis c ON l.id_colis = c.id_colis
                                  JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
                                  JOIN vehicules v ON l.id_vehicule = v.id_vehicule
                                  ORDER BY l.date_livraison DESC;");
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function insertLivraison($data) {
        $sql = "INSERT INTO livraisons 
            (id_colis, id_chauffeur, id_vehicule, id_entrepot, adresse_destination, statut, date_livraison, cout_revient)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['id_colis'],
            $data['id_chauffeur'],
            $data['id_vehicule'],
            $data['id_entrepot'],
            $data['adresse_destination'],
            $data['statut'],
            $data['date_livraison'],
            $data['cout_voiture'] + $this->getSalaireJournalierChauffeur($data['id_chauffeur'])
        ]);

        return $this->db->lastInsertId();
    }
    public function insertLivraisonCouts($id_livraison, $cout_voiture, $salaire_chauffeur) {
        $sql = "INSERT INTO livraison_couts 
                (id_livraison, cout_voiture, salaire_chauffeur)
                VALUES (?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_livraison, $cout_voiture, $salaire_chauffeur]);
    }
    public function insertLivraisonColis($id_livraison, $colis) {
        $sql = "INSERT INTO livraison_colis (id_livraison, id_colis) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);

        foreach ($colis as $id_colis) {
            $stmt->execute([$id_livraison, $id_colis]);
        }
    }
    public function CalculChiffreAffaire() {
        $stmt = $this->db->query("SELECT 
                                    l.id_livraison AS id_livraison,
                                    SUM(c.poids_kg) * p.prix_par_kg AS chiffre_affaire
                                FROM livraisons l
                                JOIN livraison_colis lc ON lc.id_livraison = l.id_livraison
                                JOIN colis c ON c.id_colis = lc.id_colis
                                CROSS JOIN parametres p
                                GROUP BY l.id_livraison;");
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}