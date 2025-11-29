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

// Récupérer les données postées  
$pseudo = isset($_POST['pseudoResponsable']) ? htmlspecialchars(trim($_POST['pseudoResponsable'])) : '';  

// Lorsque vous cherchez dans la base de données, utilisez  pseudo  
$stmt = $conn->prepare("SELECT pwrd FROM responsable_association WHERE pseudo = ?");  
$stmt->bind_param("s", $pseudo);  $password = isset($_POST['passwordResponsable']) ? trim($_POST['passwordResponsable']) : '';  

// Log dans la console pour le débogage  
echo "<script>console.log('Email saisi: " . $pseudo . "');</script>";  
echo "<script>console.log('Mot de passe saisi: " . $password . "');</script>";  

// Préparer la requête SQL pour récupérer le mot de passe haché  
$stmt = $conn->prepare("SELECT pwrd FROM responsable_association WHERE pseudo = ?");  
$stmt->bind_param("s", $pseudo);  
$stmt->execute();  
$stmt->store_result();  

if ($stmt->num_rows > 0) {  
    // Récupérer le mot de passe haché  
    $stmt->bind_result($hashedPassword);  
    $stmt->fetch();  
    
    // Hachage du mot de passe saisi pour vérification  
    $hashedInputPassword = hash('sha256', $password);  
    
    // Log dans la console pour le débogage  
    echo "<script>console.log('Mot de passe haché saisi: " . $hashedInputPassword . "');</script>";  
    echo "<script>console.log('Mot de passe haché stocké: " . $hashedPassword . "');</script>";  
    
    // Vérification du mot de passe  
    if ($hashedInputPassword === $hashedPassword) {  
        $_SESSION['responsable_pseudo'] = $pseudo ;  // Enregistrer l'pseudo du donateur dans la session

        // Authentification réussie  
        header("Location: responsable.php");  
    } else {  
        echo "<script>alert('Mot de passe incorrect.'); window.history.back();</script>";  
    }  
} else {  
    // Email non trouvé  
    echo "<script>alert('Aucun compte trouvé avec cet e-mail.'); window.history.back();</script>";  
}  

// Fermer la connexion  
$stmt->close();  
$conn->close();  
?>