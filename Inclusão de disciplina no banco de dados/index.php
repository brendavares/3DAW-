<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro de Disciplinas</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="container">
    <h1>Cadastro de Disciplinas</h1>
    <p>Preencha os dados para cadastrar uma disciplina.</p>

    <form id="formDisciplina">
      <label for="sigla">Sigla</label>
      <input type="text" id="sigla" name="sigla" maxlength="20" placeholder="Ex.: FPR" required>

      <label for="nome">Nome da disciplina</label>
      <input type="text" id="nome" name="nome" maxlength="120" placeholder="Ex.: Fundamentos de Programação" required>

      <label for="carga_horaria">Carga horária (horas)</label>
      <input type="number" id="carga_horaria" name="carga_horaria" min="1" max="9999" placeholder="Ex.: 60" required>

      <button type="submit">Cadastrar disciplina</button>
    </form>
    <p id="mensagem" role="status"></p>

    <section>
      <h2>Disciplinas cadastradas</h2>
      <div id="listaDisciplinas">Carregando...</div>
    </section>
  </main>
  <script src="app.js"></script>
</body>
</html>