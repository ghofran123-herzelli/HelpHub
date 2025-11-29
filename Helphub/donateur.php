<?php
session_start();

$conn = new mysqli("localhost", "root", "", "helphub2");
if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}


$pseudo = $_SESSION['donateur_pseudo'];

// Récupérer l'id du donateur
$stmt = $conn->prepare("SELECT id_donateur, email FROM donateur WHERE pseudo = ?");
$stmt->bind_param("s", $pseudo);
$stmt->execute();
$result = $stmt->get_result();
$donateur = $result->fetch_assoc();
$idDonateur = $donateur['id_donateur'];
$currentEmail = $donateur['email'];
$stmt->close();

// Fonction pour récupérer les projets avec les infos de l'association
function getProjets($conn) {
    $stmt = $conn->prepare("SELECT p.*, ra.nom_association, ra.logo 
                           FROM projet p
                           JOIN responsable_association ra ON p.id_responsable_association = ra.id_responsable
                           WHERE p.date_limite >= CURDATE() AND p.montant_total_a_collecter > p.montant_total_collecte");
    $stmt->execute();
    $result = $stmt->get_result();
    $projects = [];
    while ($row = $result->fetch_assoc()) {
        $projects[] = $row;
    }
    $stmt->close();
    return $projects;
}

// Fonction pour récupérer les dons détaillés d'un projet
function getDonsDetails($conn, $idProjet) {
    $stmt = $conn->prepare("SELECT d.pseudo, dp.montant_participation, dp.date_participation 
                           FROM donateur_projet dp
                           JOIN donateur d ON dp.id_donateur = d.id_donateur
                           WHERE dp.id_projet = ?
                           ORDER BY dp.date_participation DESC");
    $stmt->bind_param("i", $idProjet);
    $stmt->execute();
    $result = $stmt->get_result();
    $dons = [];
    while ($row = $result->fetch_assoc()) {
        $dons[] = $row;
    }
    $stmt->close();
    return $dons;
}

// Fonction pour récupérer les projets financés avec les infos de l'association
function getProjetsFinances($conn, $idDonateur) {
    $stmt = $conn->prepare("SELECT DISTINCT p.*, ra.nom_association, ra.logo 
                           FROM projet p
                           JOIN donateur_projet dp ON p.id_projet = dp.id_projet
                           JOIN responsable_association ra ON p.id_responsable_association = ra.id_responsable
                           WHERE dp.id_donateur = ?");
    $stmt->bind_param("i", $idDonateur);
    $stmt->execute();
    $result = $stmt->get_result();
    $projects = [];
    while ($row = $result->fetch_assoc()) {
        $projects[] = $row;
    }
    $stmt->close();
    return $projects;
}

// Traitement du don
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['montant']) && isset($_POST['id_projet'])) {
    $idProjet = $_POST['id_projet'];
    $montant = $_POST['montant'];
    $dateParticipation = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("INSERT INTO donateur_projet (id_projet, id_donateur, montant_participation, date_participation) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $idProjet, $idDonateur, $montant, $dateParticipation);
    if ($stmt->execute()) {
        $stmtUpdate = $conn->prepare("UPDATE projet SET montant_total_collecte = montant_total_collecte + ? WHERE id_projet = ?");
        $stmtUpdate->bind_param("di", $montant, $idProjet);
        $stmtUpdate->execute();
        $successMessage = 'Merci pour votre générosité !';
    } else {
        $errorMessage = 'Une erreur est survenue lors du don.';
    }
}

// Récupérer le montant total donné
$stmtTotal = $conn->prepare("SELECT SUM(montant_participation) as total FROM donateur_projet WHERE id_donateur = ?");
$stmtTotal->bind_param("i", $idDonateur);
$stmtTotal->execute();
$totalResult = $stmtTotal->get_result();
$totalDonated = $totalResult->fetch_assoc()['total'] ?? 0;
$stmtTotal->close();

// Récupérer les projets financés pour le comptage
$projetsFinances = getProjetsFinances($conn, $idDonateur);
$nombreProjetsFinances = count($projetsFinances);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Plateforme de dons pour soutenir des projets associatifs">
    <title>Espace Donateur</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --bleu: #0056b3;
            --gris: #f8f9fa;
            --orange: #ff6f00;
            --blanc: #ffffff;
            --bleuclair: #f0f8ff; 
        }
        
        .bg-primary-custom {
            background-color: var(--bleu);
        }
        
        .bg-light-custom {
            background-color: var(--bleuclair);
        }
        
        .text-secondary-custom {
            color: var(--orange);
        }
        
        .btn-secondary-custom {
            background-color: var(--orange);
            color: white;
            border-color: var(--orange);
        }
        
        .btn-secondary-custom:hover {
            background-color: #e05d00;
            color: white;
        }
        
        .progress-bar-custom {
            background-color: var(--orange);
        }
        
        .project-card {
            transition: transform 0.3s;
           
          height: 450px; /* Hauteur fixe personnalisable */
}
        
        
        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .association-logo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border: 2px solid white;
            border-radius: 50%;
            margin-right: 10px;
        }
        
        .association-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            cursor: pointer;
        }
        
        .association-name {
            font-weight: bold;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .dashboard-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--orange);
            margin: 10px 0;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--orange);
            border-bottom: 3px solid var(--orange);
            font-weight: bold;
        }
        
        .nav-tabs .nav-link {
            color: var(--bleu);
        }
        .counting-animation {
            transition: all 0.1s ease-out;
        }
        .logout-btn {
            position: absolute;
            right: 30px;
            top: 8px;
            width: 300px;
        }
    </style>
</head>
<body class="bg-light-custom">
<div class="container mt-4">
    <!-- Barre de navigation -->
    <ul class="nav nav-tabs" id="donateurTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="dashboard-tab" data-bs-toggle="tab" data-bs-target="#dashboard" type="button" role="tab">Tableau de bord</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="projets-tab" data-bs-toggle="tab" data-bs-target="#projets" type="button" role="tab">Projets disponibles</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="finances-tab" data-bs-toggle="tab" data-bs-target="#finances" type="button" role="tab">Mes contributions</button>
        </li>
       <!-- Bouton de déconnexion -->
     <div class="logout-btn p-3">
                    <a href="index.php" class="btn btn-danger w-100">
                        <i class="bi bi-box-arrow-left"></i> Déconnexion
                    </a>
                </div>
       
    </ul>
     

    <div class="tab-content py-4" id="donateurTabsContent">
        <!-- Onglet Tableau de bord -->
        <div class="tab-pane fade show active" id="dashboard" role="tabpanel">
        <div class="dashboard-section">
            <h3 class="text-secondary-custom">Mon tableau de bord</h3>
            <div class="row">
                <div class="col-md-6">
                    <div class="dashboard-card">
                        <h5>Projets financés</h5>
                        <div class="dashboard-value counting-animation" id="projets-finances-count">0</div>
                        <p class="text-muted">Nombre total de projets que vous avez soutenus</p>
                    </div>
                </div>
                
            </div>
                
                <!-- Section Dernières contributions -->
<div class="dashboard-card">
    <h5 class="text-secondary-custom">Dernières contributions par projet</h5>
    <div class="table-responsive">
        <table class="table">
            <thead class="bg-primary-custom text-white">
                <tr>
                    <th>Projet</th>
                    <th>Association</th>
                    <th>Montant total donné</th>
                    <th>Dernière contribution</th>
                    <th>Année</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Requête optimisée pour récupérer les contributions groupées par projet et année
                $stmtContributions = $conn->prepare("
                    SELECT 
                        p.id_projet,
                        p.titre,
                        p.devise,
                        ra.nom_association,
                        SUM(dp.montant_participation) as montant_total,
                        MAX(dp.date_participation) as derniere_date,
                        YEAR(dp.date_participation) as annee,
                        ra.logo
                    FROM donateur_projet dp
                    JOIN projet p ON dp.id_projet = p.id_projet
                    JOIN responsable_association ra ON p.id_responsable_association = ra.id_responsable
                    WHERE dp.id_donateur = ?
                    GROUP BY p.id_projet, YEAR(dp.date_participation)
                    ORDER BY derniere_date DESC
                    LIMIT 5
                ");
                $stmtContributions->bind_param("i", $idDonateur);
                $stmtContributions->execute();
                $contributions = $stmtContributions->get_result();
                
                while ($contribution = $contributions->fetch_assoc()): 
                    $logo_base64 = base64_encode($contribution['logo']);
                ?>
                <tr>
                    <td>
                                
                                
                        <div class="d-flex align-items-center" >
                            <img src="data:image/jpeg;base64,<?= $logo_base64 ?>" alt="Logo" class="association-logo me-2">
                            <?= htmlspecialchars($contribution['titre']) ?>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($contribution['nom_association']) ?></td>
                    <td class="fw-bold"><?= number_format($contribution['montant_total'], 2) ?> <?= strtoupper($contribution['devise']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($contribution['derniere_date'])) ?></td>
                    <td><?= $contribution['annee'] ?></td>
                </tr>
                <?php endwhile; 
                $stmtContributions->close();
                ?>
            </tbody>
        </table>
    </div>
</div>
            </div>
        </div>

        <!-- Onglet Projets disponibles -->
        <div class="tab-pane fade" id="projets" role="tabpanel">
            <div class="search-bar mb-4">
                <input type="text" id="search-bar" class="form-control" placeholder="Rechercher un projet...">
            </div>
            <h2 class="text-secondary-custom">Projets disponibles</h2>
            <div class="row" id="projets-list">
                <?php
                $projects = getProjets($conn);
                foreach ($projects as $project) {
                    $montantRestant = $project['montant_total_a_collecter'] - $project['montant_total_collecte'];
                    $logo_base64 = base64_encode($project['logo']);
                    ?>
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm project-card">
                            <div class="card-header bg-primary-custom text-white">
                                <h5 class="card-title mb-0"><?= $project['titre'] ?></h5>
                            </div>
                            <div class="card-body">
                                <!-- En-tête association avec logo et nom -->
                                <div class="association-header" onclick="window.location.href='profil.php?id=<?= $project['id_responsable_association'] ?>'">
                                    <img src="data:image/jpeg;base64,<?= $logo_base64 ?>" alt="Logo association" class="association-logo">
                                    <span class="association-name"><?= htmlspecialchars($project['nom_association']) ?></span>
                                </div>
                                
                                <p class="card-text"><?= $project['description'] ?></p>
                                <div class="alert alert-info">
                                    <strong>Objectif:</strong> <?= $project['montant_total_a_collecter'] ?> <?= strtoupper($project['devise']) ?> |
                                    <strong>Collecté:</strong> <?= $project['montant_total_collecte'] ?> <?= strtoupper($project['devise']) ?>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar progress-bar-custom" role="progressbar" style="width: <?= ($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100 ?>%" 
                                        aria-valuenow="<?= ($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100 ?>" aria-valuemin="0" aria-valuemax="100">
                                        <?= round(($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100) ?>%
                                    </div>
                                </div>
                                <br>
                                <p><strong>Montant restant :</strong> <?= $montantRestant ?> <?= strtoupper($project['devise']) ?></p>
                                <button class="btn btn-secondary-custom" data-bs-toggle="modal" data-bs-target="#donModal" 
                                    onclick="openDonModal(<?= $project['id_projet'] ?>, '<?= strtoupper($project['devise']) ?>', <?= $montantRestant ?>)">
                                    Faire un don
                                </button>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <!-- Onglet Projets financés -->
        <div class="tab-pane fade" id="finances" role="tabpanel">
       
            <h2 class="text-secondary-custom">Mes contributions</h2>
            <div class="row" id="projetsFinancé">
                <?php
                foreach ($projetsFinances as $project) {
                    $montantRestant = $project['montant_total_a_collecter'] - $project['montant_total_collecte'];
                    $donsDetails = getDonsDetails($conn, $project['id_projet']);
                    $logo_base64 = base64_encode($project['logo']);
                    ?>
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm project-card">
                            <div class="card-header bg-primary-custom text-white">
                                <h5 class="card-title mb-0"><?= $project['titre'] ?></h5>
                            </div>
                            <div class="card-body">
                                <!-- En-tête association avec logo et nom -->
                                <div class="association-header" onclick="window.location.href='profil.php?id=<?= $project['id_responsable_association'] ?>'">
                                    <img src="data:image/jpeg;base64,<?= $logo_base64 ?>" alt="Logo association" class="association-logo">
                                    <span class="association-name"><?= htmlspecialchars($project['nom_association']) ?></span>
                                </div>
                                
                                <p class="card-text"><?= $project['description'] ?></p>
                                <div class="alert alert-info">
                                    <strong>Objectif:</strong> <?= $project['montant_total_a_collecter'] ?> <?= strtoupper($project['devise']) ?> |
                                    <strong>Collecté:</strong> <?= $project['montant_total_collecte'] ?> <?= strtoupper($project['devise']) ?>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar progress-bar-custom" role="progressbar" style="width: <?= ($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100 ?>%" 
                                        aria-valuenow="<?= ($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100 ?>" aria-valuemin="0" aria-valuemax="100">
                                        <?= round(($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100) ?>%
                                    </div>
                                </div>
                                <br>
                                
                                <button class="btn btn-secondary-custom" data-bs-toggle="modal" data-bs-target="#detailsModal<?= $project['id_projet'] ?>">
                                    Voir mes contributions
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Modal pour les détails des dons -->
                    <div class="modal fade" id="detailsModal<?= $project['id_projet'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header bg-primary-custom text-white">
                                    <h5 class="modal-title">Mes contributions - <?= $project['titre'] ?></h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body details-dons">
                                    <table class="table">
                                        <thead>
                                            <tr class="bg-primary-custom text-white">
                                                <th>Montant</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $myDonations = array_filter($donsDetails, function($don) use ($pseudo) {
                                                return $don['pseudo'] === $pseudo;
                                            });
                                            
                                            foreach ($myDonations as $don): ?>
                                            <tr>
                                                <td><?= $don['montant_participation'] ?> <?= strtoupper($project['devise']) ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($don['date_participation'])) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="table-success">
                                                <td><strong>Total</strong></td>
                                                <td><strong>
                                                    <?= array_sum(array_column($myDonations, 'montant_participation')) ?> 
                                                    <?= strtoupper($project['devise']) ?>
                                                </strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary-custom" data-bs-dismiss="modal">Fermer</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Modal pour faire un don -->
    <div class="modal fade" id="donModal" tabindex="-1" aria-labelledby="donModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" action="">
                <div class="modal-content">
                    <div class="modal-header bg-primary-custom text-white">
                        <h5 class="modal-title" id="donModalLabel">Faire un don</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id_projet" id="modal-id-projet">
                        <div class="mb-3">
                            <label for="modal-montant" class="form-label">Montant à donner (<span id="modal-devise"></span>) :</label>
                            <input type="number" class="form-control" name="montant" id="modal-montant" min="1" required>
                        </div>
                        <div>
                            <p><strong>Montant restant :</strong> <span id="modal-montant-restant"></span> <span id="modal-devise-final"></span></p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-secondary-custom">Confirmer</button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Gestion de la recherche
document.getElementById('search-bar').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const activeTab = document.querySelector('#donateurTabs .nav-link.active').id;
    
    if (activeTab === 'projets-tab') {
        document.querySelectorAll('#projets-list .card').forEach(card => {
            filterCard(card, searchTerm);
        });
    } else if (activeTab === 'finances-tab') {
        document.querySelectorAll('#projetsFinancé .card').forEach(card => {
            filterCard(card, searchTerm);
        });
    }
});

function filterCard(card, searchTerm) {
    const title = card.querySelector('.card-title').textContent.toLowerCase();
    const description = card.querySelector('.card-text').textContent.toLowerCase();
    const association = card.querySelector('.association-name').textContent.toLowerCase();
    card.style.display = (title.includes(searchTerm) || description.includes(searchTerm) || association.includes(searchTerm)) 
        ? 'block' 
        : 'none';
}

// Gestion du modal de don
function openDonModal(idProjet, devise, montantRestant) {
    document.getElementById('modal-id-projet').value = idProjet;
    document.getElementById('modal-devise').textContent = devise;
    document.getElementById('modal-devise-final').textContent = devise;
    document.getElementById('modal-montant-restant').textContent = montantRestant;
    document.getElementById('modal-montant').max = montantRestant;
}
// Fonction d'animation pour compter les nombres
function animateValue(id, start, end, duration, isCurrency = false) {
            const obj = document.getElementById(id);
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                let value = Math.floor(progress * (end - start) + start);
                
                if (isCurrency) {
                    obj.innerHTML = value.toLocaleString('fr-FR', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }) + " €";
                } else {
                    obj.innerHTML = value;
                }
                
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }

        // Démarrer les animations quand la page est chargée
        document.addEventListener('DOMContentLoaded', function() {
            // Valeurs réelles (remplacez par vos variables PHP)
            const projetsFinances = <?= $nombreProjetsFinances ?>;
            const montantTotal = <?= $totalDonated ?>;
            
            // Démarrer les animations
            animateValue('projets-finances-count', 0, projetsFinances, 500);
            animateValue('montant-total-count', 0, montantTotal, 500, true);

            // [Le reste de votre JavaScript reste inchangé]
        });

        // [Le reste de vos fonctions JavaScript reste inchangé]
</script>
</body>
</html>
<?php $conn->close(); ?>