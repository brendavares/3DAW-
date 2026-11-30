<?php
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

function resposta($dados, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}
function entrada() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}
$acao = $_GET['acao'] ?? '';
$dados = entrada();

try {
    switch ($acao) {
    case 'quartos':
        resposta($pdo->query("SELECT q.*, (SELECT COUNT(*) FROM cama c WHERE c.id_quarto=q.id_quarto) AS camas_cadastradas FROM quarto q ORDER BY q.nome")->fetchAll(PDO::FETCH_ASSOC));

    case 'salvar_quarto':
        $id = $dados['id_quarto'] ?? null;
        $nome = trim($dados['nome'] ?? '');
        $quantidade = (int)($dados['quantidade_camas'] ?? 0);
        $banheiro = (int)($dados['tem_banheiro'] ?? 0);
        if (!$nome || !in_array($quantidade, [4,8,12])) resposta(['erro'=>'Informe nome e quantidade de camas (4, 8 ou 12).'],400);
        if ($id) {
            $stmt=$pdo->prepare('UPDATE quarto SET nome=?, quantidade_camas=?, tem_banheiro=? WHERE id_quarto=?');
            $stmt->execute([$nome,$quantidade,$banheiro,$id]);
        } else {
            $stmt=$pdo->prepare('INSERT INTO quarto (nome,quantidade_camas,tem_banheiro) VALUES (?,?,?)');
            $stmt->execute([$nome,$quantidade,$banheiro]);
            $id=$pdo->lastInsertId();
            for ($i=0;$i<$quantidade;$i++) {
                $pdo->prepare("INSERT INTO cama (id_quarto,status) VALUES (?, 'disponivel')")->execute([$id]);
            }
        }
        resposta(['mensagem'=>'Quarto salvo.']);

    case 'excluir_quarto':
        $id=(int)($dados['id_quarto']??0);
        $check=$pdo->prepare('SELECT COUNT(*) FROM agendamento a JOIN cama c ON a.id_cama=c.id_cama WHERE c.id_quarto=?');
        $check->execute([$id]);
        if ($check->fetchColumn()) resposta(['erro'=>'Este quarto possui agendamentos e não pode ser excluído.'],400);
        $pdo->prepare('DELETE FROM quarto WHERE id_quarto=?')->execute([$id]);
        resposta(['mensagem'=>'Quarto excluído.']);

    case 'camas':
        $sql="SELECT c.id_cama,c.id_quarto,c.status,q.nome AS quarto,
              GROUP_CONCAT(car.descricao SEPARATOR '; ') AS caracteristicas
              FROM cama c JOIN quarto q ON q.id_quarto=c.id_quarto
              LEFT JOIN caracteristicas car ON car.id_cama=c.id_cama
              GROUP BY c.id_cama ORDER BY q.nome,c.id_cama";
        resposta($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));

    case 'salvar_cama':
        $id=(int)($dados['id_cama']??0);
        $quarto=(int)($dados['id_quarto']??0);
        $status=$dados['status']??'disponivel';
        $desc=trim($dados['caracteristicas']??'');
        if (!$quarto || !in_array($status,['disponivel','manutencao'])) resposta(['erro'=>'Dados inválidos.'],400);
        if ($id) {
            $pdo->prepare('UPDATE cama SET id_quarto=?, status=? WHERE id_cama=?')->execute([$quarto,$status,$id]);
            $pdo->prepare('DELETE FROM caracteristicas WHERE id_cama=?')->execute([$id]);
        } else {
            $pdo->prepare('INSERT INTO cama (id_quarto,status) VALUES (?,?)')->execute([$quarto,$status]);
            $id=$pdo->lastInsertId();
        }
        if ($desc) $pdo->prepare('INSERT INTO caracteristicas (id_cama,descricao) VALUES (?,?)')->execute([$id,$desc]);
        resposta(['mensagem'=>'Cama salva.']);

    case 'excluir_cama':
        $id=(int)($dados['id_cama']??0);
        $check=$pdo->prepare('SELECT COUNT(*) FROM agendamento WHERE id_cama=?');
        $check->execute([$id]);
        if ($check->fetchColumn()) resposta(['erro'=>'Esta cama possui agendamentos e não pode ser excluída.'],400);
        $pdo->prepare('DELETE FROM cama WHERE id_cama=?')->execute([$id]);
        resposta(['mensagem'=>'Cama excluída.']);

    case 'disponiveis':
        $inicio=$dados['data_inicio']??'';
        $fim=$dados['data_fim']??'';
        if (!$inicio || !$fim || $fim <= $inicio) resposta(['erro'=>'Informe um período válido.'],400);
        $stmt=$pdo->prepare("SELECT c.id_cama,q.nome AS quarto,q.tem_banheiro,c.status,
            GROUP_CONCAT(car.descricao SEPARATOR '; ') AS caracteristicas
            FROM cama c JOIN quarto q ON q.id_quarto=c.id_quarto
            LEFT JOIN caracteristicas car ON car.id_cama=c.id_cama
            WHERE c.status='disponivel' AND NOT EXISTS (
                SELECT 1 FROM agendamento a WHERE a.id_cama=c.id_cama
                AND a.data_inicio < ? AND a.data_fim > ?
            ) GROUP BY c.id_cama ORDER BY q.nome,c.id_cama");
        $stmt->execute([$fim,$inicio]);
        resposta($stmt->fetchAll(PDO::FETCH_ASSOC));

    case 'agendamentos':
        $sql="SELECT a.*,cl.nome AS cliente,cl.email,c.id_cama,q.nome AS quarto
              FROM agendamento a JOIN cliente cl ON cl.id_cliente=a.id_cliente
              JOIN cama c ON c.id_cama=a.id_cama JOIN quarto q ON q.id_quarto=c.id_quarto
              ORDER BY a.data_inicio DESC";
        resposta($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));

    case 'reservar':
        $cliente=trim($dados['nome']??'');
        $email=trim($dados['email']??'');
        $cama=(int)($dados['id_cama']??0);
        $inicio=$dados['data_inicio']??'';
        $fim=$dados['data_fim']??'';
        if (!$cliente || !filter_var($email,FILTER_VALIDATE_EMAIL) || !$cama || !$inicio || !$fim || $fim <= $inicio)
            resposta(['erro'=>'Confira os dados e o período da reserva.'],400);
        $pdo->beginTransaction();
        $ocupado=$pdo->prepare("SELECT COUNT(*) FROM agendamento WHERE id_cama=? AND data_inicio < ? AND data_fim > ?");
        $ocupado->execute([$cama,$fim,$inicio]);
        $status=$pdo->prepare("SELECT status FROM cama WHERE id_cama=?");
        $status->execute([$cama]);
        if ($ocupado->fetchColumn() || $status->fetchColumn()!=='disponivel') {
            $pdo->rollBack(); resposta(['erro'=>'Esta cama não está disponível nesse período.'],400);
        }
        $pdo->prepare('INSERT INTO cliente (nome,email) VALUES (?,?)')->execute([$cliente,$email]);
        $idCliente=$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO agendamento (id_cliente,id_cama,data_inicio,data_fim) VALUES (?,?,?,?)')->execute([$idCliente,$cama,$inicio,$fim]);
        $idAgendamento=$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO pagamento (id_agendamento,valor,status) VALUES (?,0,'pendente')")->execute([$idAgendamento]);
        $pdo->commit();
        resposta(['mensagem'=>'Agendamento realizado! (Pagamento demonstrativo pendente)','id_agendamento'=>$idAgendamento]);

    default:
        resposta(['erro'=>'Ação não encontrada.'],404);
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    resposta(['erro'=>'Erro no banco de dados. Verifique os dados e tente novamente.'],500);
}