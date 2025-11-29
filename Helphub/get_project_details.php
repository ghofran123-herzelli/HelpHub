<?php
session_start();

if (!isset($_SESSION['responsable_pseudo'])) {
    die('Accès non autorisé');
}

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "helphub2");
if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}

// Récupérer l'ID du projet
$id_projet = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer les infos du projet
$stmt = $conn->prepare("SELECT p.*, r.nom_association 
                       FROM projet p
                       JOIN responsable_association r ON p.id_responsable_association = r.id_responsable
                       WHERE p.id_projet = ?");
$stmt->bind_param("i", $id_projet);
$stmt->execute();
$projet = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Récupérer les donateurs pour ce projet
$donateurs = [];
if ($projet) {
    $stmt = $conn->prepare("SELECT d.nom, d.prenom, d.email, dp.montant_participation, dp.date_participation
                          FROM donateur_projet dp
                          JOIN donateur d ON dp.id_donateur = d.id_donateur
                          WHERE dp.id_projet = ?
                          ORDER BY dp.date_participation DESC");
    $stmt->bind_param("i", $id_projet);
    $stmt->execute();
    $result = $stmt->get_result();
    $donateurs = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

if (!$projet) {
    echo '<div class="alert alert-danger">Projet non trouvé</div>';
    exit;
}
?>

<h3><?= htmlspecialchars($projet['titre']) ?></h3>
<p class="text-muted">Association: <?= htmlspecialchars($projet['nom_association']) ?></p>
<p><?= htmlspecialchars($projet['description']) ?></p>

<div class="alert alert-info">
    <strong>Objectif:</strong> <?= $projet['montant_total_a_collecter'] ?> <?= strtoupper($projet['devise']) ?> |
    <strong>Collecté:</strong> <?= $projet['montant_total_collecte'] ?> <?= strtoupper($projet['devise']) ?>
</div>

<h4 class="mt-4">Liste des donateurs</h4>

<?php if (empty($donateurs)): ?>
    <div class="alert alert-warning">Aucun donateur pour ce projet</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Montant</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($donateurs as $donateur): ?>
                    <tr>
                        <td><?= htmlspecialchars($donateur['prenom'] . ' ' . htmlspecialchars($donateur['nom'])) ?></td>
                        <td><?= htmlspecialchars($donateur['email']) ?></td>
                        <td><?= $donateur['montant_participation'] ?> <?= strtoupper($projet['devise']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($donateur['date_participation'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php
$conn->close();
?>