<?php
// Agendamentos: lista com filtros (RF 04, RF 13), cadastro (RF 02), alteração e exclusão (RF 05).
require_once __DIR__ . '/lib_agenda.php';

$db = bancoOuSair('Agendamentos');

$erro = null;
$avisos = [];
$valores = null;
$acao = $_POST['acao'] ?? '';

if ($acao === 'salvar') {
    $id = (int) ($_POST['id_agendamento'] ?? 0);
    $valores = [
        'id_agendamento' => $id,
        'nome_arquivo'   => ouNull($_POST['nome_arquivo'] ?? ''),
        'observacao'     => ouNull($_POST['observacao'] ?? ''),
        'status'         => $_POST['status'] ?? 'Pendente',
        'data_hora'      => str_replace('T', ' ', $_POST['data_hora'] ?? ''),
        'aluno_id'       => (int) ($_POST['aluno_id'] ?? 0),
        'monitor_id'     => (int) ($_POST['monitor_id'] ?? 0),
        'impressora_id'  => (int) ($_POST['impressora_id'] ?? 0),
        'professor_id'   => ouNull($_POST['professor_id'] ?? ''),
        'projeto_id'     => ouNull($_POST['projeto_id'] ?? ''),
    ];
    try {
        if (!in_array($valores['status'], STATUS_AGENDAMENTO, true)) {
            throw new InvalidArgumentException('Status inválido.');
        }
        if (strlen($valores['data_hora']) === 16) {
            $valores['data_hora'] .= ':00';
        }
        $antes = $id ? linha($db, 'SELECT * FROM agendamento WHERE id_agendamento = ?', [$id]) : null;
        if ($id && !$antes) {
            throw new InvalidArgumentException("Agendamento #$id não existe.");
        }

        // Confere a disponibilidade quando o horário, o monitor ou a impressora mudam
        // (agendamentos cancelados não ocupam horário).
        $mudouHorario = !$antes
            || $antes['data_hora'] !== $valores['data_hora']
            || (int) $antes['monitor_id'] !== $valores['monitor_id']
            || (int) $antes['impressora_id'] !== $valores['impressora_id'];
        if ($mudouHorario && $valores['status'] !== 'Cancelado' && empty($_POST['ignorar_disponibilidade'])) {
            if (!$antes && strtotime($valores['data_hora']) < time()) {
                throw new InvalidArgumentException('Escolha uma data e hora no futuro.');
            }
            $avisos = validarHorario($db, $valores['data_hora'], $valores['monitor_id'], $valores['impressora_id'], $id);
            if ($avisos) {
                throw new InvalidArgumentException('O horário escolhido não está disponível.');
            }
        }

        $dados = [$valores['nome_arquivo'], $valores['observacao'], $valores['status'], $valores['data_hora'],
            $valores['aluno_id'], $valores['monitor_id'], $valores['impressora_id'], $valores['professor_id'], $valores['projeto_id']];

        if ($id) {
            executar($db, 'UPDATE agendamento SET nome_arquivo = ?, observacao = ?, status = ?, data_hora = ?,
                aluno_id = ?, monitor_id = ?, impressora_id = ?, professor_id = ?, projeto_id = ?
                WHERE id_agendamento = ?', [...$dados, $id]);

            // RF 05: o aluno é avisado das alterações (mensagem registrada no agendamento).
            $mudancas = [];
            if ($antes['status'] !== $valores['status']) {
                $mudancas[] = "status: {$antes['status']} → {$valores['status']}";
            }
            if ($antes['data_hora'] !== $valores['data_hora']) {
                $mudancas[] = 'horário: ' . dataBr($antes['data_hora']) . ' → ' . dataBr($valores['data_hora']);
            }
            if ((int) $antes['impressora_id'] !== $valores['impressora_id']) {
                $mudancas[] = 'impressora alterada';
            }
            if ((int) $antes['monitor_id'] !== $valores['monitor_id']) {
                $mudancas[] = 'monitor alterado';
            }
            if ($mudancas) {
                registrarMensagem($db, $id, $valores['monitor_id'],
                    'Agendamento alterado - ' . nomeCurto($valores['nome_arquivo']),
                    'Seu agendamento de ' . ($valores['nome_arquivo'] ?? 'impressão') . ' foi alterado (' . implode('; ', $mudancas) . ').');
            }
            redirecionar("agendamento.php?id=$id", "Agendamento #$id atualizado." . ($mudancas ? ' O aluno foi notificado.' : ''));
        } else {
            executar($db, 'INSERT INTO agendamento (nome_arquivo, observacao, status, data_hora,
                aluno_id, monitor_id, impressora_id, professor_id, projeto_id, data_criacao)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$dados, date('Y-m-d H:i:s')]);
            $id = $db->insert_id;
            redirecionar("agendamento.php?id=$id", "Agendamento #$id criado.");
        }
    } catch (Throwable $e) {
        $erro = erroAmigavel($e);
    }
} elseif ($acao === 'excluir') {
    $id = (int) $_POST['id_agendamento'];
    try {
        // As FKs são ON DELETE NO ACTION: apaga primeiro os registros dependentes.
        $db->begin_transaction();
        executar($db, 'DELETE FROM mensagem WHERE agendamento_id = ?', [$id]);
        executar($db, 'DELETE FROM registro_impressao WHERE agendamento_id = ?', [$id]);
        executar($db, 'DELETE FROM agendamento WHERE id_agendamento = ?', [$id]);
        $db->commit();
        redirecionar('agendamentos.php', "Agendamento #$id excluído (com suas mensagens e registros de impressão).");
    } catch (Throwable $e) {
        $db->rollback();
        redirecionar('agendamentos.php', erroAmigavel($e), 'erro');
    }
}

// Formulário: edição (?editar=ID) ou novo (?novo=1, aceita monitor_id e data_hora vindos da página Horários)
if ($valores === null && isset($_GET['editar'])) {
    $valores = linha($db, 'SELECT * FROM agendamento WHERE id_agendamento = ?', [(int) $_GET['editar']]);
} elseif ($valores === null && isset($_GET['novo'])) {
    $valores = [
        'id_agendamento' => 0, 'status' => 'Pendente',
        'monitor_id' => $_GET['monitor_id'] ?? '',
        'data_hora' => $_GET['data_hora'] ?? '',
        'aluno_id' => $_GET['aluno'] ?? '',
    ];
}

cabecalho('Agendamentos');

if ($erro) {
    aviso($erro, 'erro');
}
if ($avisos) {
    echo '<div class="aviso erro"><ul>';
    foreach ($avisos as $a) {
        echo '<li>' . e($a) . '</li>';
    }
    echo '</ul><a href="horarios.php">Ver horários livres</a></div>';
}

if ($valores !== null) {
    $alunos = opcoes($db, 'SELECT aluno.id_aluno, CONCAT(usuario.nome, " — ", aluno.matricula, " (", aluno.nivel_exp, ")")
        FROM aluno INNER JOIN usuario ON usuario.id_usuario = aluno.usuario_id ORDER BY usuario.nome');
    $monitores = opcoes($db, 'SELECT monitor.id_monitor, CONCAT(usuario.nome, IF(monitor.ativo = "Sim", "", " (inativo)"))
        FROM monitor INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id ORDER BY monitor.ativo = "Sim" DESC, usuario.nome');
    $impressoras = opcoes($db, 'SELECT id_impressora, CONCAT(marca, " ", modelo, IF(status = "Disponível", "", CONCAT(" — ", status)))
        FROM impressora ORDER BY status = "Disponível" DESC, marca, modelo');
    $professores = opcoes($db, 'SELECT professor.id_professor, CONCAT(usuario.nome, " — ", curso.nome)
        FROM professor INNER JOIN usuario ON usuario.id_usuario = professor.usuario_id
        INNER JOIN curso ON curso.id_curso = professor.curso_id ORDER BY usuario.nome');
    $projetos = opcoes($db, 'SELECT projeto.id_projeto, CONCAT(projeto.nome, " (", usuario.nome, ")")
        FROM projeto INNER JOIN professor ON professor.id_professor = projeto.professor_id
        INNER JOIN usuario ON usuario.id_usuario = professor.usuario_id ORDER BY projeto.nome');
    $novo = empty($valores['id_agendamento']);
    ?>
    <h2><?= $novo ? 'Novo agendamento' : 'Editar agendamento #' . e($valores['id_agendamento']) ?></h2>
    <form method="post" action="agendamentos.php" class="formulario">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id_agendamento" value="<?= e($valores['id_agendamento']) ?>">

        <label>Aluno <?= campoSelect('aluno_id', $alunos, $valores['aluno_id'] ?? '') ?></label>
        <label>Arquivo (.stl) <input name="nome_arquivo" maxlength="45" value="<?= e($valores['nome_arquivo'] ?? '') ?>">
            <small>Opcional, caso a peça ainda não tenha sido modelada.</small></label>
        <label>Observações <input name="observacao" maxlength="45" value="<?= e($valores['observacao'] ?? '') ?>"></label>
        <label>Projeto <?= campoSelect('projeto_id', $projetos, $valores['projeto_id'] ?? '', true) ?></label>
        <label>Professor orientador <?= campoSelect('professor_id', $professores, $valores['professor_id'] ?? '', true) ?></label>
        <label>Monitor <?= campoSelect('monitor_id', $monitores, $valores['monitor_id'] ?? '') ?></label>
        <label>Data e hora <input type="datetime-local" name="data_hora" required step="60"
            value="<?= e(str_replace(' ', 'T', substr($valores['data_hora'] ?? '', 0, 16))) ?>">
            <small><a href="horarios.php" target="_blank">Ver horários livres</a> · atendimento de <?= DURACAO_ATENDIMENTO ?> min</small></label>
        <label>Impressora <?= campoSelect('impressora_id', $impressoras, $valores['impressora_id'] ?? '') ?></label>
        <label>Status <?= campoSelect('status', array_combine(STATUS_AGENDAMENTO, STATUS_AGENDAMENTO), $valores['status'] ?? 'Pendente') ?></label>
        <?php if ($avisos): ?>
            <label class="largo check"><input type="checkbox" name="ignorar_disponibilidade" value="1">
                Salvar mesmo assim (ignorar a disponibilidade)</label>
        <?php endif; ?>

        <div class="botoes">
            <button type="submit">Salvar</button>
            <a href="<?= $novo ? 'agendamentos.php' : 'agendamento.php?id=' . e($valores['id_agendamento']) ?>" class="botao secundario">Cancelar</a>
        </div>
    </form>
    <?php
}

// ---------------------------------------------------------------------
// Lista com filtros
// ---------------------------------------------------------------------
$f = [
    'status'  => $_GET['status'] ?? '',
    'aluno'   => $_GET['aluno'] ?? '',
    'monitor' => $_GET['monitor'] ?? '',
    'de'      => $_GET['de'] ?? '',
    'ate'     => $_GET['ate'] ?? '',
];
$where = [];
$params = [];
if (in_array($f['status'], STATUS_AGENDAMENTO, true)) {
    $where[] = 'agendamento.status = ?';
    $params[] = $f['status'];
}
if ($f['aluno'] !== '') {
    $where[] = 'agendamento.aluno_id = ?';
    $params[] = (int) $f['aluno'];
}
if ($f['monitor'] !== '') {
    $where[] = 'agendamento.monitor_id = ?';
    $params[] = (int) $f['monitor'];
}
if ($f['de'] !== '') {
    $where[] = 'agendamento.data_hora >= ?';
    $params[] = $f['de'] . ' 00:00:00';
}
if ($f['ate'] !== '') {
    $where[] = 'agendamento.data_hora <= ?';
    $params[] = $f['ate'] . ' 23:59:59';
}

$linhas = linhas($db, "SELECT
        agendamento.id_agendamento, agendamento.data_hora, agendamento.status, agendamento.nome_arquivo,
        usuario_aluno.nome AS aluno, usuario_monitor.nome AS monitor,
        CONCAT(impressora.marca, ' ', impressora.modelo) AS impressora, projeto.nome AS projeto,
        (SELECT COUNT(*) FROM mensagem WHERE mensagem.agendamento_id = agendamento.id_agendamento) AS mensagens
    FROM agendamento
        INNER JOIN aluno ON aluno.id_aluno = agendamento.aluno_id
        INNER JOIN usuario AS usuario_aluno ON usuario_aluno.id_usuario = aluno.usuario_id
        INNER JOIN monitor ON monitor.id_monitor = agendamento.monitor_id
        INNER JOIN usuario AS usuario_monitor ON usuario_monitor.id_usuario = monitor.usuario_id
        INNER JOIN impressora ON impressora.id_impressora = agendamento.impressora_id
        LEFT JOIN projeto ON projeto.id_projeto = agendamento.projeto_id
    " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
    ORDER BY agendamento.data_hora', $params);

$listaAlunos = opcoes($db, 'SELECT aluno.id_aluno, usuario.nome FROM aluno INNER JOIN usuario ON usuario.id_usuario = aluno.usuario_id ORDER BY usuario.nome');
$listaMonitores = opcoes($db, 'SELECT monitor.id_monitor, usuario.nome FROM monitor INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id ORDER BY usuario.nome');
?>
<div class="barra">
    <h2>Todos os agendamentos</h2>
    <a class="botao" href="?novo=1">+ Novo agendamento</a>
</div>
<form method="get" class="filtros">
    <label>Status <?= campoSelect('status', array_combine(STATUS_AGENDAMENTO, STATUS_AGENDAMENTO), $f['status'], true) ?></label>
    <label>Aluno <?= campoSelect('aluno', $listaAlunos, $f['aluno'], true) ?></label>
    <label>Monitor <?= campoSelect('monitor', $listaMonitores, $f['monitor'], true) ?></label>
    <label>De <input type="date" name="de" value="<?= e($f['de']) ?>"></label>
    <label>Até <input type="date" name="ate" value="<?= e($f['ate']) ?>"></label>
    <button type="submit">Filtrar</button>
    <a href="agendamentos.php">Limpar</a>
</form>
<div class="rolagem">
<table>
    <thead><tr><th>#</th><th>Data/hora</th><th>Status</th><th>Arquivo</th><th>Aluno</th><th>Monitor</th><th>Impressora</th><th>Projeto</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($linhas as $l): ?>
        <tr>
            <td><?= e($l['id_agendamento']) ?></td>
            <td><?= e(dataBr($l['data_hora'])) ?></td>
            <td><?= seloStatus($l['status']) ?></td>
            <td><a href="agendamento.php?id=<?= e($l['id_agendamento']) ?>"><?= e($l['nome_arquivo'] ?? '(sem arquivo)') ?></a></td>
            <td><?= e($l['aluno']) ?></td>
            <td><?= e($l['monitor']) ?></td>
            <td><?= e($l['impressora']) ?></td>
            <td><?= e($l['projeto']) ?></td>
            <td class="acoes">
                <a href="agendamento.php?id=<?= e($l['id_agendamento']) ?>">Abrir<?= $l['mensagens'] ? ' (' . e($l['mensagens']) . ' msg)' : '' ?></a>
                <a href="?editar=<?= e($l['id_agendamento']) ?>">Editar</a>
                <form method="post" onsubmit="return confirm('Excluir o agendamento #<?= e($l['id_agendamento']) ?>?');">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id_agendamento" value="<?= e($l['id_agendamento']) ?>">
                    <button type="submit" class="link perigo">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$linhas): ?>
        <tr><td colspan="9" class="vazio">Nenhum agendamento.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
<p class="contagem"><?= count($linhas) ?> agendamento(s)</p>
<?php rodape();
