const form = document.getElementById('formDisciplina');
const mensagem = document.getElementById('mensagem');
const lista = document.getElementById('listaDisciplinas');

async function enviar(acao, dados = {}) {
  const resposta = await fetch('api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ acao, ...dados })
  });
  return resposta.json();
}

async function carregarDisciplinas() {
  try {
    const resultado = await enviar('listar');
    if (!resultado.sucesso) throw new Error('Não foi possível carregar a lista.');
    if (resultado.disciplinas.length === 0) {
      lista.textContent = 'Nenhuma disciplina cadastrada ainda.';
      return;
    }
    const tabela = document.createElement('table');
    tabela.innerHTML = '<thead><tr><th>Sigla</th><th>Nome</th><th>Carga horária</th></tr></thead>';
    const corpo = document.createElement('tbody');
    resultado.disciplinas.forEach(d => {
      const linha = document.createElement('tr');
      [d.sigla, d.nome, `${d.carga_horaria} horas`].forEach(valor => {
        const celula = document.createElement('td');
        celula.textContent = valor;
        linha.appendChild(celula);
      });
      corpo.appendChild(linha);
    });
    tabela.appendChild(corpo);
    lista.replaceChildren(tabela);
  } catch (erro) {
    lista.textContent = 'Erro ao carregar disciplinas. Verifique o servidor e o banco de dados.';
  }
}

form.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  mensagem.textContent = '';
  const dados = {
    sigla: document.getElementById('sigla').value.trim(),
    nome: document.getElementById('nome').value.trim(),
    carga_horaria: document.getElementById('carga_horaria').value
  };
  try {
    const resultado = await enviar('incluir', dados);
    mensagem.textContent = resultado.mensagem;
    mensagem.className = resultado.sucesso ? 'sucesso' : 'erro';
    if (resultado.sucesso) {
      form.reset();
      await carregarDisciplinas();
    }
  } catch (erro) {
    mensagem.textContent = 'Não foi possível enviar os dados.';
    mensagem.className = 'erro';
  }
});

carregarDisciplinas();