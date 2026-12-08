<?php

namespace app\controllers;
use app\models\ProductModeles;
use flight\Engine;

class ApiProduitsController {
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function listProduits() {
        $productModeles = new ProductModeles();
        $produits = $productModeles->getProduits();

        $data = [
            'page_title' => 'liste des produits',
            'produits' => $produits
        ];

        //Flight::render('accueil' , $data);
        //$this->app->json($produits, 200, true, 'utf-8', JSON_PRETTY_PRINT);
        return $data['produits'];
    }
}
