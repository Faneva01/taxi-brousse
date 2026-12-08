<?php 
if (empty($produits)) {
    echo "No product selected";
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - E-commerce</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <div class="container">
            <nav>
                <a href="index.html" class="logo">E-Varotra</a>
                <ul class="menu">
                    <li><a href="index.html">Accueil</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Bienvenue sur notre boutique</h1>
        <?php if(!empty($produits)) { 
            foreach($produits as $produit) {?>
            <section class="product-list"> 
                <article class="product-card">
                    <a href="produit.html">
                        <img src="images/<?=$produit['image'];?>" alt="Produit 1">
                        <h2><?=$produit['nom'];?></h2>
                        <p><?=$produit['prix'];?></p>
                    </a>
                </article>
            </section>
        <?php } } else { ?>
            <h2>Aucun produits pour le moment!</h2>
        <?php }?>
    </main>
    <footer>
        <p>&copy; 2026 E-Varotra</p>
    </footer>
</body>
</html>