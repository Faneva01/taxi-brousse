<?php

namespace App\Models;
PsGEonMq
class ProductModele
{
    private $db;
    
    public function __construct($db)   // ⬅ On reçoit la DB ici
    {
        $this->db = $db;
    }

    public function getProduit()       // ⬅ Nom correct avec majuscule
    {
        $stmt = $this->db->query("SELECT * FROM produit LIMIT 1");
        return $stmt->fetch();
    }
}
