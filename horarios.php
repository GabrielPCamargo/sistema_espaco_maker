<?php
require_once __DIR__ . '/lib_agenda.php';

$db = bancoOuSair('Horários');

$inicio = $_GET['inicio'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicio) || !strtotime($inicio)) {
    $inicio = date('Y-m-d');
}
$monitorFiltro = ($_GET['monitor'] ?? '') !== '' ? (int) $_GET['monitor'] : null;
$agora = time();

$monitores = opcoes($db, "SELECT monitor.id_monitor, usuario.nome FROM monitor
    INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
    WHERE monitor.ativo = 'Sim' ORDER BY usuario.nome");

cabecalho('Horários de atendimento');

$semanaAnterior = date('Y-m-d', strtotime("$inicio -7 days"));
$proximaSemana = date('Y-m-d', strtotime("$inicio +7 days"));
$qsMonitor = $monitorFiltro ? '&monitor=' . $monitorFiltro : '';
?>
<p class="dica">Vagas de <?= DURACAO_ATENDIMENTO ?> minutos calculadas a partir da grade semanal de cada monitor ativo,
descontando as exceções (provas, viagens...) e os agendamentos já marcados. Clique numa vaga livre para agendar.</p>

<div class="barra">
    <div class="grupo">
        <a class="botao secundario" href="?inicio=<?= e($semanaAnterior . $qsMonitor) ?>">← 7 dias</a>
        <a class="botao secundario" href="?inicio=<?= e(date('Y-m-d') . $qsMonitor) ?>">Hoje</a>
        <a class="botao secundario" href="?inicio=<?= e($proximaSemana . $qsMonitor) ?>">7 dias →</a>
    </div>
    <form method="get" class="grupo">
        <input type="date" name="inicio" value="<?= e($inicio) ?>">
        <?= campoSelect('monitor', $monitores, $monitorFiltro, true) ?>
        <button type="submit">Ver</button>
    </form>
</div>

<div class="dias">
<?php for ($d = 0; $d < 7; $d++):
    $data = date('Y-m-d', strtotime("$inicio +$d days"));
    $vagas = vagasDoDia($db, $data, $monitorFiltro);
    ?>
    <div class="dia<?= $data === date('Y-m-d') ? ' hoje' : '' ?>">
        <h3><?= e(diaSemana($data)) ?> <small><?= e(dataBr($data, false)) ?></small></h3>
        <?php if (!$vagas): ?>
            <p class="vazio">Sem atendimento.</p>
        <?php endif; ?>
        <?php foreach ($vagas as $idMonitor => $m): ?>
            <div class="monitor-dia">
                <strong><?= e($m['nome']) ?></strong>
                <?php if ($m['excecoes']): ?>
                    <small class="excecao">Exceção: <?= e(implode(', ', array_map(fn($x) => emHora($x[0]) . '–' . emHora($x[1]), $m['excecoes']))) ?></small>
                <?php endif; ?>
                <div class="vagas">
                <?php foreach ($m['vagas'] as $v):
                    $hora = emHora($v['ini']);
                    $passado = strtotime("$data $hora") < $agora;
                    if ($v['agendamento']):
                        $a = $v['agendamento']; ?>
                        <a class="vaga ocupada" href="agendamento.php?id=<?= e($a['id_agendamento']) ?>"
                           title="#<?= e($a['id_agendamento'] . ' · ' . $a['aluno'] . ' · ' . $a['nome_arquivo'] . ' (' . $a['status'] . ')') ?>"><?= e($hora) ?></a>
                    <?php elseif ($passado): ?>
                        <span class="vaga passada"><?= e($hora) ?></span>
                    <?php else: ?>
                        <a class="vaga livre" title="Agendar com <?= e($m['nome']) ?>"
                           href="agendamentos.php?novo=1&monitor_id=<?= $idMonitor ?>&data_hora=<?= e($data . 'T' . $hora) ?>"><?= e($hora) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!$m['vagas']): ?><small class="vazio">Indisponível (exceção).</small><?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endfor; ?>
</div>
<p class="legenda"><span class="vaga livre">livre</span> <span class="vaga ocupada">ocupada</span> <span class="vaga passada">já passou</span></p>

<?php
// Grade semanal (RF 03)
$grade = linhas($db, "SELECT horario_disponivel.id_horario_disponivel, horario_disponivel.dia_semana,
        horario_disponivel.hora_inicio, horario_disponivel.hora_final, usuario.nome, monitor.ativo
    FROM horario_disponivel
    INNER JOIN monitor ON monitor.id_monitor = horario_disponivel.monitor_id
    INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
    ORDER BY horario_disponivel.hora_inicio, usuario.nome");
$porDia = [];
foreach ($grade as $g) {
    $porDia[$g['dia_semana']][] = $g;
}
?>
<div class="barra"><h2>Grade semanal</h2><a class="botao" href="cadastros.php?e=horario_disponivel&novo=1">+ Novo horário</a></div>
<div class="rolagem">
<table class="grade">
    <thead><tr><?php foreach (DIAS_SEMANA as $dia): ?><th><?= e($dia) ?></th><?php endforeach; ?></tr></thead>
    <tbody><tr>
    <?php foreach (DIAS_SEMANA as $dia): ?>
        <td>
        <?php foreach ($porDia[$dia] ?? [] as $g): ?>
            <a class="bloco<?= $g['ativo'] === 'Sim' ? '' : ' inativo' ?>" href="cadastros.php?e=horario_disponivel&editar=<?= e($g['id_horario_disponivel']) ?>">
                <?= e(substr($g['hora_inicio'], 0, 5) . '–' . substr($g['hora_final'], 0, 5)) ?><br><small><?= e($g['nome']) ?><?= $g['ativo'] === 'Sim' ? '' : ' (inativo)' ?></small>
            </a>
        <?php endforeach; ?>
        </td>
    <?php endforeach; ?>
    </tr></tbody>
</table>
</div>

<?php
// Exceções (RF 08)
$excecoes = linhas($db, "SELECT horario_excecao.id_horario_excecao, horario_excecao.dia, horario_excecao.hora_inicio,
        horario_excecao.hora_final, usuario.nome
    FROM horario_excecao
    INNER JOIN monitor ON monitor.id_monitor = horario_excecao.monitor_id
    INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
    WHERE horario_excecao.dia >= ?
    ORDER BY horario_excecao.dia, horario_excecao.hora_inicio", [date('Y-m-d')]);
?>
<div class="barra"><h2>Próximas exceções</h2><a class="botao" href="cadastros.php?e=horario_excecao&novo=1">+ Nova exceção</a></div>
<div class="rolagem">
<table>
    <thead><tr><th>Dia</th><th>Monitor</th><th>Indisponível</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($excecoes as $x): ?>
        <tr>
            <td><?= e(diaSemana($x['dia']) . ', ' . dataBr($x['dia'], false)) ?></td>
            <td><?= e($x['nome']) ?></td>
            <td><?= e(substr($x['hora_inicio'], 0, 5) . '–' . substr($x['hora_final'], 0, 5)) ?></td>
            <td><a href="cadastros.php?e=horario_excecao&editar=<?= e($x['id_horario_excecao']) ?>">Editar</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$excecoes): ?><tr><td colspan="4" class="vazio">Nenhuma exceção futura.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<p><a href="cadastros.php?e=horario_excecao">Ver todas as exceções</a></p>
<?php rodape();
