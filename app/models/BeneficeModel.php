<?php

namespace app\models;

use flight\Engine;

class BeneficeModel{

	private $db;

	public function __construct($db) {
		$this->db = $db;
	}

    public function getBeneficeJournalier(){
         $stmt = $this->db->query("SELECT l.date_livraison AS jour,
                                    SUM(
                                        (c.poids_kg * p.prix_par_kg)
                                        - l.cout_revient
                                    ) AS benefice
                                FROM livraisons l
                                JOIN colis c ON l.id_colis = c.id_colis
                                JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
                                JOIN parametres p
                                WHERE l.statut = 'livre'
                                GROUP BY l.date_livraison;");
         return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getBeneficeMensuel(){
         $stmt = $this->db->query("SELECT
                                        YEAR(l.date_livraison) AS annee,
                                        MONTH(l.date_livraison) AS mois,
                                        SUM(
                                            (c.poids_kg * p.prix_par_kg)
                                            - l.cout_revient
                                        ) AS benefice
                                    FROM livraisons l
                                    JOIN colis c ON l.id_colis = c.id_colis
                                    JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
                                    JOIN parametres p
                                    WHERE l.statut = 'livre'
                                    GROUP BY annee, mois;");
         return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getBeneficeAnnuel(){
         $stmt = $this->db->query("SELECT
                                        YEAR(l.date_livraison) AS annee,
                                        SUM(
                                            (c.poids_kg * p.prix_par_kg)
                                            - l.cout_revient
                                        ) AS benefice
                                    FROM livraisons l
                                    JOIN colis c ON l.id_colis = c.id_colis
                                    JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
                                    JOIN parametres p
                                    WHERE l.statut = 'livre'
                                    GROUP BY annee;");
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}