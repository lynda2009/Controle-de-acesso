
const API = '../back/index.php?rota=';

async function carregarPainel() {
    try {
        const resposta = await fetch(API + 'dashboard');
        const dados = await resposta.json();

        if (!resposta.ok || dados.erro) {
            throw new Error('Erro ao carregar painel');
        }

        document.getElementById('entradas').textContent =
            dados.entradas_hoje;

        document.getElementById('saidas').textContent =
            dados.saidas_hoje;

        document.getElementById('dentro').textContent =
            dados.pessoas_dentro;

        document.getElementById('total').textContent =
            dados.movimentacoes_hoje;

        document.getElementById('dataAtual').textContent =
            new Date().toLocaleDateString('pt-BR');

        const tbody = document.getElementById('listaAcessos');

        tbody.innerHTML = '';

        if (dados.ultimos_acessos.length === 0) {
            tbody.innerHTML =
                '<tr><td colspan="4">Nenhum acesso registrado.</td></tr>';
            return;
        }

        dados.ultimos_acessos.forEach(acesso => {
            const tr = document.createElement('tr');

            const movimento =
                acesso.tipo === 'ENTRADA' ? 'Entrada' : 'Saída';

            const data = new Date(
                acesso.data_hora.replace(' ', 'T')
            ).toLocaleString('pt-BR');

            tr.innerHTML = `
                <td>${escapar(acesso.nome)}</td>
                <td>${escapar(acesso.categoria)}</td>
                <td>
                    <span class="tag tag-${acesso.tipo.toLowerCase()}">
                        ${movimento}
                    </span>
                </td>
                <td>${data}</td>
            `;

            tbody.appendChild(tr);
        });

    } catch (erro) {
        document.getElementById('listaAcessos').innerHTML =
            '<tr><td colspan="4">Erro ao conectar ao backend.</td></tr>';
    }
}

function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, caractere => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[caractere]));
}

document.getElementById('formAcesso').addEventListener(
    'submit',
    async evento => {
        evento.preventDefault();

        const mensagem = document.getElementById('mensagem');

        try {
            const resposta = await fetch(API + 'acessos/registrar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    id_pessoa: Number(
                        document.getElementById('idPessoa').value
                    ),
                    tipo: document.getElementById('tipoAcesso').value
                })
            });

            const dados = await resposta.json();

            mensagem.textContent =
                dados.mensagem || dados.erro;

            if (resposta.ok) {
                evento.target.reset();
                carregarPainel();
            }

        } catch (erro) {
            mensagem.textContent =
                'Não foi possível comunicar com o servidor PHP.';
        }
    }
);

carregarPainel();

setInterval(carregarPainel, 15000);
