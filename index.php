<?php
require_once __DIR__ . '/lib_agenda.php';

$mensagem = null;
$tipoMensagem = 'ok';
$avisosSql = [];

// Instalação: apaga e recria o banco e executa, sem alterações, os comandos de
// sql/create.sql, sql/insert.sql e os CREATE VIEW de sql/queries.sql.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'instalar') {
    $comando = '';
    try {
        $srv = conectar(true);
        $srv->query('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
        $srv->query('CREATE DATABASE `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $srv->select_db(DB_NAME);

        $comandos = array_merge(
            dividirSql(file_get_contents(__DIR__ . '/sql/create.sql')),
            dividirSql(file_get_contents(__DIR__ . '/sql/insert.sql')),
            array_values(array_filter(dividirSql(file_get_contents(__DIR__ . '/sql/queries.sql')), 'ehCreateView'))
        );
        foreach ($comandos as $comando) {
            $srv->query($comando);
            if ($srv->warning_count > 0) {
                [, $semComentario] = separarComentario($comando);
                $inicio = preg_replace('/\s+/', ' ', mb_substr($semComentario, 0, 40));
                foreach ($srv->query('SHOW WARNINGS')->fetch_all(MYSQLI_ASSOC) as $w) {
                    $avisosSql[] = "{$inicio}… → {$w['Message']}";
                }
            }
        }
        $srv->close();
        $mensagem = 'Banco "' . DB_NAME . '" criado com ' . count($comandos) . ' comandos de create.sql, insert.sql e queries.sql.';
    } catch (mysqli_sql_exception $e) {
        $mensagem = 'Falha na instalação: ' . $e->getMessage() . ' — no comando: ' . mb_substr($comando, 0, 120);
        $tipoMensagem = 'erro';
    }
}

cabecalho('Início');

if ($mensagem) {
    aviso($mensagem, $tipoMensagem);
}
if ($avisosSql) {
    echo '<details class="aviso alerta"><summary>' . count($avisosSql) . ' aviso(s) do MySQL durante a instalação</summary><ul>';
    foreach ($avisosSql as $a) {
        echo '<li>' . e($a) . '</li>';
    }
    echo '</ul></details>';
}

$erro = null;
$db = tentarConectar($erro);

if (!$db) {
    aviso('Não foi possível abrir o banco "' . DB_NAME . '": ' . $erro, 'erro');
    echo '<p>Se o MySQL do XAMPP está ligado, clique abaixo para criar o banco, as tabelas, as views e inserir os dados de teste.</p>';
} else {
    $agora = date('Y-m-d H:i:s');
    $numeros = [
        ['Pendentes de aprovação', valor($db, "SELECT COUNT(*) FROM agendamento WHERE status = 'Pendente'"), 'agendamentos.php?status=Pendente'],
        ['Aprovados a realizar', valor($db, "SELECT COUNT(*) FROM agendamento WHERE status = 'Aprovado' AND data_hora >= ?", [$agora]), 'agendamentos.php?status=Aprovado'],
        ['Aprovados sem registro', valor($db, "SELECT COUNT(*) FROM agendamento WHERE status = 'Aprovado' AND data_hora < ?", [$agora]), 'agendamentos.php?status=Aprovado&ate=' . date('Y-m-d')],
        ['Impressoras disponíveis', valor($db, "SELECT CONCAT(SUM(status = 'Disponível'), ' de ', COUNT(*)) FROM impressora"), 'cadastros.php?e=impressora'],
        ['Monitores ativos', valor($db, "SELECT COUNT(*) FROM monitor WHERE ativo = 'Sim'"), 'pessoas.php?tipo=monitor'],
        ['Material usado (g)', valor($db, 'SELECT ROUND(COALESCE(SUM(material_massa_g), 0)) FROM registro_impressao'), 'relatorios.php'],
    ];
    echo '<div class="cartoes">';
    foreach ($numeros as [$rotulo, $n, $link]) {
        echo '<a class="cartao" href="' . e($link) . '"><strong>' . e($n) . '</strong><span>' . e($rotulo) . '</span></a>';
    }
    echo '</div>';

    // Vagas de hoje
    $hoje = date('Y-m-d');
    $vagas = vagasDoDia($db, $hoje);
    echo '<h2>Atendimento hoje <small>' . e(diaSemana($hoje) . ', ' . dataBr($hoje, false)) . '</small></h2>';
    if (!$vagas) {
        echo '<p class="vazio">Nenhum monitor atende hoje. <a href="horarios.php">Ver a semana</a></p>';
    } else {
        echo '<ul class="lista-simples">';
        foreach ($vagas as $m) {
            $livres = count(array_filter($m['vagas'], fn($v) => !$v['agendamento'] && strtotime($hoje . ' ' . emHora($v['ini'])) >= time()));
            $janelas = implode(', ', array_map(fn($j) => emHora($j[0]) . '–' . emHora($j[1]), $m['janelas'])) ?: 'indisponível (exceção)';
            echo '<li><strong>' . e($m['nome']) . '</strong> · ' . e($janelas) . ' · ' . $livres . ' vaga(s) livre(s)</li>';
        }
        echo '</ul><p><a href="horarios.php">Ver vagas da semana →</a></p>';
    }

    $colunas = "agendamento.id_agendamento, agendamento.data_hora, agendamento.status, agendamento.nome_arquivo,
            usuario_aluno.nome AS aluno, usuario_monitor.nome AS monitor
        FROM agendamento
        INNER JOIN aluno ON aluno.id_aluno = agendamento.aluno_id
        INNER JOIN usuario AS usuario_aluno ON usuario_aluno.id_usuario = aluno.usuario_id
        INNER JOIN monitor ON monitor.id_monitor = agendamento.monitor_id
        INNER JOIN usuario AS usuario_monitor ON usuario_monitor.id_usuario = monitor.usuario_id";
    $blocos = [
        'Aguardando aprovação' => linhas($db, "SELECT $colunas WHERE agendamento.status = 'Pendente' ORDER BY agendamento.data_hora"),
        'Próximos agendamentos' => linhas($db, "SELECT $colunas WHERE agendamento.status = 'Aprovado' AND agendamento.data_hora >= ?
            ORDER BY agendamento.data_hora LIMIT 8", [$agora]),
    ];
    foreach ($blocos as $titulo => $ags) {
        echo '<h2>' . e($titulo) . '</h2><div class="rolagem"><table><thead><tr><th>#</th><th>Data/hora</th><th>Status</th><th>Arquivo</th><th>Aluno</th><th>Monitor</th></tr></thead><tbody>';
        foreach ($ags as $a) {
            echo '<tr><td>' . e($a['id_agendamento']) . '</td><td>' . e(dataBr($a['data_hora'])) . '</td><td>' . seloStatus($a['status'])
                . '</td><td><a href="agendamento.php?id=' . e($a['id_agendamento']) . '">' . e($a['nome_arquivo'] ?? '(sem arquivo)') . '</a></td><td>'
                . e($a['aluno']) . '</td><td>' . e($a['monitor']) . '</td></tr>';
        }
        if (!$ags) {
            echo '<tr><td colspan="6" class="vazio">Nada por aqui.</td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
?>
<h2>Instalação do banco</h2>
<form method="post" onsubmit="return confirm('Isto APAGA e recria o banco <?= e(DB_NAME) ?>. Continuar?');">
    <input type="hidden" name="acao" value="instalar">
    <button type="submit" class="perigo">Criar / recriar banco com os dados de teste</button>
</form>
<p class="dica">Executa, sem alterações, <code>sql/create.sql</code>, <code>sql/insert.sql</code> e as views de <code>sql/queries.sql</code>.</p>
<?php rodape();
