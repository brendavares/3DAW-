//define o arquivo responsável pelas operações do sistema
const api = 'api.php';

//funcao que alterna entre a tela do cliente e a tela do adm
function mostrar(id) {
    //o "escondido" serve p ocultar elementos da pag (adm fica escondido p cliente e vice versa)
    document.getElementById('cliente').classList.toggle('escondido', id !== 'cliente');
    document.getElementById('admin').classList.toggle('escondido', id !== 'admin');
    //se a tela do administrador for aberta, carrega os dados dela
    if (id === 'admin') {
        carregarAdmin();
    }
}
//responsável por enviar e receber dados da api
async function chamada(acao, dados = null) {
    //define o método da requisição (GET para consultas e POST para envio de dados)
    const op = {
        method: dados ? 'POST' : 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    };
    //converte os dados para json quando houver informações para enviar
    if (dados) {
        op.body = JSON.stringify(dados);
    }
    //faz a requisição para o PHP informando qual ação será executada
    const r = await fetch(`${api}?acao=${acao}`, op);
    //transforma a resposta recebida para json
    const j = await r.json();
    //confere se ocorreu algum erro na requisição
    if (!r.ok) {
        throw new Error(j.erro || 'Erro');
    }
    return j;
}
//funcao que exibe mensagens de erro
function erro(e) {
    alert(e.message);
}

//consultar camas disponiveis 
async function buscar() {
    try {
        //obtem as datas informadas pelo cliente
        const inicio = document.getElementById('inicio').value;
        const fim = document.getElementById('fim').value;
        //solicita à api as camas disponíveis no período
        const lista = await chamada('disponiveis', {
            data_inicio: inicio,
            data_fim: fim
        });
        //mostra as camas encontradas na tela
        document.getElementById('resultado').innerHTML = lista.length
            ? lista.map(c => `
                <article>
                    <b>Cama ${c.id_cama} - Quarto ${c.quarto}</b>
                    <p>Banheiro: ${c.tem_banheiro == 1 ? 'Sim' : 'Não'}</p>
                    <p>${c.caracteristicas || 'Sem características cadastradas'}</p>
                    <button onclick="escolher(${c.id_cama})">Selecionar cama</button>
                </article>
            `).join('')
            : 'Nenhuma cama disponível para esse período.';
    } catch (e) {
        erro(e);
    }
}
//guarda o id da cama escolhida pelo cliente
function escolher(id) {
    document.getElementById('idCama').value = id;
}

//realizar reservas
async function reservar(e) {
    //impede que o formulário recarregue a página
    e.preventDefault();
    try {
        //envia os dados do cliente e da reserva para a API
        const r = await chamada('reservar', {
            nome: document.getElementById('nome').value,
            email: document.getElementById('email').value,
            id_cama: document.getElementById('idCama').value,
            data_inicio: document.getElementById('inicio').value,
            data_fim: document.getElementById('fim').value
        });
        //mostra a confirmação e o núm do agendamento
        alert(r.mensagem + ' Número: ' + r.id_agendamento);
        //att a lista de camas disponíveis
        buscar();
    } catch (e) {
        erro(e);
    }
}

//carregar dados do adm
async function carregarAdmin() {
    try {
        //procura os quartos cadastrados
        const quartos = await chamada('quartos');
        //mostra os quartos na tela do adm
        document.getElementById('listaQuartos').innerHTML = quartos.map(q => `
            <article>
                <b>${q.nome}</b> — ${q.quantidade_camas} camas
                — Banheiro: ${q.tem_banheiro == 1 ? 'Sim' : 'Não'}
                — cadastradas: ${q.camas_cadastradas}
                <button onclick="editarQuarto(${q.id_quarto},'${q.nome}',${q.quantidade_camas},${q.tem_banheiro})">Editar</button>
                <button onclick="excluirQuarto(${q.id_quarto})">Excluir</button>
            </article>
        `).join('');
        //preenche a lista de seleção de quartos p associar as camas aos quartos
        document.getElementById('quartoCama').innerHTML = quartos.map(q => `
            <option value="${q.id_quarto}">${q.nome}</option>
        `).join('');
        //procura as camas cadastradas
        const camas = await chamada('camas');
        //exibe as camas na tela do adm
        document.getElementById('listaCamas').innerHTML = camas.map(c => `
            <article>
                <b>Cama ${c.id_cama}</b> — Quarto ${c.quarto}
                — ${c.status} — ${c.caracteristicas || 'Sem descrição'}
                <button onclick="editarCama(${c.id_cama},${c.id_quarto},'${c.status}',${JSON.stringify(c.caracteristicas || '')})">Editar</button>
                <button onclick="excluirCama(${c.id_cama})">Excluir</button>
            </article>
        `).join('');
        //busca os agendamentos realizados
        const ag = await chamada('agendamentos');
        //exibe os agendamentos na tela
        document.getElementById('listaAgendamentos').innerHTML = ag.length
            ? ag.map(a => `
                <article>
                    Reserva ${a.id_agendamento} — ${a.cliente} (${a.email})
                    — cama ${a.id_cama}, quarto ${a.quarto}
                    — ${a.data_inicio} até ${a.data_fim}
                </article>
            `).join('')
            : 'Nenhum agendamento.';
    } catch (e) {
        erro(e);
    }
}

//cadastrar ou editar quarto
async function salvarQuarto(e) {
    //impede que o formulário recarregue a página
    e.preventDefault();
    try {
        //envia os dados do quarto para a api
        await chamada('salvar_quarto', {
            id_quarto: document.getElementById('idQuarto').value || null,
            nome: document.getElementById('nomeQuarto').value,
            quantidade_camas: document.getElementById('quantidade').value,
            tem_banheiro: document.getElementById('banheiro').value
        });
        //limpa o formulário e atualiza a lista de quartos
        limparQuarto();
        carregarAdmin();
    } catch (e) {
        erro(e);
    }
}
//preenche o form com os dados do quarto eecolhido para edição
function editarQuarto(id, nome, qtd, ban) {
    document.getElementById('idQuarto').value = id;
    document.getElementById('nomeQuarto').value = nome;
    document.getElementById('quantidade').value = qtd;
    document.getElementById('banheiro').value = ban;
}
//limpa os campos do form de quartos
function limparQuarto() {
    document.getElementById('formQuarto').reset();
    document.getElementById('idQuarto').value = '';
}

//excluir quarto
async function excluirQuarto(id) {
    //solicita uma confirmação antes de excluir
    if (confirm('Deseja mesmo excluir este quarto?')) {
        try {
            //envia o id do quarto para a api realizar a exclusão
            await chamada('excluir_quarto', {
                id_quarto: id
            });
            //att a lista de quartos
            carregarAdmin();
        } catch (e) {
            erro(e);
        }
    }
}

//cadastrar ou editar cama
async function salvarCama(e) {
    //impede que o formulário recarregue a página
    e.preventDefault();
    try {
        //manda os dados da cama para a api
        await chamada('salvar_cama', {
            id_cama: document.getElementById('idCamaAdm').value || null,
            id_quarto: document.getElementById('quartoCama').value,
            status: document.getElementById('statusCama').value,
            caracteristicas: document.getElementById('descCama').value
        });
        //limpa o formulário e atualiza as infos
        limparCama();
        carregarAdmin();
    } catch (e) {
        erro(e);
    }
}
//preenche o form com os dados da cama escolhida para edição
function editarCama(id, quarto, status, desc) {
    document.getElementById('idCamaAdm').value = id;
    document.getElementById('quartoCama').value = quarto;
    document.getElementById('statusCama').value = status;
    document.getElementById('descCama').value = desc;
}
//limpa os campos do form de camas
function limparCama() {
    document.getElementById('idCamaAdm').value = '';
    document.getElementById('descCama').value = '';
}

//excluir cama
async function excluirCama(id) {
    //confirmação antes de excluir
    if (confirm('Deseja mesmo excluir esta cama?')) {
        try {
            //manda o id da cama para a api realizar a exclusão
            await chamada('excluir_cama', {
                id_cama: id
            });
            //att a lista de camas
            carregarAdmin();
        } catch (e) {
            erro(e);
        }
    }
}
