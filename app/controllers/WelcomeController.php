<?php

namespace app\controllers;
use Flight;
use app\models\ProductModele;

class WelcomeController
{
    public function home() {
        $productModel = new ProductModele(Flight::db());
        $produit = $productModel->getProduit();

        Flight::render('welcome', [
            'nom' => $produit['nom'],
            'prix' => $produit['prix']
        ]);
    }
}
