
const api = 'api.php';

function mostrar(id) {
    document.getElementById('cliente').classList.toggle('escondido', id !== 'cliente');
    document.getElementById('admin').classList.toggle('escondido', id !== 'admin');

    if (id === 'admin') {
        carregarAdmin();
    }
}

async function chamada(acao, dados = null) {
    const op = {
        method: dados ? 'POST' : 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    };

    if (dados) {
        op.body = JSON.stringify(dados);
    }

    const r = await fetch(`${api}?acao=${acao}`, op);
    const j = await r.json();

    if (!r.ok) {
        throw new Error(j.erro || 'Erro');
    }

    return j;
}

function erro(e) {
    alert(e.message);
}

// Buscar camas disponíveis
async function buscar() {
    try {
        const inicio = document.getElementById('inicio').value;
        const fim = document.getElementById('fim').value;

        const lista = await chamada('disponiveis', {
            data_inicio: inicio,
            data_fim: fim
        });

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

// Selecionar cama
function escolher(id) {
    document.getElementById('idCama').value = id;
}

// Realizar reserva
async function reservar(e) {
    e.preventDefault();

    try {
        const r = await chamada('reservar', {
            nome: document.getElementById('nome').value,
            email: document.getElementById('email').value,
            id_cama: document.getElementById('idCama').value,
            data_inicio: document.getElementById('inicio').value,
            data_fim: document.getElementById('fim').value
        });

        alert(r.mensagem + ' Número: ' + r.id_agendamento);
        buscar();

    } catch (e) {
        erro(e);
    }
}

// Carregar dados do administrador
async function carregarAdmin() {
    try {
        const quartos = await chamada('quartos');

        document.getElementById('listaQuartos').innerHTML = quartos.map(q => `
            <article>
                <b>${q.nome}</b> — ${q.quantidade_camas} camas
                — Banheiro: ${q.tem_banheiro == 1 ? 'Sim' : 'Não'}
                — cadastradas: ${q.camas_cadastradas}

                <button onclick="editarQuarto(${q.id_quarto},'${q.nome}',${q.quantidade_camas},${q.tem_banheiro})">Editar</button>
                <button onclick="excluirQuarto(${q.id_quarto})">Excluir</button>
            </article>
        `).join('');

        document.getElementById('quartoCama').innerHTML = quartos.map(q => `
            <option value="${q.id_quarto}">${q.nome}</option>
        `).join('');

        const camas = await chamada('camas');

        document.getElementById('listaCamas').innerHTML = camas.map(c => `
            <article>
                <b>Cama ${c.id_cama}</b> — Quarto ${c.quarto}
                — ${c.status} — ${c.caracteristicas || 'Sem descrição'}

                <button onclick="editarCama(${c.id_cama},${c.id_quarto},'${c.status}',${JSON.stringify(c.caracteristicas || '')})">Editar</button>
                <button onclick="excluirCama(${c.id_cama})">Excluir</button>
            </article>
        `).join('');

        const ag = await chamada('agendamentos');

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

// Salvar quarto
async function salvarQuarto(e) {
    e.preventDefault();

    try {
        await chamada('salvar_quarto', {
            id_quarto: document.getElementById('idQuarto').value || null,
            nome: document.getElementById('nomeQuarto').value,
            quantidade_camas: document.getElementById('quantidade').value,
            tem_banheiro: document.getElementById('banheiro').value
        });

        limparQuarto();
        carregarAdmin();

    } catch (e) {
        erro(e);
    }
}

// Editar quarto
function editarQuarto(id, nome, qtd, ban) {
    document.getElementById('idQuarto').value = id;
    document.getElementById('nomeQuarto').value = nome;
    document.getElementById('quantidade').value = qtd;
    document.getElementById('banheiro').value = ban;
}

// Limpar formulário de quarto
function limparQuarto() {
    document.getElementById('formQuarto').reset();
    document.getElementById('idQuarto').value = '';
}

// Excluir quarto
async function excluirQuarto(id) {
    if (confirm('Excluir este quarto?')) {
        try {
            await chamada('excluir_quarto', {
                id_quarto: id
            });

            carregarAdmin();

        } catch (e) {
            erro(e);
        }
    }
}

// Salvar cama
async function salvarCama(e) {
    e.preventDefault();

    try {
        await chamada('salvar_cama', {
            id_cama: document.getElementById('idCamaAdm').value || null,
            id_quarto: document.getElementById('quartoCama').value,
            status: document.getElementById('statusCama').value,
            caracteristicas: document.getElementById('descCama').value
        });

        limparCama();
        carregarAdmin();

    } catch (e) {
        erro(e);
    }
}

// Editar cama
function editarCama(id, quarto, status, desc) {
    document.getElementById('idCamaAdm').value = id;
    document.getElementById('quartoCama').value = quarto;
    document.getElementById('statusCama').value = status;
    document.getElementById('descCama').value = desc;
}

// Limpar formulário de cama
function limparCama() {
    document.getElementById('idCamaAdm').value = '';
    document.getElementById('descCama').value = '';
}

// Excluir cama
async function excluirCama(id) {
    if (confirm('Excluir esta cama?')) {
        try {
            await chamada('excluir_cama', {
                id_cama: id
            });

            carregarAdmin();

        } catch (e) {
            erro(e);
        }
    }
}
