<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexao.php';

$dados = json_decode(file_get_contents('php://input'), true);
$acao = $dados['acao'] ?? '';

try {
    if ($acao === 'listar') {
        $consulta = $pdo->query('SELECT id, sigla, nome, carga_horaria FROM disciplinas ORDER BY nome');
        echo json_encode(['sucesso' => true, 'disciplinas' => $consulta->fetchAll(PDO::FETCH_ASSOC)]);
    } elseif ($acao === 'incluir') {
        $sigla = trim($dados['sigla'] ?? '');
        $nome = trim($dados['nome'] ?? '');
        $carga = filter_var($dados['carga_horaria'] ?? null, FILTER_VALIDATE_INT);

        if ($sigla === '' || $nome === '' || !$carga || $carga < 1) {
            http_response_code(400);
            echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha todos os campos corretamente.']);
            exit;
        }

        $sql = 'INSERT INTO disciplinas (sigla, nome, carga_horaria) VALUES (:sigla, :nome, :carga)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['sigla' => $sigla, 'nome' => $nome, 'carga' => $carga]);
        echo json_encode(['sucesso' => true, 'mensagem' => 'Disciplina cadastrada com sucesso!']);
    } else {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Ação inválida.']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    if ($e->getCode() === '23000') {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Essa sigla já está cadastrada.']);
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao acessar os dados.']);
    }
}
?>