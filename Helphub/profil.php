<?php
session_start();

$conn = new mysqli("localhost", "root", "", "helphub2");
if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}

// Récupérer l'ID de l'association depuis l'URL
$id_association = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer les infos de l'association
$stmt_assoc = $conn->prepare("SELECT * FROM responsable_association WHERE id_responsable = ?");
$stmt_assoc->bind_param("i", $id_association);
$stmt_assoc->execute();
$association = $stmt_assoc->get_result()->fetch_assoc();
$stmt_assoc->close();

// Récupérer les projets de l'association
$stmt_projets = $conn->prepare("SELECT * FROM projet WHERE id_responsable_association = ? and date_limite >= CURDATE() AND montant_total_a_collecter > montant_total_collecte");
$stmt_projets->bind_param("i", $id_association);
$stmt_projets->execute();
$projets = $stmt_projets->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_projets->close();

// Récupérer l'ID du donateur s'il est connecté

$pseudo = $_SESSION['donateur_pseudo'];

// Récupérer l'id du donateur
$stmt = $conn->prepare("SELECT id_donateur FROM donateur WHERE pseudo = ?");
$stmt->bind_param("s", $pseudo);
$stmt->execute();
$result = $stmt->get_result();
$donateur = $result->fetch_assoc();
$idDonateur = $donateur['id_donateur'];

$stmt->close();

// Traitement du don
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['montant']) && isset($_POST['id_projet']) && $idDonateur) {
    $idProjet = $_POST['id_projet'];
    $montant = $_POST['montant'];
    $dateParticipation = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("INSERT INTO donateur_projet (id_projet, id_donateur, montant_participation, date_participation) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $idProjet, $idDonateur, $montant, $dateParticipation);
    
    if ($stmt->execute()) {
        $stmtUpdate = $conn->prepare("UPDATE projet SET montant_total_collecte = montant_total_collecte + ? WHERE id_projet = ?");
        $stmtUpdate->bind_param("di", $montant, $idProjet);
        $stmtUpdate->execute();
        $successMessage = 'Merci pour votre don !';
    } else {
        $errorMessage = 'Une erreur est survenue lors du don.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil de <?= htmlspecialchars($association['nom_association']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --bleu: #0056b3;
            --orange: #ff6f00;
        }
        
        .bg-primary-custom {
            background-color: var(--bleu);
        }
        
        .btn-secondary-custom {
            background-color: var(--orange);
            color: white;
            border-color: var(--orange);
        }
        
        .association-header {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background-color: #f8f9fa;
            border-radius: 0.5rem;
        }
        
        .association-logo {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--bleu);
            margin-right: 1.5rem;
        }
        
        .association-name {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--bleu);
        }
        
        .project-card {
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s;
        }
        
        .project-card:hover {
            transform: translateY(-5px);
        }
        
        .card-footer {
            margin-top: auto;
        }

        .retour-btn {
    position: fixed;
    top: 40px;
    right: 120px;
    z-index: 9999;
    font-weight: bold;
    border-color: var(--bleu);
    color: var(--bleu);
    background-color: white;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.retour-btn:hover {
    background-color: var(--bleu);
    color: white;
}


    </style>
</head>
<body>
    <div class="container py-4">

        <!-- En-tête de l'association -->
         
        <div class="association-header">
            
                <img src="data:image/jpeg;base64,<?= base64_encode($association['logo']) ?>" 
                     alt="Logo <?= htmlspecialchars($association['nom_association']) ?>" class="association-logo">
           
            <div>
                <h1 class="association-name"><?= htmlspecialchars($association['nom_association']) ?></h1>
                
            </div>
            <div class="d-flex justify-content-end mb-3">
        <a href="donateur.php" class="btn btn-outline-primary retour-btn">
            <i class="bi bi-arrow-left"></i> Retour à l'accueil donateur
        </a>
    </div>
            
        </div>

        <!-- Liste des projets -->
        <h2 class="mt-4 mb-3">Projets de l'association</h2>
        
        <div class="row">
            <?php foreach ($projets as $project): 
                $progress = ($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100;
                $montantRestant = $project['montant_total_a_collecter'] - $project['montant_total_collecte'];
            ?>
                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm project-card">
                        <div class="card-header bg-primary-custom text-white">
                            <h5 class="card-title mb-0"><?= htmlspecialchars($project['titre']) ?></h5>
                        </div>
                        <div class="card-body">
                            <p class="card-text"><?= htmlspecialchars($project['description']) ?></p>
                            
                            <div class="progress mb-3">
                                <div class="progress-bar bg-warning" style="width: <?= $progress ?>%">
                                    <?= round($progress) ?>%
                                </div>
                            </div>
                            
                            <ul class="list-group list-group-flush mb-3">
                                <li class="list-group-item">
                                    <strong>Objectif:</strong> 
                                    <?= number_format($project['montant_total_a_collecter'], 2) ?> 
                                    <?= strtoupper($project['devise']) ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Collecté:</strong> 
                                    <?= number_format($project['montant_total_collecte'], 2) ?> 
                                    <?= strtoupper($project['devise']) ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Date limite:</strong> 
                                    <?= date('d/m/Y', strtotime($project['date_limite'])) ?>
                                </li>
                            </ul>
                        </div>
                        
                        <div class="card-footer bg-transparent">
                            <?php if ($idDonateur): ?>
                                <button class="btn btn-secondary-custom w-100" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#donModal"
                                        onclick="document.getElementById('modal-id-projet').value = <?= $project['id_projet'] ?>;
                                                document.getElementById('modal-devise').textContent = '<?= strtoupper($project['devise']) ?>';
                                                document.getElementById('modal-montant-restant').textContent = <?= $montantRestant ?>;
                                                document.getElementById('modal-montant').max = <?= $montantRestant ?>;">
                                    Faire un don
                                </button>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-secondary-custom w-100">
                                    Connectez-vous pour faire un don
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal pour faire un don -->
    <div class="modal fade" id="donModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" class="modal-content">
                <input type="hidden" name="id_projet" id="modal-id-projet">
                
                <div class="modal-header bg-primary-custom text-white">
                    <h5 class="modal-title">Faire un don</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Montant (<span id="modal-devise"></span>)</label>
                        <input type="number" name="montant" class="form-control" 
                               min="1" step="0.01" required
                               max="<?= $montantRestant ?>">
                    </div>
                    <p>Montant restant: <span id="modal-montant-restant"></span> <span id="modal-devise-final"></span></p>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-secondary-custom">Confirmer le don</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>