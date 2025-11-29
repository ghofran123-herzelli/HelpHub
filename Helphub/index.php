<?php
session_start();

$conn = new mysqli("localhost", "root", "", "helphub2");
if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}
// Fonction pour récupérer les projets avec les infos de l'association
function getProjetsTerminé($conn) {
    $stmt = $conn->prepare("SELECT p.*, ra.nom_association, ra.logo 
                          FROM projet p
                          JOIN responsable_association ra ON p.id_responsable_association = ra.id_responsable
                          WHERE  p.montant_total_a_collecter = p.montant_total_collecte");
    $stmt->execute();
    $result = $stmt->get_result();
    $projects = [];
    while ($row = $result->fetch_assoc()) {
        $projects[] = $row;
    }
    $stmt->close();
    return $projects;
}


// Récupérer le montant total donné
$stmtTotal = $conn->prepare("SELECT SUM(montant_participation) 
as total FROM donateur_projet ");
$stmtTotal->execute();
$totalResult = $stmtTotal->get_result();
$totalDonated = $totalResult->fetch_assoc()['total'] ?? 0;
$stmtTotal->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plateforme de Collecte de Dons</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    
    

</head>
<style>/* ============================================ */
/* PALETTE DE COULEURS ET VARIABLES GLOBALES */
/* ============================================ */
:root {
    --bleu: #0056b3;                   /* Bleu principal */
    --gris: #f8f9fa;       
    --orange: #ff6f00;     
    --blanc: #ffffff;     
    --secondary-color: #5a6f80;
    --gris-points: #bdc3c7;                 /* Gris pour points inactifs */
    --bleuclair: #f0f8ff;           /*pour les background */
   
}
/*fondatrice*/
.section-fondatrice {
  background-color: var(--bleuclair); /* bleu clair */
  padding: 60px 0;
  font-family: sans-serif;
}

.conteneur-fondatrice {
  max-width: 1200px;
  margin: auto;
  padding: 0 20px;
}

.row-fondatrice {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 30px;
}

.fondatrice-image {
  flex: 1 1 45%;
  text-align: center;
}

.img-fondatrice {
  max-width:90%;
  height: auto;
  border-radius: 20px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.fondatrice-texte {
  flex: 1 1 45%;
  display: flex;
  justify-content: flex-end;
}

.box-fondatrice {
  background-color: #ffffff;
  padding: 30px;
  border-radius: 20px;
  text-align: left;
  max-width: 600px;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
}

.titre-fondatrice {
  font-weight: bold;
  font-size: 32px;
  color: #717275;
  margin-bottom: 5px;
}

.fonction-fondatrice {
  color: #717275;
  font-style: italic;
  margin-bottom: 25px;
}

.texte-fondatrice {
  color: #717275;
  font-size: 16px;
  margin-bottom: 20px;
}

.reseaux-fondatrice {
  margin-top: 20px;
}

.icone-reseau {
  display: inline-block;
  margin-right: 15px;
  font-size: 24px;
  color: var(--bleu);
  transition: color 0.3s;
}

.icone-reseau:hover {
  color: var(--orange);
}
/*SLOGAN CHARITE*/
.bloc-slogan {
  background-color: #2c3e50;
  color: #ffffff;
  padding: 60px 20px;
  text-align: center;
  font-family: sans-serif;
}

.texte-slogan {
  font-size: 24px;
  font-style: italic;
  margin-bottom: 30px;
}

.auteur-slogan {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 15px;
  flex-wrap: wrap;
}

.image-auteur {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #ffffff;
}

.nom-auteur {
  font-weight: bold;
  font-size: 18px;
  font-family: sans-serif;
}

.texte-defilant-centre {
  width: 100%;
  overflow: hidden;
  background-color: #2c3e50;
  color: #ffffff;
  font-family: sans-serif;
  font-size: 20px;
  font-weight: 400;
  position: relative;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.texte-defilant-centre p {
  position: absolute;
  white-space: nowrap;
  animation: defileEtStop 10s linear forwards;
}





/* ============================================ */
/* SECTION TIMELINE - COMMENT ÇA FONCTIONNE */
/* ============================================ */


/* La liste de la timeline */
.timeline-container .vertical-scrollable-timeline {
  list-style-type: none;
  position: relative;
  padding-left: 0;
  margin: 0;
}

/* Le trait vertical */
.timeline-container .vertical-scrollable-timeline .list-progress {
  width: 8px;
  height: 100%;
  background-color: var(--bleu); /* Couleur initiale du trait */
  position: absolute;
  left: 52px;
  top: 0;
  overflow: hidden;
}

.timeline-container .vertical-scrollable-timeline .list-progress .inner {
  position: absolute;
  right: 0;
  bottom: 0;
  height: 100%;
  background-color: var(--orange); /* Couleur du trait quand actif */
  width: 100%;
}

/* Les éléments de la timeline */
.timeline-container .vertical-scrollable-timeline li {
  position: relative;
  padding: 20px 0px 65px 145px;
  opacity: 0.6; /* Transparence initiale */
  transition: opacity 0.4s ease-in-out;
}

/* Dernier élément de la timeline */
.timeline-container .vertical-scrollable-timeline li:last-child {
  padding-bottom: 0;
}

/* Description des items */
.timeline-container .vertical-scrollable-timeline li p {
  line-height: 40px;
}

.timeline-container .vertical-scrollable-timeline li p:last-child {
  margin-bottom: 0;
}

/* Le cercle avec l'icône */
.timeline-container .vertical-scrollable-timeline li .icon-holder {
  position: absolute;
  left: 0;
  top: 0;
  width: 104px;
  height: 104px;
  display: flex;
  justify-content: center;
  align-items: center;
  background-color: var(--bleu); /* Couleur initiale */
  border-radius: 50%;
  z-index: 1;
  transition: background-color 0.4s ease, transform 0.4s ease;
  overflow: hidden;
}

/* Le cercle avec l'icône (avant) */
.timeline-container .vertical-scrollable-timeline li .icon-holder::before {
  content: "";
  width: 80px;
  height: 80px;
  border: 4px solid #fff;
  position: absolute;
  background-color: var(--bleu); /* Couleur initiale */
  border-radius: 50%;
  z-index: -1;
  transition: 0.4s all;
}

/* Les icônes à l'intérieur des cercles */
.timeline-container .vertical-scrollable-timeline li .icon-holder i {
  font-size: 25px;
  color: var(--blanc);
}

/* Image dans le cercle */
.timeline-container .vertical-scrollable-timeline li .icon-holder img {
  width: 80px;
  height: 80px;
  object-fit: cover;
  border-radius: 50%; /* Pour rendre l'image ronde */
}

/* Trait entre les éléments de la timeline */
.timeline-container .vertical-scrollable-timeline li::before {
  content: "";
  position: absolute;
  height: 100%;
  width: 8px;
  background-color: var(--gris-points); /* Couleur initiale des traits */
  left: 52px;
  z-index: 0;
}

/* Lorsqu'un élément est activé, le cercle devient orange */
.timeline-container .vertical-scrollable-timeline li.active .icon-holder {
  background-color: var(--orange); /* Orange quand actif */
}

.timeline-container .vertical-scrollable-timeline li.active .icon-holder::before {
  background-color: var(--orange); /* Orange quand actif */
}

/* Lorsqu'un élément devient visible, on augmente l'opacité */
.timeline-container .vertical-scrollable-timeline li.active {
  opacity: 1; /* L'élément devient visible */
}



/* ============================================ */
/* STYLES GÉNÉRAUX */
/* ============================================ */
body {
    font-family: 'Arial', sans-serif;
    background-color: var(--gris);
    color: #333;
    margin: 0;
    padding: 0;
}

/* ============================================ */
/* NAVBAR */
/* ============================================ */
.navbar {
    position: sticky;
    top: 0;
    z-index: 1000;
    background-color: var(--blanc);
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.navbar-brand {
    color: var(--bleu) !important;
    font-weight: bold; 
}

.nav-link {
    color: var(--bleu) !important;
    font-size: 1.1rem;
}

.navbar-nav .nav-item:hover .nav-link {
    color: var(--orange) !important;
}

/* ============================================ */
/* CARROUSEL PRINCIPAL */
/* ============================================ */
.carousel-inner {
    border-radius: 10px;
    overflow: hidden;
}

.carousel-item img { 
    height: 700px;
    object-fit: cover;
}


/* Style du texte du carrousel */
.carousel-caption.custom-caption {
  text-align: left;
  top: 20%;
  left: 5%;
}

/* Style du titre */
.carousel-caption.custom-caption h1 {
  font-size: 3rem;
  font-weight: bold;
  color: #fff;
  
}

/* Style du sous-titre */
.carousel-caption.custom-caption p {
  font-size: 1.5rem;
  color: #fff;
  text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
}

/* Animations */
@keyframes fadeInLeft {
  from {
      opacity: 0;
      transform: translateX(-50px);
  }
  to {
      opacity: 1;
      transform: translateX(0);
  }
}

.animate-text {
  animation: fadeInLeft 1.5s ease-out forwards;
  opacity: 0;
}

.animate-text-delay {
  animation: fadeInLeft 1.5s ease-out 0.5s forwards;
  opacity: 0;
}

/* Icônes du carrousel */
.icon-container {
    position: relative;
    display: inline-block;
    transition: transform 0.3s ease;
    right: 20%;
}

.icon-text {
    opacity: 0;
    position: absolute;
    bottom: 10px;
    right: 230%;
    transform: translateX(50%);
    background-color:var(--bleuclair);
    color: var(--bleu);
    padding: 5px 10px;
    border-radius: 5px;
    white-space: nowrap;
    transition: opacity 0.3s ease;
}

.icon-container:hover .icon-text {
    opacity: 1;
}

.carousel-icons img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.carousel-icons img:hover {
    transform: scale(1.1);
}

/* ============================================ */
/* SECTION QUI SOMMES-NOUS */
/* ============================================ */
#qui-sommes-nous {
    background-color: var(--blanc);
    padding: 50px 20px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

#qui-sommes-nous h2 {
    color: var(--bleu);
    font-size: 2rem;
    margin-bottom: 20px;
}

#qui-sommes-nous p {
    font-size: 1rem;
    color: var(--gris-texte);
    line-height: 1.6;
}


/*time line */
.timeline-section {
  padding: 80px 20px;
  max-width: 1000px;
  margin: 0 auto;
}

.timeline-container {
  position: relative;
}

.vertical-scrollable-timeline {
  list-style-type: none;
  position: relative;
  padding-left: 0;
  margin: 0;
}

/* Ligne verticale principale */
.list-progress {
  width: 8px;
  height: 100%;
  background-color: var(--bleu);
  position: absolute;
  left: 52px;
  top: 0;
  overflow: hidden;
}

/* Ligne de progression orange */
.list-progress .inner {
  position: absolute;
  right: 0;
  bottom: 0;
  height: 0;
  background-color: var(--orange);
  width: 100%;
  transition: height 0.3s ease-out;
}

/* Éléments de la timeline */
.vertical-scrollable-timeline li {
  position: relative;
  padding: 20px 0 65px 145px;
  margin-bottom: 30px;
}

.vertical-scrollable-timeline li:last-child {
  padding-bottom: 0;
  margin-bottom: 0;
}

/* Cercle avec icône */
.icon-holder {
  position: absolute;
  left: 0;
  top: 0;
  width: 104px;
  height: 104px;
  display: flex;
  justify-content: center;
  align-items: center;
  background-color: var(--bleu);
  border-radius: 50%;
  z-index: 1;
  transition: all 0.3s ease;
}

.icon-holder::before {
  content: "";
  width: 80px;
  height: 80px;
  border: 4px solid var(--blanc);
  position: absolute;
  background-color: var(--bleu);
  border-radius: 50%;
  z-index: -1;
  transition: all 0.3s ease;
}

.icon-holder i {
  font-size: 25px;
  color: var(--blanc);
}

/* Ligne entre les éléments */
.vertical-scrollable-timeline li::before {
  content: "";
  position: absolute;
  height: calc(100% - 104px);
  width: 8px;
  background-color: var(--gris-points);
  left: 52px;
  top: 104px;
  z-index: 0;
  transition: background-color 0.3s ease;
}

.vertical-scrollable-timeline li:last-child::before {
  display: none;
}

/* État actif */
.vertical-scrollable-timeline li.active .icon-holder,
.vertical-scrollable-timeline li.active .icon-holder::before {
  background-color: var(--orange);
}

.vertical-scrollable-timeline li.active::before {
  background-color: var(--orange);
}

/* Contenu */
.timeline-content {
  background: var(--blanc);
  padding: 25px;
  border-radius: 8px;
  box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

.timeline-content h4 {
  margin-top: 0;
  color: #333;
}

.timeline-content p {
  line-height: 1.6;
  margin-bottom: 0;
  color: #555;
}

h2.text-center {
  text-align: center;
  margin-bottom: 50px;
  color: #333;
}


/* ============================================ */
/* SECTION PROJETS TERMINÉS (CARROUSEL TEMOIGNAGES) */
/* ============================================ */


.testimonial-section {
  max-width: 800px;
  margin: 0 auto;
  padding: 30px 0;
}

.testimonial-section h2 {
  text-align: center;
  color: var(--gris-fonce);
  margin-bottom: 40px;
}

.testimonial-carousel {
  position: relative;
  overflow: hidden;
  padding: 20px 0 50px;
}

.testimonial-slides {
  display: flex;
  transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
  height: 350px;
  align-items: center;
}

.testimonial-slide {
  min-width: 100%;
  padding: 0 15px;
  box-sizing: border-box;
}

.testimonial-content {
  background: var(--blanc);
  padding: 20px;
  border-radius: 5px;
  height: 100%;
  display: flex;
  flex-direction: column;
  border: 1px solid var(--gris-border);
  transition: all 0.3s ease;
}

.testimonial-content:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

/* Association logo + nom */
.association-header {
  display: flex;
  align-items: center;
  margin-bottom: 15px;
  cursor: pointer;
}
.association-logo {
  width: 40px;
  height: 40px;
  object-fit: cover;
  border: 2px solid white;
  border-radius: 50%;
  margin-right: 10px;
}

.association-name {
  font-weight: bold;
  color: var(--gris-fonce);
}


/* Projet */
.project-title {
  color: var(--bleu);
  text-align: center;
  margin: 10px 0;
  font-size: 1.3em;
}

.project-description {
  flex-grow: 1;
  color: var(--gris-texte);
  line-height: 1.5;
  margin-bottom: 15px;
  text-align: center;
}

.completion-badge {
  background: var(--orange);
  color: var(--blanc);
  padding: 8px 15px;
  border-radius: 20px;
  text-align: center;
  font-weight: bold;
  width: fit-content;
  margin: 0 auto;
}

/* Dots du carrousel */
.carousel-controls {
  display: flex;
  justify-content: center;
  margin-top: 30px;
  gap: 15px;
}

.control-dot {
  width: 12px;
  height: 12px;
  background: var(--gris-points);
  border-radius: 50%;
  cursor: pointer;
  transition: all 0.3s;
}

.control-dot.active {
  background: var(--bleu);
  transform: scale(1.3);
}


/* ============================================ */
/* FOOTER */
/* ============================================ */
footer {
    background-color: var(--bleu);
    color: var(--blanc);
    padding: 20px 0;
}

footer h4 {
    font-size: 1.5rem;
    margin-bottom: 10px;
}

footer p {
    font-size: 1rem;
    margin: 5px 0;
}

footer a {
    color: var(--blanc);
    margin: 0 10px;
    font-size: 1.2rem;
    transition: color 0.3s ease;
}

footer a:hover {
    color: var(--orange);
}
</style>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
          <a class="navbar-brand" href="#">Agir avec coeur</a>
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>
          <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
              <li class="nav-item">
                <a class="nav-link active" href="#">Accueil</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="#qui-sommes-nous">Qui sommes-nous ?</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="#fonctionnement">fonctionnement</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="#projetsTerminé">projets terminés</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="#contact">Contact</a>
              </li>
            </ul>
          </div>
        </div>
      </nav>
      

    <header>
        <div id="carouselAccueil" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <img src="assets/2313267-scaled.jpg" class="d-block w-100" alt="Slide 1">
                        <!-- Texte animé ajouté -->
                        <div class="carousel-caption d-none d-md-block custom-caption">
                            <h1 class="animate-text">Faites la différence</h1>
                            <p class="animate-text-delay">Ensemble, aidons ceux qui en ont besoin</p>
                        </div>

                    <div class="carousel-icons position-absolute top-50 end-0 translate-middle-y">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalConnexionDonateur" class="d-block mb-3">
                            <div class="icon-container text-center">
                                <img src="assets/donateur.jpg" alt="Donateur" class="img-fluid rounded-circle">
                                <div class="icon-text">Donateur</div>
                            </div>
                        </a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalConnexionResponsable">
                            <div class="icon-container text-center">
                                <img src="assets/responsable1.jpg" alt="Responsable" class="img-fluid rounded-circle">
                                <div class="icon-text">Responsable </div>
                            </div>
                        </a>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="assets/image2.webp" class="d-block w-100" style="height: 700px; object-fit: cover;" alt="Slide 2">
                    <div class="carousel-icons position-absolute top-50 end-0 translate-middle-y">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalConnexionDonateur" class="d-block mb-3">
                            <div class="icon-container text-center">
                                <img src="assets/donateur.jpg" alt="Donateur" class="img-fluid rounded-circle">
                                <div class="icon-text">Donateur</div>
                            </div>
                        </a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalConnexionResponsable">
                            <div class="icon-container text-center">
                                <img src="assets/responsable1.jpg" alt="Responsable" class="img-fluid rounded-circle">
                                <div class="icon-text">Responsable</div>
                            </div>
                        </a>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="assets/image3.jpg" class="d-block w-100" alt="Slide 3">
                    <div class="carousel-icons position-absolute top-50 end-0 translate-middle-y" style="right: 10%; transform: translateY(-50%);">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalConnexionDonateur" class="d-block mb-3">
                            <div class="icon-container text-center">
                                <img src="assets/donateur.jpg" alt="Donateur" class="img-fluid rounded-circle">
                                <div class="icon-text">Donateur</div>
                            </div>
                        </a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalConnexionResponsable">
                            <div class="icon-container text-center">
                                <img src="assets/responsable1.jpg" alt="Responsable" class="img-fluid rounded-circle">
                                <div class="icon-text">Responsable </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
    </header>
    
  
    



    <!-- Modal Connexion donateur -->
    <div class="modal fade" id="modalConnexionDonateur" tabindex="-1" aria-labelledby="modalConnexionLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Connexion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-connexionDonateur" action="connexionDonateurt.php" method="post">
                        <div class="mb-3">
                            <label class="form-label">Pseudo</label>
                            <input type="text" class="form-control" name="pseudoDonateur" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" name="passwordDonateur"   required>
                        </div>
                        <button type="submit" class="btn btn-primary">Se connecter</button>
                    </form>
                    <hr>
                    <p>Pas de compte ?</p>
                    <button class="btn btn-secondary" id="btn-donnateur">S'inscrire</button>
                   
                </div>
            </div>
        </div>
    </div>


     <!-- Modal Connexion responsable -->
    <div class="modal fade" id="modalConnexionResponsable" tabindex="-1" aria-labelledby="modalConnexionLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Connexion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-connexion" action="connexionResponsable.php" method="post">
                        <div class="mb-3">
                            <label class="form-label">Pseudo</label>
                            <input type="text" class="form-control" name="pseudoResponsable" required >
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" name="passwordResponsable" required >
                        </div>
                        <button type="submit" class="btn btn-primary">Se connecter</button>
                    </form>
                    <hr>
                    <p>Pas de compte ?</p>
                   
                    <button class="btn btn-secondary" id="btn-responsable">S'inscrire </button>
                </div>
            </div>
        </div>
    </div>

    
     <!-- Modal Inscription -->
     <div class="modal fade" id="modalInscription" tabindex="-1" aria-labelledby="modalInscriptionLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body"> 
                    <div class="d-flex justify-content-center mb-4">  <!-- 'd-flex' : Active le mode flexbox 'justify-content-center' : Centre horizontalement 'mb-4' : Marge basse de 1.5rem (24px)-->
                        <h3>Bienvenue</h3>
                    </div>

                    <!-- Formulaire Donnateur -->
                    <div id="form-donnateur" style="display:none;">
                        <h4>Formulaire d'inscription </h4>
                        <form id="form-inscription-donnateur" action="inscriptuionDonateur.php" method="post">
                            <div class="mb-3">
                                <label for="nom-donnateur" class="form-label">Nom</label>
                                <input type="text" class="form-control" id="nom-donnateur" name="nom1" required>
                            </div>
                            <div class="mb-3">
                                <label for="prenom-donnateur" class="form-label">Prénom</label>
                                <input type="text" class="form-control" id="prenom-donnateur" name="prenom1" required>
                            </div>
                            <div class="mb-3">
                                <label for="email-donnateur" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email-donnateur" name="email1" required>
                            </div>
                            <div class="mb-3">
                                <label for="cin-donnateur" class="form-label">CIN</label>
                                <input type="text" class="form-control" id="cin-donnateur" name="cin1" pattern="\d{8}" required>
                            </div>
                            <div class="mb-3">
                                <label for="pseudo-donnateur" class="form-label">Pseudo</label>
                                <input type="text" class="form-control" id="pseudo-donnateur" name="pseudo1" pattern="[A-Za-z]+" required>
                            </div>
                            <div class="mb-3">
                                <label for="motdepasse-donnateur" class="form-label">Mot de passe</label>
                                <input type="password" class="form-control" id="motdepasse-donnateur" name="password1" pattern=".{8,}[#$]" required>
                            </div>
                            <button type="submit" class="btn btn-success">S'inscrire </button>
                        </form>
                    </div>

                    <!-- Formulaire Responsable Association -->
                    <div id="form-responsable" style="display:none;">
                        <h4>Formulaire d'inscription </h4>
                        <form id="form-inscription-responsable" action="inscriptionResponsable.php" method="post" enctype="multipart/form-data"> <!--enctype obligatoire lel upload de fichiers-->
                            <div class="mb-3">
                                <label for="nom-responsable" class="form-label">Nom</label>
                                <input type="text" class="form-control" id="nom-responsable" name="nom" required>
                            </div>
                            <div class="mb-3">
                                <label for="prenom-responsable" class="form-label">Prénom</label>
                                <input type="text" class="form-control" id="prenom-responsable" name="prenom" required>
                            </div>
                            <div class="mb-3">
                                <label for="email-responsable" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email-responsable" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="cin-responsable" class="form-label">CIN</label>
                                <input type="text" class="form-control" id="cin-responsable" name="cin" pattern="\d{8}" required>
                            </div>
                            <div class="mb-3">
                                <label for="nom-association" class="form-label">Nom de l'Association</label>
                                <input type="text" class="form-control" id="nom-association" name="association" required>
                            </div>
                            <div class="mb-3">
                                <label for="adresse-association" class="form-label">Adresse de l'Association</label>
                                <input type="text" class="form-control" id="adresse-association" name="adresse" required>
                            </div>
                            <div class="mb-3">
                                <label for="identifiant-fiscal" class="form-label">Identifiant Fiscal</label>
                                <input type="text" class="form-control" id="identifiant-fiscal" name="fiscal" pattern="^\$[A-Z]{3}\d{2}$" required>
                            </div>
                            <div class="mb-3">
                                <label for="logo-association" class="form-label">Logo de l'Association</label>
                                <input type="file" class="form-control" id="logo-association" name="logo" required>
                            </div>
                            <div class="mb-3">
                                <label for="pseudo-responsable" class="form-label">Pseudo</label>
                                <input type="text" class="form-control" id="pseudo-responsable" name="pseudo" pattern="[A-Za-z]+" required>
                            </div>
                            <div class="mb-3">
                                <label for="motdepasse-responsable" class="form-label">Mot de passe</label>
                                <input type="password" class="form-control" id="motdepasse-responsable" name="password" pattern=".{8,}[#$]" required>
                            </div>
                            <button type="submit" class="btn btn-success">S'inscrire </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>


    
    
        
       
    <!-- Section Qui sommes-nous -->
<section id="qui-sommes-nous" class="container my-5 text-center">
    <div class="row align-items-center">
        <!-- Colonne pour le texte (à gauche) -->
        <div class="col-md-6">
             <h2>Qui sommes-nous ?</h2>
            <p>Nous sommes une plateforme dédiée à la collecte de dons pour aider les associations caritatives à financer leurs projets. <strong>Votre confidentialité est notre priorité</strong> - toutes vos données et transactions sont sécurisées.</p>
            <p>Ce site permettra aux associations caritatives de s'inscrire et de déposer des demandes de dons pour le financement de leurs projets d'aide en décrivant le projet et en fixant un montant total à collecter. Toutes les informations échangées sont protégées par des protocoles de sécurité avancés.</p>
            <p>Il permet aux Donateurs de s'inscrire et de participer à ces projets par un montant. Chaque transaction est chiffrée et confidentielle.</p>
            <p>Ce site permettra aux donateurs inscrits de consulter la liste des projets d'aide et éventuellement participer aux projets qui les intéressent, devenant donateurs pour ces projets. Nous garantissons la transparence des opérations tout en préservant l'anonymat des donateurs si souhaité.</p>
        </div>
        
        <!-- Colonne pour l'image (à droite) -->
        <div class="col-md-6">
            <img src="assets/solidarite.jpg" alt="Solidarité" class="img-fluid rounded" >
        </div>
    </div>
</section>

<br><br>
<br>
<br>

<section class="section-fondatrice">
    <div class="conteneur-fondatrice">
      <div class="row-fondatrice">
        <div class="fondatrice-image">
          <img src="assets/francoise.jpg" alt="Elle Woods" class="img-fondatrice">
        </div>
        <div class="fondatrice-texte">
          <div class="box-fondatrice">
            <h2 class="titre-fondatrice">Elle Woods</h2>
            <p class="fonction-fondatrice">Fondatrice du projet</p>
            <p class="texte-fondatrice">
              Animée par un profond désir d'entraide et de solidarité, j’ai imaginé ce site comme un pont entre les associations caritatives et les personnes désireuses de faire le bien.
            </p>
            <p class="texte-fondatrice">
              Grâce à cette plateforme, nous facilitons la collecte de dons pour soutenir des projets concrets en faveur des plus démunis. Mon objectif est de créer un espace simple, sécurisé et humain, où chaque don compte, et chaque geste peut changer une vie.
            </p>
            <div class="reseaux-fondatrice">
              <a href="https://www.facebook.com/Elle.Woods.9" target="_blank" class="icone-reseau">
                <i class="bi bi-facebook"></i>
              </a>
              <a href="https://www.instagram.com/Elle_Woods/" target="_blank" class="icone-reseau">
                <i class="bi bi-instagram"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  
  

 <!-- Timeline Section -->
    <section id="fonctionnement" class="timeline-section">
        <h2 class="text-center">fonctionnement</h2>

        <div class="timeline-container">
            <ul class="vertical-scrollable-timeline" id="vertical-scrollable-timeline">
                <!-- Ligne de progression -->
                <div class="list-progress">
                    <div class="inner"></div>
                </div>

                <!-- Élément 1 -->
                <li>
                    <div class="icon-holder">
                        <i class="bi-upload"></i>
                    </div>
                    <div class="timeline-content">
                        <h4>Un responsable depose le projet </h4>
                        <p>le responsable de l'association inscrit dépose des des demandes de dons pour le financement de leurs projets d'aide en décrivant le
                            projet et en fixant un montant total à collecter.</p>
                    </div>
                </li>
                
                <!-- Élément 2 -->
                <li>
                    <div class="icon-holder">
                        <i class="bi-search"></i>
                    </div>
                    <div class="timeline-content">
                        <h4>chercher &amp; choisir</h4>
                        <p>le donateur inscrit peut rechercher par un mot clé dans la liste des projet un projet precis ou consulter toute la liste des projets d'aide disponible puis il choisi un projet </p>
                    </div>
                </li>

                <!-- Élément 3 -->
                <li>
                    <div class="icon-holder">
                        <i class="bi-cash-coin"></i>
                    </div>
                    <div class="timeline-content">
                        <h4>donner &amp; Enjoy</h4>
                        <p>le donateur inscrit participe aux projets aux quels il est intéressé, devenant donateurs pour ces projets.</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>

    <section class="bloc-slogan">

        <div class="contenu-slogan">
            <div class="texte-defilant">
                <p class="texte-defilant-centre">
                 "La charité commence par soi-même, mais ne doit pas s’y arrêter." 
                 </p>
            </div>
          <div class="auteur-slogan">
            <img src="assets/saint.jpg" alt="Auteur" class="image-auteur">
            <span class="nom-auteur"> Thomas Fulle</span>
          </div>
        </div>
      </section>
      
  


  <!-- Section projets terminés -->
<section class="testimonial-section" id="projetsTerminé">
    <h2>Projets Terminés</h2>
    <div class="testimonial-carousel">
        <div class="testimonial-slides" id="carousel">
            <?php
            $projetsTermines = getProjetsTerminé($conn);
            foreach ($projetsTermines as $projet) :
                $logo_base64 = base64_encode($projet['logo']);
                $logo_src = 'data:image/jpeg;base64,' . $logo_base64;
            ?>
                <div class="testimonial-slide">
                    <div class="testimonial-content">
                        
                   

                        <!-- Logo + Nom de l'association à droite -->
                        <div class="association-header">
                             <img src="<?= $logo_src ?>" alt="<?= htmlspecialchars($projet['nom_association']) ?>" class="association-logo">
                            <div class="association-name"><?= htmlspecialchars($projet['nom_association']) ?></div>
                            
                        </div>

                       
                        <h3 class="project-title"><?= htmlspecialchars($projet['titre']) ?></h3>

                        <!-- Description du projet -->
                        <p class="project-description"><?= htmlspecialchars($projet['description']) ?></p>

                        <!-- Montant collecté -->
                        <div class="completion-badge">
                            Terminé - <?= number_format($projet['montant_total_collecte'], 0, ',', ' ') ?>  <?= strtoupper($projet['devise']) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Points de navigation -->
        <div class="carousel-controls" id="dots"></div>
          </div>
</section>





    

    <!-- Footer Contact -->
    <footer class="bg-dark text-light text-center py-4" id="contact">
        <div class="container">
            <h4>Contactez-nous</h4>
            <p>Email: abadliaa.sana@gmail.com | Téléphone: +216 54 194 931</p>
            <p>Suivez-nous sur les réseaux sociaux</p>
            <a href="#"><img src="assets/1.jpg" alt="Facebook" width="30"></a>
            <a href="#"><img src="assets/instagram.png" alt="Instagram" width="30"></a>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script>
   <script >
    

 // Gestion de l'affichage des formulaires 
 document.getElementById("btn-donnateur").addEventListener("click", function() {
    var modalConnexion = new bootstrap.Modal(document.getElementById('modalConnexionDonateur'));
    modalConnexion.hide();
    var modalInscription = new bootstrap.Modal(document.getElementById('modalInscription'));
    modalInscription.show();
    document.getElementById("form-donnateur").style.display = "block";
    document.getElementById("form-responsable").style.display = "none";
});

document.getElementById("btn-responsable").addEventListener("click", function() {
    var modalConnexion = new bootstrap.Modal(document.getElementById('modalConnexionDonateur'));
    modalConnexion.hide();
    var modalInscription = new bootstrap.Modal(document.getElementById('modalInscription'));
    modalInscription.show();
    document.getElementById("form-responsable").style.display = "block";
    document.getElementById("form-donnateur").style.display = "none";
});


// how does it work 
document.addEventListener('DOMContentLoaded', function() {
    const timelineItems = document.querySelectorAll('.vertical-scrollable-timeline li');
    const progressBar = document.querySelector('.list-progress .inner');
    const timeline = document.querySelector('.vertical-scrollable-timeline');
    
    // Fonction pour vérifier si un élément est dans la vue
    function isInViewport(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top <= window.innerHeight * 0.7 && 
            rect.bottom >= window.innerHeight * 0.3
        );
    }
    
    // Fonction pour mettre à jour la timeline
    function updateTimeline() {
        let highestVisibleItem = null;
        
        timelineItems.forEach(item => {
            item.classList.remove('active');
            
            if (isInViewport(item)) {
                item.classList.add('active');
                highestVisibleItem = item;
            }
        });
        
        // Mettre à jour la barre de progression
        if (highestVisibleItem) {
            const itemPosition = highestVisibleItem.offsetTop;
            const itemHeight = highestVisibleItem.offsetHeight;
            const timelineHeight = timeline.offsetHeight;
            const progress = (itemPosition + (itemHeight / 2)) / timelineHeight * 100;
            progressBar.style.height = `${progress}%`;
        }
    }
    
    // Écouteur d'événement pour le scroll
    window.addEventListener('scroll', function() {
        requestAnimationFrame(updateTimeline);
    });
    
    // Initialisation au chargement
    updateTimeline();
});






//testimonial 

document.addEventListener('DOMContentLoaded', function() {
    const carousel = document.getElementById('carousel');
    const slides = document.querySelectorAll('.testimonial-slide');
    const dotsContainer = document.getElementById('dots');
    
    let currentIndex = 0;
    const slideCount = slides.length;
    
    // Créer les points indicateurs
    slides.forEach((_, index) => {
        const dot = document.createElement('div');
        dot.classList.add('control-dot');
        dot.dataset.slide = index;
        dot.addEventListener('click', () => {
            goToSlide(index);
        });
        dotsContainer.appendChild(dot);
    });
    
    const dots = document.querySelectorAll('.control-dot');
    
    function updateCarousel() {
        carousel.style.transform = `translateX(-${currentIndex * 100}%)`;
        
        dots.forEach((dot, index) => {
            dot.classList.toggle('active', index === currentIndex);
        });
    }
    
    function goToSlide(index) {
        currentIndex = index;
        updateCarousel();
    }
    
    function nextSlide() {
        currentIndex = (currentIndex + 1) % slideCount;
        updateCarousel();
    }
    
    // Défilement automatique
    let autoSlide = setInterval(nextSlide, 5000);
    
    carousel.addEventListener('mouseenter', () => clearInterval(autoSlide));
    carousel.addEventListener('mouseleave', () => autoSlide = setInterval(nextSlide, 5000));
    
    // Initialisation
    updateCarousel();
    dots[0].classList.add('active');
});

   </script>
       
  
</body>
</html>
