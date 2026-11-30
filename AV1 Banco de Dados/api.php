<?php
header("Content-Type: application/json; charset=UTF-8");
require "conexao.php";
function responder($sucesso, $dados = null, $mensagem = "") {
    echo json_encode(["sucesso"=>$sucesso, "dados"=>$dados, "mensagem"=>$mensagem], JSON_UNESCAPED_UNICODE);
    exit;
}
$entrada = json_decode(file_get_contents("php://input"), true);
if (!is_array($entrada)) $entrada = $_POST;
$acao = $entrada["acao"] ?? "";
try {
 switch ($acao) {
  case "listarPerguntas":
    $perguntas = $pdo->query("SELECT * FROM perguntas ORDER BY id")->fetchAll();
    foreach ($perguntas as &$p) {
      $stmt=$pdo->prepare("SELECT texto AS resposta, correta FROM respostas WHERE pergunta_id=? ORDER BY id");
      $stmt->execute([$p["id"]]); $p["respostas"]=$stmt->fetchAll();
      foreach($p["respostas"] as &$r) $r["correta"]=(bool)$r["correta"];
    }
    responder(true,$perguntas);
  case "buscarPergunta":
    $stmt=$pdo->prepare("SELECT * FROM perguntas WHERE id=?"); $stmt->execute([$entrada["id"]??0]); $p=$stmt->fetch();
    if(!$p) responder(false,null,"Pergunta não encontrada.");
    $stmt=$pdo->prepare("SELECT texto AS resposta, correta FROM respostas WHERE pergunta_id=? ORDER BY id"); $stmt->execute([$p["id"]]); $p["respostas"]=$stmt->fetchAll();
    foreach($p["respostas"] as &$r) $r["correta"]=(bool)$r["correta"];
    responder(true,$p);
  case "criarPergunta": case "alterarPergunta":
    $id=$entrada["id"]??null; $texto=trim($entrada["pergunta"]??""); $tipo=$entrada["tipo"]??""; $rs=$entrada["respostas"]??[];
    if($texto==="" || !in_array($tipo,["multipla","discursiva"]) || !is_array($rs) || count($rs)<1) responder(false,null,"Preencha a pergunta e as respostas.");
    if($tipo==="multipla" && count($rs)!==3) responder(false,null,"A pergunta de múltipla escolha precisa ter três respostas.");
    $corretas=0; foreach($rs as $r){ if(trim($r["texto"]??"")==="") responder(false,null,"Todas as respostas precisam ser preenchidas."); if(!empty($r["correta"])) $corretas++; }
    if($corretas!==1) responder(false,null,"Marque exatamente uma resposta correta.");
    $pdo->beginTransaction();
    if($acao==="criarPergunta"){
      $stmt=$pdo->prepare("INSERT INTO perguntas (pergunta,tipo) VALUES (?,?)"); $stmt->execute([$texto,$tipo]); $id=$pdo->lastInsertId();
    } else {
      $stmt=$pdo->prepare("UPDATE perguntas SET pergunta=?, tipo=? WHERE id=?"); $stmt->execute([$texto,$tipo,$id]);
      if($stmt->rowCount()===0){$check=$pdo->prepare("SELECT id FROM perguntas WHERE id=?");$check->execute([$id]);if(!$check->fetch()){$pdo->rollBack();responder(false,null,"Pergunta não encontrada.");}}
      $stmt=$pdo->prepare("DELETE FROM respostas WHERE pergunta_id=?"); $stmt->execute([$id]);
    }
    $stmt=$pdo->prepare("INSERT INTO respostas (pergunta_id,texto,correta) VALUES (?,?,?)");
    foreach($rs as $r) $stmt->execute([$id,trim($r["texto"]),!empty($r["correta"])?1:0]);
    $pdo->commit(); responder(true,["id"=>$id],$acao==="criarPergunta"?"Pergunta cadastrada!":"Pergunta alterada!");
  case "excluirPergunta":
    $stmt=$pdo->prepare("DELETE FROM perguntas WHERE id=?");$stmt->execute([$entrada["id"]??0]); responder(true,null,"Pergunta e respostas excluídas!");
  case "listarUsuarios": responder(true,$pdo->query("SELECT * FROM usuarios ORDER BY id")->fetchAll());
  case "criarUsuario": case "alterarUsuario":
    $nome=trim($entrada["nome"]??"");$email=trim($entrada["email"]??"");
    if($nome==="" || !filter_var($email,FILTER_VALIDATE_EMAIL)) responder(false,null,"Informe nome e e-mail válido.");
    if($acao==="criarUsuario"){$stmt=$pdo->prepare("INSERT INTO usuarios (nome,email) VALUES (?,?)");$stmt->execute([$nome,$email]);$id=$pdo->lastInsertId();}
    else {$id=$entrada["id"]??0;$stmt=$pdo->prepare("UPDATE usuarios SET nome=?,email=? WHERE id=?");$stmt->execute([$nome,$email,$id]);if($stmt->rowCount()===0){$check=$pdo->prepare("SELECT id FROM usuarios WHERE id=?");$check->execute([$id]);if(!$check->fetch())responder(false,null,"Usuário não encontrado.");}}
    responder(true,["id"=>$id],$acao==="criarUsuario"?"Usuário cadastrado!":"Usuário alterado!");
  case "excluirUsuario": $stmt=$pdo->prepare("DELETE FROM usuarios WHERE id=?");$stmt->execute([$entrada["id"]??0]);responder(true,null,"Usuário excluído!");
  default: responder(false,null,"Ação inválida.");
 }
} catch (Exception $e) { if($pdo->inTransaction()) $pdo->rollBack(); responder(false,null,"Não foi possível realizar a operação. Confira os dados e o banco de dados."); }
?>