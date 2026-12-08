<?php
//configuracoes de acesso ao banco
$host = 'localhost'; //end. do servidor
$db = 'albergue'; //nome do banco
$user = 'root'; // usuário do banco
$password = ''; //senha do banco

//tenta fazer a conexão com o banco
try {
    //cria a conexão usando pdo (ferramenta de conexao e comunicacao
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $password);
    //define que os erros de conexão serão tratados como exceções
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
//caso ocorra algum erro
} catch (PDOException $e) {
    //erro interno do servidor
    http_response_code(500);
    //decreta o formato da resposta como json
    header('Content-Type: application/json; charset=utf-8');
    //mensagem informando que não foi possível conectar
    echo json_encode(['erro' => 'Não foi possível conectar ao banco, tente novamente!.']);
    //encerra a execução do código
    exit;
}
