<?php
//faz com que as respostas do sistema sejam enviadas no formato json
header('Content-Type: application/json; charset=utf-8');
//add o arquivo responsável pela conexão com o banco
require 'config.php';
//responsável por enviar as respostas do sistema
function resposta($dados, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE); //convete os dados para json
    exit; //encerra a funcao
}
//responsável por receber os dados enviados pelo sistema
function entrada() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}
//identifica qual ação foi solicitada pela página
$acao = $_GET['acao'] ?? '';
//recebe os dados enviados pelo js
$dados = entrada();
try {
    //verifica qual o que deve ser executado
    switch ($acao) {
    //listar quartos
    case 'quartos':
        //procura os quartos e a quantidade de camas cadastradas em cada um
        resposta($pdo->query("SELECT q.*, (SELECT COUNT(*) FROM cama c WHERE c.id_quarto=q.id_quarto) AS camas_cadastradas FROM quarto q ORDER BY q.nome")->fetchAll(PDO::FETCH_ASSOC));
   
        //cadastrar ou editar quarto
    case 'salvar_quarto':
        //recebe os dados cadastrados do quarto
        $id = $dados['id_quarto'] ?? null;
        $nome = trim($dados['nome'] ?? '');
        $quantidade = (int)($dados['quantidade_camas'] ?? 0);
        $banheiro = (int)($dados['tem_banheiro'] ?? 0);
        //validacao de nome e quantidade de camas
        if (!$nome || !in_array($quantidade, [4,8,12])) resposta(['erro'=>'Informe nome e quantidade de camas (4, 8 ou 12).'],400);
        //se já existir um id, apenas atualiza o quarto
        if ($id) {
            $stmt=$pdo->prepare('UPDATE quarto SET nome=?, quantidade_camas=?, tem_banheiro=? WHERE id_quarto=?');
            $stmt->execute([$nome,$quantidade,$banheiro,$id]);
        //caso nao exista, cadastra um novo quarto
        } else {
            $stmt=$pdo->prepare('INSERT INTO quarto (nome,quantidade_camas,tem_banheiro) VALUES (?,?,?)');
            $stmt->execute([$nome,$quantidade,$banheiro]);
            $id=$pdo->lastInsertId();
            //cadastraa as camas do quarto
            for ($i=0;$i<$quantidade;$i++) {
                $pdo->prepare("INSERT INTO cama (id_quarto,status) VALUES (?, 'disponivel')")->execute([$id]);
            }
        }
        resposta(['mensagem'=>'Quarto salvo.']); // :)
        
    //excluir quarto
    case 'excluir_quarto':
        $id=(int)($dados['id_quarto']??0);
        //confere se existem agendamentos vinculados a alguma cama
        $check=$pdo->prepare('SELECT COUNT(*) FROM agendamento a JOIN cama c ON a.id_cama=c.id_cama WHERE c.id_quarto=?');
        $check->execute([$id]);
        //nao permite a exclusão caso tenham agendamentos
        if ($check->fetchColumn()) resposta(['erro'=>'Este quarto possui agendamentos e não pode ser excluído.'],400);
        //exclui o quarto
        $pdo->prepare('DELETE FROM quarto WHERE id_quarto=?')->execute([$id]);
        resposta(['mensagem'=>'Quarto excluído com sucesso.']);
        
    //listar camas
    case 'camas':
        //procura as camas, seus respectivod quartos e suas características
        $sql="SELECT c.id_cama,c.id_quarto,c.status,q.nome AS quarto,
              GROUP_CONCAT(car.descricao SEPARATOR '; ') AS caracteristicas
              FROM cama c JOIN quarto q ON q.id_quarto=c.id_quarto
              LEFT JOIN caracteristicas car ON car.id_cama=c.id_cama
              GROUP BY c.id_cama ORDER BY q.nome,c.id_cama";
        resposta($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
        
    //cadastrar ou editar cama
    case 'salvar_cama':
        //recebe as infos da cama
        $id=(int)($dados['id_cama']??0);
        $quarto=(int)($dados['id_quarto']??0);
        $status=$dados['status']??'disponivel';
        $desc=trim($dados['caracteristicas']??'');
        //analisa se o quarto e o status foram informados corretamente
        if (!$quarto || !in_array($status,['disponivel','manutencao'])) resposta(['erro'=>'Dados inválidos.'],400);
        //se a cama já existir, atualiza suas infos
        if ($id) {
            $pdo->prepare('UPDATE cama SET id_quarto=?, status=? WHERE id_cama=?')->execute([$quarto,$status,$id]);
            //remove as características antigas
            $pdo->prepare('DELETE FROM caracteristicas WHERE id_cama=?')->execute([$id]);
        //caso a cama nao exista, cadastra uma nova
        } else {
            $pdo->prepare('INSERT INTO cama (id_quarto,status) VALUES (?,?)')->execute([$quarto,$status]);
            $id=$pdo->lastInsertId();
        }
        //cadastra a característica informada
        if ($desc) $pdo->prepare('INSERT INTO caracteristicas (id_cama,descricao) VALUES (?,?)')->execute([$id,$desc]);
        resposta(['mensagem'=>'Cama salva.']);
        
    //exluir cama
    case 'excluir_cama':
        $id=(int)($dados['id_cama']??0);
        //verifica se a cama possui agendamentos
        $check=$pdo->prepare('SELECT COUNT(*) FROM agendamento WHERE id_cama=?');
        $check->execute([$id]);
        //bloqueia a exclusão caso tenham agendamentos
        if ($check->fetchColumn()) resposta(['erro'=>'Esta cama possui agendamentos e não pode ser excluída.'],400);
        //exclui a cama
        $pdo->prepare('DELETE FROM cama WHERE id_cama=?')->execute([$id]);
        resposta(['mensagem'=>'Cama excluída.']);
        
    //consultar camas disponiveis
    case 'disponiveis':
        //recebe as datas do período desejado 
        $inicio=$dados['data_inicio']??'';
        $fim=$dados['data_fim']??'';
        //validacao do período informado
        if (!$inicio || !$fim || $fim <= $inicio) resposta(['erro'=>'Informe um período válido.'],400);
        //procura as camas disponíveis no período informado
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
        
    //listar agendamento
    case 'agendamentos':
        //busca os agendamentos junto com os dados dos clientes, camas e quartos
        $sql="SELECT a.*,cl.nome AS cliente,cl.email,c.id_cama,q.nome AS quarto
              FROM agendamento a JOIN cliente cl ON cl.id_cliente=a.id_cliente
              JOIN cama c ON c.id_cama=a.id_cama JOIN quarto q ON q.id_quarto=c.id_quarto
              ORDER BY a.data_inicio DESC";
        resposta($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
        
    //realizar reserva
    case 'reservar':
        //recebe os dados do cliente e da reserva
        $cliente=trim($dados['nome']??'');
        $email=trim($dados['email']??'');
        $cama=(int)($dados['id_cama']??0);
        $inicio=$dados['data_inicio']??'';
        $fim=$dados['data_fim']??'';
        //valida todos os dados e o período
        if (!$cliente || !filter_var($email,FILTER_VALIDATE_EMAIL) || !$cama || !$inicio || !$fim || $fim <= $inicio)
            resposta(['erro'=>'Confira os dados e o período da reserva.'],400);
        //da inicio a transação no banco de dados
        $pdo->beginTransaction();
        //confere se já existe outro agendamento para a mesma cama no período indicado
        $ocupado=$pdo->prepare("SELECT COUNT(*) FROM agendamento WHERE id_cama=? AND data_inicio < ? AND data_fim > ?");
        $ocupado->execute([$cama,$fim,$inicio]);
        //verifica se a cama está disponível
        $status=$pdo->prepare("SELECT status FROM cama WHERE id_cama=?");
        $status->execute([$cama]);
        //impede a reserva se a cama estiver ocupada ou em manutenção
        if ($ocupado->fetchColumn() || $status->fetchColumn()!=='disponivel') {
            $pdo->rollBack(); //cancela a transação
            resposta(['erro'=>'Esta cama não está disponível nesse período.'],400);
        }
        
        //cadastro do cliente
        $pdo->prepare('INSERT INTO cliente (nome,email) VALUES (?,?)')->execute([$cliente,$email]);
        $idCliente=$pdo->lastInsertId();
        //cadastra o agendamento vinculado ao cliente e a cama
        $pdo->prepare('INSERT INTO agendamento (id_cliente,id_cama,data_inicio,data_fim) VALUES (?,?,?,?)')->execute([$idCliente,$cama,$inicio,$fim]);
        $idAgendamento=$pdo->lastInsertId();
        //gera um pagamento ficticio com valor zerado e status pendente
        $pdo->prepare("INSERT INTO pagamento (id_agendamento,valor,status) VALUES (?,0,'pendente')")->execute([$idAgendamento]);
        //confirma a transação
        $pdo->commit();
        resposta(['mensagem'=>'Agendamento realizado! (Pagamento pendente)','id_agendamento'=>$idAgendamento]);
        
    //caso seja solicitado alguma acao que nao existe no sistema
    default:
        //retorna um erro informando que a ação não foi encontrada
        resposta(['erro'=>'Ação não encontrada.'],404);
    }
//"captura" possíveis erros relacionados ao banco de dados
} catch (PDOException $e) {
    //cancela a transação caso ela ainda esteja aberta
    if ($pdo->inTransaction()) $pdo->rollBack();
    //retorna uma mensagem de erro
    resposta(['erro'=>'Erro no banco de dados. Verifique os dados e tente novamente.'],500);
}
