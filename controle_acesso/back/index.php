
<?php

require_once __DIR__ . '/config.php';

$rota = trim($_GET['rota'] ?? '', '/');

$metodo = $_SERVER['REQUEST_METHOD'];

function responder($dados, $status = 200) {
    http_response_code($status);

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

if ($rota === 'teste' && $metodo === 'GET') {
    responder([
        'mensagem' => 'Back-end respondendo com sucesso!'
    ]);
}

if ($rota === 'dashboard' && $metodo === 'GET') {

    $entradas = (int) $pdo->query("
        SELECT COUNT(*)
        FROM acessos
        WHERE tipo = 'ENTRADA'
        AND DATE(data_hora) = CURDATE()
    ")->fetchColumn();

    $saidas = (int) $pdo->query("
        SELECT COUNT(*)
        FROM acessos
        WHERE tipo = 'SAIDA'
        AND DATE(data_hora) = CURDATE()
    ")->fetchColumn();

    $dentro = (int) $pdo->query("
        SELECT COALESCE(
            SUM(
                CASE
                    WHEN tipo = 'ENTRADA' THEN 1
                    ELSE -1
                END
            ),
            0
        )
        FROM acessos
    ")->fetchColumn();

    $total = $entradas + $saidas;

    $sql = "
        SELECT
            p.nome,
            p.categoria,
            a.tipo,
            a.data_hora
        FROM acessos a
        INNER JOIN pessoas p
        ON p.id_pessoa = a.id_pessoa
        ORDER BY a.data_hora DESC
        LIMIT 12
    ";

    responder([
        'entradas_hoje' => $entradas,
        'saidas_hoje' => $saidas,
        'pessoas_dentro' => max(0, $dentro),
        'movimentacoes_hoje' => $total,
        'ultimos_acessos' => $pdo->query($sql)->fetchAll()
    ]);
}

if ($rota === 'pessoas' && $metodo === 'GET') {

    $sql = "
        SELECT
            id_pessoa,
            nome,
            categoria,
            cpf
        FROM pessoas
        ORDER BY nome
    ";

    responder($pdo->query($sql)->fetchAll());
}

if ($rota === 'acessos' && $metodo === 'GET') {

    $sql = "
        SELECT
            a.id_acesso,
            p.nome,
            p.categoria,
            a.tipo,
            a.data_hora
        FROM acessos a
        INNER JOIN pessoas p
        ON p.id_pessoa = a.id_pessoa
        ORDER BY a.data_hora DESC
        LIMIT 100
    ";

    responder($pdo->query($sql)->fetchAll());
}

if ($rota === 'acessos/registrar' && $metodo === 'POST') {

    $dados = json_decode(
        file_get_contents('php://input'),
        true
    );

    $id = filter_var(
        $dados['id_pessoa'] ?? null,
        FILTER_VALIDATE_INT
    );

    $tipo = strtoupper(
        trim($dados['tipo'] ?? '')
    );

    if (
        !$id ||
        !in_array($tipo, ['ENTRADA', 'SAIDA'], true)
    ) {
        responder([
            'erro' => 'Informe um ID válido e o tipo ENTRADA ou SAIDA.'
        ], 400);
    }

    $consulta = $pdo->prepare("
        SELECT id_pessoa
        FROM pessoas
        WHERE id_pessoa = ?
    ");

    $consulta->execute([$id]);

    if (!$consulta->fetch()) {
        responder([
            'erro' => 'Pessoa não encontrada.'
        ], 404);
    }

    $inserir = $pdo->prepare("
        INSERT INTO acessos (id_pessoa, tipo)
        VALUES (?, ?)
    ");

    $inserir->execute([$id, $tipo]);

    responder([
        'mensagem' => 'Acesso registrado com sucesso!',
        'id_acesso' => $pdo->lastInsertId()
    ], 201);
}

responder([
    'erro' => 'Rota não encontrada.'
], 404);
