<?php

namespace App\Models;

use Flight;

class ProductModeles
{
    public function getProduit($id) {

    }

    public function getProduits() {
        $produits = [
            [ 'id' => 0 , 'nom' => 'Ass1' ,'prix' => 150, 'image' => '1.jpg'],
            [ 'id' => 1 , 'nom' => 'Ass2' ,'prix' => 150, 'image' => '1.jpg'],
            [ 'id' => 2 , 'nom' => 'Ass3' ,'prix' => 150, 'image' => '1.jpg'],
            [ 'id' => 3 , 'nom' => 'Ass4' ,'prix' => 150, 'image' => '1.jpg'],
            [ 'id' => 4 , 'nom' => 'Ass5' ,'prix' => 150, 'image' => '1.jpg'],
            [ 'id' => 5 , 'nom' => 'Ass6' ,'prix' => 150, 'image' => '1.jpg'],
            [ 'id' => 6 , 'nom' => 'Ass7' ,'prix' => 150, 'image' => '1.jpg'],
            [ 'id' => 7 , 'nom' => 'Ass8' ,'prix' => 150, 'image' => '1.jpg']
        ];
        return $produits;
    }
}

