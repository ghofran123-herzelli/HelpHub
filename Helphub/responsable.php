<?php
session_start();

// Redirection si non connecté
if (!isset($_SESSION['responsable_pseudo'])) {
    header('Location: index.html');
    exit();
}

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "helphub2");
if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}

$pseudo = $_SESSION['responsable_pseudo'];

// 1. Récupération des infos de l'association
$stmt = $conn->prepare("SELECT id_responsable, nom_association, email, adresse_association, logo 
                    FROM responsable_association 
                    WHERE pseudo = ?");
$stmt->bind_param("s", $pseudo);
$stmt->execute();
$association = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Initialisation des variables
$id_responsable = $association['id_responsable'] ?? null;
$nom_association = $association['nom_association'] ?? '';
$email = $association['email'] ?? '';
$adresse = $association['adresse_association'] ?? '';
$logo_base64 = isset($association['logo']) ? base64_encode($association['logo']) : '';

// 2. Traitement de la modification du profil
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $nom = $_POST['nom_association'];
    $email = $_POST['email'];
    $adresse = $_POST['adresse'];
    
    // Gestion du logo
    $logo = $association['logo'] ?? null;
    if (!empty($_FILES['logo']['tmp_name'])) {
        $logo = file_get_contents($_FILES['logo']['tmp_name']);
    }
    
    $stmt = $conn->prepare("UPDATE responsable_association 
                        SET nom_association=?, email=?, adresse_association=?, logo=? 
                        WHERE id_responsable=?");
    $stmt->bind_param("ssssi", $nom, $email, $adresse, $logo, $id_responsable);
    
    if ($stmt->execute()) {
        $success_message = "Profil mis à jour avec succès";
        // Rafraîchir les données
        $nom_association = $nom;
        $email = $email;
        $adresse = $adresse;
        if ($logo !== null) {
            $logo_base64 = base64_encode($logo);
        }
    } else {
        $error_message = "Erreur lors de la mise à jour: " . $conn->error;
    }
    $stmt->close();
}

// 3. Traitement de l'ajout de projet
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['titreProjet'])) {
    $titre = $_POST['titreProjet'];
    $description = $_POST['description'];
    $date_limite = $_POST['dateLimite'];
    $montant_total = (int)$_POST['MontantTotalACollecter'];
    $devise = $_POST['devise'];
    $montant_collecte = 0;

    $stmt = $conn->prepare("INSERT INTO projet (titre, description, date_limite, montant_total_a_collecter, montant_total_collecte, id_responsable_association, devise)
                        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiiis", $titre, $description, $date_limite, $montant_total, $montant_collecte, $id_responsable, $devise);

    if ($stmt->execute()) {
        $project_success = "Projet ajouté avec succès";
    } else {
        $project_error = "Erreur lors de l'ajout du projet: " . $conn->error;
    }
    $stmt->close();
}

// 4. Récupération des projets
$projects = [];

$projects_json = '[]';

if ($id_responsable) {
    $stmt = $conn->prepare("SELECT * FROM projet WHERE id_responsable_association = ?");
    $stmt->bind_param("i", $id_responsable);
    $stmt->execute();
    $result = $stmt->get_result();
    $projects = $result->fetch_all(MYSQLI_ASSOC);
    $projects_json = json_encode($projects);
    $stmt->close();
}
// Ajoutez ce code après la récupération des projets ($projects)

// Traitement de la suppression (à mettre avant le HTML)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project'])) {
    $id_projet = (int)$_POST['delete_project'];
    
    
        // Supprimer le projet
        $stmt = $conn->prepare("DELETE FROM projet WHERE id_projet = ?");
        $stmt->bind_param("i", $id_projet);
        if ($stmt->execute()) {
            
            // Recharger les projets
            header("Location: responsable.php?delete_success=1");
            exit;
        }
        $stmt->close();
    
}

// 5. Récupération des statistiques
$stats = [
    'projets_actifs' => 0,
    'projets_termines' => 0,
    'donateurs' => 0
];

if ($id_responsable) {
    // Projets actifs
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM projet 
                        WHERE id_responsable_association = ? AND date_limite >= CURDATE() AND montant_total_collecte < montant_total_a_collecter" );
    $stmt->bind_param("i", $id_responsable);
    $stmt->execute();
    $stats['projets_actifs'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
    $stmt->close();

    // Projets terminés
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM projet 
                        WHERE id_responsable_association = ? 
                        AND montant_total_collecte >= montant_total_a_collecter");
    $stmt->bind_param("i", $id_responsable);
    $stmt->execute();
    $stats['projets_termines'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
    $stmt->close();

    // Donateurs uniques
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT id_donateur) as count 
                        FROM donateur_projet dp 
                        JOIN projet p ON dp.id_projet = p.id_projet
                        WHERE p.id_responsable_association = ?");
    $stmt->bind_param("i", $id_responsable);
    $stmt->execute();
    $stats['donateurs'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Responsable Association</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
        
        .sidebar {
            min-height: 100vh;
            position: relative;
        }
        
        .project-card {
            transition: transform 0.3s;
        }
        
        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .association-profile {
            padding: 1.5rem;
            color: white;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .association-logo {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border: 3px solid white;
            border-radius: 50%;
        }
        
        .logout-container {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 1rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-primary-custom sidebar">
                <div class="association-profile text-center">
                    <img src="data:image/png;base64,<?= $logo_base64 ?>" class="association-logo mb-3" alt="Logo Association">
                    <h4><?= htmlspecialchars($nom_association) ?></h4>
                    <p class="mb-1"><i class="bi bi-envelope"></i> <?= htmlspecialchars($email) ?></p>
                    <p><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($adresse) ?></p>
                </div>
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active text-white" href="#" id="dashboard-link">
                                <i class="bi bi-speedometer2 me-2"></i> Tableau de bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="#" id="profil-link">
                                <i class="bi bi-person me-2"></i> Mon profil
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="#" id="projets-link">
                                <i class="bi bi-folder me-2"></i> Mes projets
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="#" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                                <i class="bi bi-plus-circle me-2"></i> Ajouter un projet
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="logout-container">
                    <a href="index.php" class="btn btn-danger w-100">
                        <i class="bi bi-box-arrow-left"></i> Déconnexion
                    </a>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 bg-light-custom">
    
                <!-- Section Profil -->
                <div class="mb-4" id="profil-section" style="display: none;">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Mon profil</h1>
                    </div>
                    
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success"><?= $success_message ?></div>
                    <?php endif; ?>
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?= $error_message ?></div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card mb-4">
                                <div class="card-header bg-primary-custom text-white">
                                    Informations de l'association
                                </div>
                                <div class="card-body">
                                    <form method="post" enctype="multipart/form-data">
                                        <div class="mb-3">
                                            <label for="nom_association" class="form-label">Nom de l'association</label>
                                            <input type="text" class="form-control" id="nom_association" name="nom_association" 
                                                value="<?= htmlspecialchars($nom_association) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                value="<?= htmlspecialchars($email) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="adresse" class="form-label">Adresse</label>
                                            <textarea class="form-control" id="adresse" name="adresse" rows="2" required><?= 
                                                htmlspecialchars($adresse) ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label for="logo" class="form-label">Logo</label>
                                            <input class="form-control" type="file" id="logo" name="logo" accept="image/*">
                                        </div>
                                        <button type="submit" name="update_profile" class="btn btn-secondary-custom">
                                            Enregistrer les modifications
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Tableau de bord -->
                <div class="mb-4" id="dashboard-section">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Tableau de bord</h1>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Projets actifs</h5>
                                    <h2 class="text-secondary-custom"><?= $stats['projets_actifs'] ?></h2>
                                    <small class="text-muted">En cours de collecte</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Projets terminés</h5>
                                    <h2 class="text-secondary-custom"><?= $stats['projets_termines'] ?></h2>
                                    <small class="text-muted">Objectif atteint</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Donateurs</h5>
                                    <h2 class="text-secondary-custom"><?= $stats['donateurs'] ?></h2>
                                    <small class="text-muted">Contributeurs uniques</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Projets -->
                <div id="projets-section" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2>Mes Projets</h2>
                        <button type="button" class="btn btn-secondary-custom" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                            <i class="bi bi-plus"></i> Ajouter un projet
                        </button>
                    </div>

                    <div class="row" id="projets-list">
                        <?php if (empty($projects)): ?>
                            <div class="col-12">
                                <div class="alert alert-info">Aucun projet disponible</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($projects as $project): 
                                $progress = ($project['montant_total_collecte'] / $project['montant_total_a_collecter']) * 100;
                                $isDisabled = $project['montant_total_collecte'] > 0;
                            ?>
                                <div class="col-md-4 mb-4">
                                    <div class="card shadow-sm project-card">
                                        <div class="card-header bg-primary-custom text-white">
                                            <h5 class="card-title mb-0"><?= htmlspecialchars($project['titre']) ?></h5>
                                        </div>
                                        <div class="card-body">
                                            <p class="card-text"><?= htmlspecialchars($project['description']) ?></p>
                                            <div class="alert alert-info">
                                                <strong>Objectif:</strong> <?= $project['montant_total_a_collecter'] ?> <?= strtoupper($project['devise']) ?> |
                                                <strong>Collecté:</strong> <?= $project['montant_total_collecte'] ?> <?= strtoupper($project['devise']) ?>
                                            </div>
                                            <div class="progress mb-3">
                                                <div class="progress-bar progress-bar-custom" role="progressbar" 
                                                    style="width: <?= $progress ?>%" 
                                                    aria-valuenow="<?= $progress ?>" 
                                                    aria-valuemin="0" 
                                                    aria-valuemax="100">
                                                    <?= round($progress) ?>%
                                                </div>
                                            </div>
                                            <p><strong>Date limite:</strong> <?= date('d/m/Y', strtotime($project['date_limite'])) ?></p>
                                            <div class="d-flex justify-content-between mt-3">
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="delete_project" value="<?= $project['id_projet'] ?>">
                                                    <button type="submit" class="btn btn-secondary-custom <?= $project['montant_total_collecte'] > 0 ? 'disabled' : '' ?>" 
                                                        onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce projet ?')"
                                                        <?= $project['montant_total_collecte'] > 0 ? 'disabled' : '' ?>>
                                                            <i class="bi bi-trash"></i> Supprimer
                                                    </button>
                                            </form>
                                                <button class="btn btn-secondary-custom" onclick="showProjectDetails(<?= $project['id_projet'] ?>)">
                                                    <i class="bi bi-eye"></i> Détails
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Ajout Projet -->
    <div class="modal fade" id="addProjectModal" tabindex="-1" aria-labelledby="addProjectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary-custom text-white">
                    <h5 class="modal-title" id="addProjectModalLabel">Ajouter un nouveau projet</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <?php if (isset($project_success)): ?>
                            <div class="alert alert-success"><?= $project_success ?></div>
                        <?php endif; ?>
                        <?php if (isset($project_error)): ?>
                            <div class="alert alert-danger"><?= $project_error ?></div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="titre-projet" class="form-label">Titre du projet*</label>
                            <input type="text" class="form-control" id="titre-projet" name="titreProjet" required>
                        </div>
                        <div class="mb-3">
                            <label for="description-projet" class="form-label">Description détaillée*</label>
                            <textarea class="form-control" id="description-projet" rows="5" name="description" required></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="montant-cible" class="form-label">Montant total à collecter*</label>
                                <input type="number" class="form-control" id="montant-cible" min="100" name="MontantTotalACollecter" required>
                            </div>
                            <div class="col-md-6">
                                <label for="projetDevise" class="form-label">Devise</label>
                                <select class="form-select" id="projetDevise" name="devise" required>
                                    <option value="euro">Euro (€)</option>
                                    <option value="dollar">Dollar ($)</option>
                                    <option value="dinar_tunisien">Dinar Tunisien (DT)</option>
                                    <option value="yen">Yen (¥)</option>
                                    <option value="livre">Livre Sterling (£)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="date-limite" class="form-label">Date limite de collecte*</label>
                                <input type="date" class="form-control" id="date-limite" name="dateLimite" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-secondary-custom">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<!-- Modal pour les détails du projet -->
<div class="modal fade" id="projectDetailsModal" tabindex="-1" aria-labelledby="projectDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary-custom text-white">
                <h5 class="modal-title" id="projectDetailsModalLabel">Détails du projet</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="projectDetailsContent">
                <!-- Le contenu sera chargé via AJAX -->
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
    <!-- Scripts JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Navigation entre sections
            const showSection = (sectionId) => {
                ['profil-section', 'dashboard-section', 'projets-section'].forEach(id => {
                    document.getElementById(id).style.display = id === sectionId ? 'block' : 'none';
                });
                
                ['profil-link', 'dashboard-link', 'projets-link'].forEach(id => {
                    document.getElementById(id).classList.toggle('active', id === `${sectionId.replace('-section', '-link')}`);
                });
            };

            // Écouteurs d'événements
            document.getElementById('profil-link').addEventListener('click', (e) => {
                e.preventDefault();
                showSection('profil-section');
            });

            document.getElementById('dashboard-link').addEventListener('click', (e) => {
                e.preventDefault();
                showSection('dashboard-section');
            });

            document.getElementById('projets-link').addEventListener('click', (e) => {
                e.preventDefault();
                showSection('projets-section');
            });

            // Afficher le dashboard par défaut
            showSection('dashboard-section');
        });
        // Fonction pour afficher les détails du projet
function showProjectDetails(projectId) {
    // Afficher le modal
    var modal = new bootstrap.Modal(document.getElementById('projectDetailsModal'));
    modal.show();
    
    // Charger les détails via AJAX
    fetch('get_project_details.php?id=' + projectId)
        .then(response => response.text())
        .then(data => {
            document.getElementById('projectDetailsContent').innerHTML = data;
        })
        .catch(error => {
            document.getElementById('projectDetailsContent').innerHTML = 
                '<div class="alert alert-danger">Erreur lors du chargement des détails</div>';
        });
}

// Confirmation avant suppression
document.querySelectorAll('.btn-delete-project').forEach(button => {
    button.addEventListener('click', function(e) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer ce projet ? Cette action est irréversible.')) {
            e.preventDefault();
        }
    });
});
    </script>
</body>
</html>
<?php
$conn->close();
?>