<?php
// Detalhe de um agendamento: dados, mudança rápida de status (RF 05),
// mensagens ao aluno (RF 06) e registro da impressão (RF 07).
require_once __DIR__ . '/lib_agenda.php';

$db = bancoOuSair('Agendamento');
$id = (int) ($_GET['id'] ?? 0);
$url = "agendamento.php?id=$id";

$ag = linha($db, "SELECT agendamento.*,
        usuario_aluno.nome AS aluno, usuario_aluno.email AS aluno_email, aluno.matricula, aluno.nivel_exp,
        usuario_monitor.nome AS monitor, monitor.telefone AS monitor_telefone,
        CONCAT(impressora.marca, ' ', impressora.modelo) AS impressora, impressora.status AS impressora_status,
        usuario_professor.nome AS professor, curso.nome AS curso,
        projeto.nome AS projeto, projeto.descricao AS projeto_descricao
    FROM agendamento
        INNER JOIN aluno ON aluno.id_aluno = agendamento.aluno_id
        INNER JOIN usuario AS usuario_aluno ON usuario_aluno.id_usuario = aluno.usuario_id
        INNER JOIN monitor ON monitor.id_monitor = agendamento.monitor_id
        INNER JOIN usuario AS usuario_monitor ON usuario_monitor.id_usuario = monitor.usuario_id
        INNER JOIN impressora ON impressora.id_impressora = agendamento.impressora_id
        LEFT JOIN professor ON professor.id_professor = agendamento.professor_id
        LEFT JOIN usuario AS usuario_professor ON usuario_professor.id_usuario = professor.usuario_id
        LEFT JOIN curso ON curso.id_curso = professor.curso_id
        LEFT JOIN projeto ON projeto.id_projeto = agendamento.projeto_id
    WHERE agendamento.id_agendamento = ?", [$id]);

if (!$ag) {
    redirecionar('agendamentos.php', "Agendamento #$id não encontrado.", 'erro');
}

$erro = null;
$acao = $_POST['acao'] ?? '';
$arquivo = nomeCurto($ag['nome_arquivo']);

try {
    if ($acao === 'status') {
        $novo = $_POST['status'] ?? '';
        if (!in_array($novo, STATUS_AGENDAMENTO, true)) {
            throw new InvalidArgumentException('Status inválido.');
        }
        executar($db, 'UPDATE agendamento SET status = ? WHERE id_agendamento = ?', [$novo, $id]);
        $textos = [
            'Aprovado'  => ["Agendamento aprovado - $arquivo", "Seu agendamento de {$ag['nome_arquivo']} para " . dataBr($ag['data_hora']) . ' foi aprovado. Compareça no horário marcado.'],
            'Cancelado' => ["Agendamento cancelado - $arquivo", "O agendamento de {$ag['nome_arquivo']} foi cancelado. Caso precise, envie uma nova solicitação."],
            'Pendente'  => ["Agendamento em análise - $arquivo", "O agendamento de {$ag['nome_arquivo']} voltou para análise."],
            'Concluido' => ["Impressao concluida - $arquivo", "A impressão de {$ag['nome_arquivo']} foi concluída e está disponível para retirada."],
        ];
        registrarMensagem($db, $id, (int) $ag['monitor_id'], ...$textos[$novo]);
        redirecionar($url, "Status alterado para $novo. O aluno foi notificado.");
    } elseif ($acao === 'mensagem') {
        $assunto = trim($_POST['assunto'] ?? '');
        $texto = trim($_POST['texto'] ?? '');
        if ($assunto === '' || $texto === '') {
            throw new InvalidArgumentException('Preencha o assunto e o texto da mensagem.');
        }
        if (mb_strlen($assunto) > 45 || mb_strlen($texto) > 300) {
            throw new InvalidArgumentException('O assunto aceita até 45 caracteres e o texto até 300.');
        }
        registrarMensagem($db, $id, (int) ($_POST['monitor_id'] ?: $ag['monitor_id']), $assunto, $texto);
        redirecionar("$url#mensagens", 'Mensagem registrada.');
    } elseif ($acao === 'registrar') {
        $sucesso = ($_POST['resultado'] ?? '') === 'Sucesso';
        $massa = (float) str_replace(',', '.', $_POST['material_massa_g'] ?? '');
        $tempo = (float) str_replace(',', '.', $_POST['tempo_min'] ?? '');
        if ($massa < 0 || $tempo < 0) {
            throw new InvalidArgumentException('Massa e tempo não podem ser negativos.');
        }
        $db->begin_transaction();
        executar($db, 'INSERT INTO registro_impressao (data, material_massa_g, tempo_min, agendamento_id, material_id)
            VALUES (?, ?, ?, ?, ?)', [$_POST['data'] ?: date('Y-m-d'), $massa, $tempo, $id, (int) $_POST['material_id']]);
        executar($db, 'UPDATE agendamento SET status = ? WHERE id_agendamento = ?', [$sucesso ? 'Concluido' : 'Cancelado', $id]);
        $motivo = trim($_POST['motivo'] ?? '');
        if ($sucesso) {
            registrarMensagem($db, $id, (int) $ag['monitor_id'], "Impressao concluida - $arquivo",
                "A peça {$ag['nome_arquivo']} foi impressa ({$massa} g, {$tempo} min) e está disponível para retirada.");
        } else {
            registrarMensagem($db, $id, (int) $ag['monitor_id'], "Falha na impressao - $arquivo",
                "A impressão de {$ag['nome_arquivo']} falhou" . ($motivo ? ": $motivo" : '') . '. Entre em contato para reagendar.');
        }
        $db->commit();
        redirecionar("$url#registro", 'Impressão registrada como ' . ($sucesso ? 'sucesso (Concluido).' : 'falha (Cancelado).'));
    } elseif ($acao === 'excluir_registro') {
        executar($db, 'DELETE FROM registro_impressao WHERE id_registro_impressao = ? AND agendamento_id = ?',
            [(int) $_POST['id_registro'], $id]);
        redirecionar("$url#registro", 'Registro de impressão excluído.');
    } elseif ($acao === 'excluir_mensagem') {
        executar($db, 'DELETE FROM mensagem WHERE id_mensagem = ? AND agendamento_id = ?', [(int) $_POST['id_mensagem'], $id]);
        redirecionar("$url#mensagens", 'Mensagem excluída.');
    }
} catch (Throwable $e) {
    try { $db->rollback(); } catch (Throwable $ignorado) {}
    $erro = erroAmigavel($e);
}

$mensagens = linhas($db, 'SELECT mensagem.*, usuario.nome AS monitor FROM mensagem
    INNER JOIN monitor ON monitor.id_monitor = mensagem.monitor_id
    INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
    WHERE mensagem.agendamento_id = ? ORDER BY mensagem.data_envio DESC', [$id]);
$registros = linhas($db, 'SELECT registro_impressao.*, material.tipo, material.cor FROM registro_impressao
    INNER JOIN material ON material.id_material = registro_impressao.material_id
    WHERE registro_impressao.agendamento_id = ? ORDER BY registro_impressao.data', [$id]);
$materiais = opcoes($db, 'SELECT id_material, CONCAT(tipo, " ", cor, " (estoque: ", quantidade_estoque, ")") FROM material ORDER BY tipo, cor');
$monitores = [];
foreach (linhas($db, "SELECT monitor.id_monitor, usuario.nome FROM monitor
    INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
    WHERE monitor.ativo = 'Sim' OR monitor.id_monitor = ? ORDER BY usuario.nome", [$ag['monitor_id']]) as $m) {
    $monitores[$m['id_monitor']] = $m['nome'];
}
cabecalho('Agendamento #' . $id);

if ($erro) {
    aviso($erro, 'erro');
}
?>
<div class="barra">
    <div class="grupo">
        <?= seloStatus($ag['status']) ?>
        <strong><?= e($ag['nome_arquivo'] ?? '(sem arquivo)') ?></strong>
    </div>
    <div class="grupo">
        <a class="botao secundario" href="agendamentos.php">← Voltar</a>
        <a class="botao" href="agendamentos.php?editar=<?= $id ?>">Editar</a>
    </div>
</div>

<div class="ficha">
    <dl>
        <dt>Data e hora</dt><dd><?= e(diaSemana($ag['data_hora']) . ', ' . dataBr($ag['data_hora'])) ?></dd>
        <dt>Solicitado em</dt><dd><?= e(dataBr($ag['data_criacao'])) ?></dd>
        <dt>Observações</dt><dd><?= e($ag['observacao'] ?? '—') ?></dd>
        <dt>Impressora</dt><dd><?= e($ag['impressora']) ?> <small>(<?= e($ag['impressora_status']) ?>)</small></dd>
    </dl>
    <dl>
        <dt>Aluno</dt><dd><?= e($ag['aluno']) ?> <small><?= e($ag['aluno_email']) ?></small></dd>
        <dt>Matrícula / experiência</dt><dd><?= e($ag['matricula'] . ' · ' . $ag['nivel_exp']) ?></dd>
        <dt>Monitor</dt><dd><?= e($ag['monitor']) ?> <small><?= e($ag['monitor_telefone']) ?></small></dd>
        <dt>Professor orientador</dt><dd><?= e($ag['professor'] ? $ag['professor'] . ' (' . $ag['curso'] . ')' : '—') ?></dd>
        <dt>Projeto</dt><dd><?= e($ag['projeto'] ? $ag['projeto'] . ' — ' . $ag['projeto_descricao'] : '—') ?></dd>
    </dl>
</div>

<form method="post" action="<?= e($url) ?>" class="acoes-status">
    <input type="hidden" name="acao" value="status">
    Alterar status:
    <?php foreach (STATUS_AGENDAMENTO as $s): if ($s === $ag['status']) continue; ?>
        <button type="submit" name="status" value="<?= e($s) ?>" class="<?= $s === 'Cancelado' ? 'perigo' : 'secundario' ?>"><?= e($s) ?></button>
    <?php endforeach; ?>
    <small>Cada alteração gera uma mensagem para o aluno.</small>
</form>

<h2 id="registro">Registro da impressão</h2>
<?php if ($registros): ?>
<div class="rolagem">
<table>
    <thead><tr><th>Data</th><th>Material</th><th>Massa (g)</th><th>Tempo (min)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($registros as $r): ?>
        <tr>
            <td><?= e(dataBr($r['data'], false)) ?></td>
            <td><?= e($r['tipo'] . ' ' . $r['cor']) ?></td>
            <td><?= e($r['material_massa_g']) ?></td>
            <td><?= e($r['tempo_min']) ?></td>
            <td class="acoes">
                <form method="post" action="<?= e($url) ?>" onsubmit="return confirm('Excluir este registro?');">
                    <input type="hidden" name="acao" value="excluir_registro">
                    <input type="hidden" name="id_registro" value="<?= e($r['id_registro_impressao']) ?>">
                    <button type="submit" class="link perigo">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<details<?= $registros ? '' : ' open' ?>>
    <summary><?= $registros ? 'Registrar outra impressão' : 'Registrar a impressão realizada' ?></summary>
    <form method="post" action="<?= e($url) ?>" class="formulario">
        <input type="hidden" name="acao" value="registrar">
        <label>Data <input type="date" name="data" required value="<?= e(substr($ag['data_hora'], 0, 10)) ?>"></label>
        <label>Material <?= campoSelect('material_id', $materiais, '') ?></label>
        <label>Material usado (g) <input type="number" name="material_massa_g" step="0.1" min="0" required></label>
        <label>Tempo de impressão (min) <input type="number" name="tempo_min" step="1" min="0" required></label>
        <label>Resultado <?= campoSelect('resultado', ['Sucesso' => 'Sucesso → status Concluido', 'Falha' => 'Falha → status Cancelado'], 'Sucesso') ?></label>
        <label>Motivo da falha <input name="motivo" maxlength="150" placeholder="Ex.: bico entupido"><small>Só se houve falha; vai na mensagem ao aluno.</small></label>
        <div class="botoes"><button type="submit">Registrar</button></div>
    </form>
</details>

<h2 id="mensagens">Mensagens ao aluno</h2>
<p class="dica">As mensagens ficam registradas no sistema (tabela <code>mensagem</code>). O envio por e-mail para
<?= e($ag['aluno_email']) ?> não está configurado nesta versão.</p>
<?php foreach ($mensagens as $m): ?>
    <div class="mensagem">
        <div class="cab">
            <strong><?= e($m['assunto']) ?></strong>
            <small><?= e(dataBr($m['data_envio'])) ?> · <?= e($m['monitor']) ?></small>
            <form method="post" action="<?= e($url) ?>" onsubmit="return confirm('Excluir esta mensagem?');">
                <input type="hidden" name="acao" value="excluir_mensagem">
                <input type="hidden" name="id_mensagem" value="<?= e($m['id_mensagem']) ?>">
                <button type="submit" class="link perigo">Excluir</button>
            </form>
        </div>
        <p><?= e($m['texto']) ?></p>
    </div>
<?php endforeach; ?>
<?php if (!$mensagens): ?><p class="vazio">Nenhuma mensagem.</p><?php endif; ?>

<details>
    <summary>Nova mensagem</summary>
    <form method="post" action="<?= e($url) ?>" class="formulario">
        <input type="hidden" name="acao" value="mensagem">
        <label>Assunto <input name="assunto" maxlength="45" required></label>
        <label>Enviada por <?= campoSelect('monitor_id', $monitores, $ag['monitor_id']) ?></label>
        <label class="largo">Texto <textarea name="texto" rows="3" maxlength="300" required></textarea></label>
        <div class="botoes"><button type="submit">Enviar</button></div>
    </form>
</details>
<?php rodape();
