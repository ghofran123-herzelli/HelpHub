<?php  
session_start(); 


// Réinitialiser toutes les variables de session


// Connexion à la base de données  
$host = "localhost";  
$user = "root";  
$pass = "";  
$dbname = "helphub2";  
$conn = new mysqli($host, $user, $pass, $dbname);  

// Vérification de la connexion  
if ($conn->connect_error) {  
    die("Échec de connexion : " . $conn->connect_error);  
}  

// Récupérer les données postées  ( li dakhalhom fel form)
$nom = isset($_POST['nom']) ? htmlspecialchars(trim($_POST['nom'])) : '';  // isset($_POST['nom1']) ythabet li howa aamer esmou 
$prenom = isset($_POST['prenom']) ? htmlspecialchars(trim($_POST['prenom'])) : '';  
$pseudo = isset($_POST['pseudo']) ? htmlspecialchars(trim($_POST['pseudo'])) : '';  // htmlspecialchars(), les caractères spéciaux sont transformés en entités HTML, ce qui empêche leur exécution
$cin = isset($_POST['cin']) ? htmlspecialchars(trim($_POST['cin'])) : '';  
$email = isset($_POST['email']) ? htmlspecialchars(trim($_POST['email'])) : '';  //condition ? valeur_si_vrai : valeur_si_faux;
$password = isset($_POST['password']) ? trim($_POST['password']) : '';  
$NomAssociation = isset($_POST['association']) ? htmlspecialchars(trim($_POST['association'])) : '';  
$fiscal = isset($_POST['fiscal']) ? htmlspecialchars(trim($_POST['fiscal'])) : '';  
$adresse= isset($_POST['adresse']) ? htmlspecialchars(trim($_POST['adresse'])) : '';

if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) { // ythabet ken fama chapmlogo f tab superglobal $_FILES rahou logo taada ml form
    $logo_tmp = $_FILES['logo']['tmp_name'];//pHP stocke le fichier temporairement sur le serveur nekhdhou chemin lel fichier temporaire
    $logo_content = file_get_contents($logo_tmp); //takra lcontenu mtaa lfichier w trodou chaine binaire (khater bolb )
} 


// Hachage du mot de passe avec SHA-256  
$hashedPassword = hash('sha256', $password);  

// Vérifier si l'email existe déjà  
$checkEmailStmt = $conn->prepare("SELECT email FROM responsable_association WHERE email = ?");  
$checkEmailStmt->bind_param("s", $email);  
$checkEmailStmt->execute();  
$checkEmailStmt->store_result();  

// Vérifier si le pseudo existe déjà (ajout de la vérification du pseudo)  
$checkPseudoStmt = $conn->prepare("SELECT pseudo FROM responsable_association WHERE pseudo = ?");  
$checkPseudoStmt->bind_param("s", $pseudo);  
$checkPseudoStmt->execute();  
$checkPseudoStmt->store_result();  

if ($checkEmailStmt->num_rows > 0) {  
    // Email existe déjà  
    echo "<script>alert('L\'adresse e-mail existe déjà.'); window.history.back();</script>";  
} elseif ($checkPseudoStmt->num_rows > 0) {  
    // Pseudo existe déjà, ajout de ce contrôle  
    echo "<script>alert('Le pseudo existe déjà.'); window.history.back();</script>";  
} else {  
    $null = NULL; // Valeur temporaire pour le BLOB
    // Préparer la requête SQL pour insérer les données dans la table donateur  
    $stmt = $conn->prepare("INSERT INTO responsable_association 
    (nom, prenom, pseudo, CIN, email, nom_association, adresse_association, matricule_fiscal, pwrd, logo) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("sssssssssb", 
        $nom, $prenom, $pseudo, $cin, $email, $NomAssociation, $adresse, $fiscal, $hashedPassword, $null);
    
    $stmt->send_long_data(9, $logo_content); // index 9 = 10e point d’interrogation
    
    if ($stmt->execute()) {
        $_SESSION['responsable_pseudo'] = $pseudo;
        header("Location: responsable.php");
        exit();
    } else {
        echo "<script>alert('Erreur lors de l\'inscription : " . $stmt->error . "'); window.history.back();</script>";
    }
}  





// Fermer la connexion  
$checkEmailStmt->close();  
$checkPseudoStmt->close();  // Fermeture du statement de vérification du pseudo  
$stmt->close();  
$conn->close();  
?>