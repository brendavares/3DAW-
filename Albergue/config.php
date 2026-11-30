<?php
$host = 'localhost';
$db = 'albergue';
$user = 'root';
$password = ''; // ajuste para a senha do seu MySQL

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['erro' => 'Não foi possível conectar ao banco. Confira config.php.']);
    exit;
}
