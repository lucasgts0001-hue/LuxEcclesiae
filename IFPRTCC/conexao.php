<!-- <?php
 $host = "localhost";
$usuario = "root";
$senha = "";
$base = "lux";

$conexao = mysqli_connect($host, $usuario, $senha, $base);
?> -->

<?php
// conexao.php
$host = 'localhost';
$db   = 'lux'; // substitua pelo nome real do seu banco
$user = 'root';          // usuário do MySQL
$senha = '';              // senha do MySQL (em branco no XAMPP, geralmente)
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}
?>
