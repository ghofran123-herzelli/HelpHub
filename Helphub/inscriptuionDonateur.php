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
$nom = isset($_POST['nom1']) ? htmlspecialchars(trim($_POST['nom1'])) : '';  // isset($_POST['nom1']) ythabet li howa aamer esmou 
$prenom = isset($_POST['prenom1']) ? htmlspecialchars(trim($_POST['prenom1'])) : '';  
$pseudo = isset($_POST['pseudo1']) ? htmlspecialchars(trim($_POST['pseudo1'])) : '';  // htmlspecialchars(), les caractères spéciaux sont transformés en entités HTML, ce qui empêche leur exécution
$cin = isset($_POST['cin1']) ? htmlspecialchars(trim($_POST['cin1'])) : ''; // condition ? valeur_si_vrai : valeur_si_faux;

$email = isset($_POST['email1']) ? htmlspecialchars(trim($_POST['email1'])) : '';  
$password = isset($_POST['password1']) ? trim($_POST['password1']) : '';  

// Hachage du mot de passe avec SHA-256  
$hashedPassword = hash('sha256', $password);  

// Vérifier si l'email existe déjà  
$checkEmailStmt = $conn->prepare("SELECT email FROM donateur WHERE email = ?");  
$checkEmailStmt->bind_param("s", $email);  
$checkEmailStmt->execute();  
$checkEmailStmt->store_result();  

// Vérifier si le pseudo existe déjà (ajout de la vérification du pseudo)  
$checkPseudoStmt = $conn->prepare("SELECT pseudo FROM donateur WHERE pseudo = ?");  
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
    // Préparer la requête SQL pour insérer les données dans la table donateur  
    $stmt = $conn->prepare("INSERT INTO donateur (nom, prenom, pseudo, CIN, email, pwrd) VALUES (?, ?, ?, ?, ?, ?)");  
    $stmt->bind_param("ssssss", $nom, $prenom, $pseudo, $cin, $email, $hashedPassword);  

    if ($stmt->execute()) {  
        $_SESSION['donateur_pseudo'] = $pseudo; // Stocker correctement le pseudo
        header("Location: donateur.php"); 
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