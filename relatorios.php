<?php
// Relatórios de uso do espaço maker (RF 11), filtrados pelo período do agendamento.
require_once __DIR__ . '/lib.php';

$db = bancoOuSair('Relatórios');

$de = $_GET['de'] ?? '';
$ate = $_GET['ate'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $de)) {
    $de = '2000-01-01';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ate)) {
    $ate = '2100-12-31';
}

// :periodo vira "agendamento.data_hora BETWEEN ? AND ?" com as datas do filtro.
$relatorios = [
    [
        'titulo' => 'Cursos que mais utilizam o espaço maker',
        'nota' => 'Pelo curso do professor orientador do agendamento.',
        'sql' => "SELECT curso.nome AS Curso,
                COUNT(DISTINCT agendamento.id_agendamento) AS Agendamentos,
                COUNT(DISTINCT CASE WHEN agendamento.status = 'Concluido' THEN agendamento.id_agendamento END) AS Concluídos,
                ROUND(COALESCE(SUM(registro_impressao.material_massa_g), 0), 1) AS `Material (g)`
            FROM curso
            LEFT JOIN professor ON professor.curso_id = curso.id_curso
            LEFT JOIN agendamento ON agendamento.professor_id = professor.id_professor AND :periodo
            LEFT JOIN registro_impressao ON registro_impressao.agendamento_id = agendamento.id_agendamento
            GROUP BY curso.id_curso, curso.nome
            ORDER BY Agendamentos DESC, Curso",
    ],
    [
        'titulo' => 'Alunos que mais utilizam',
        'sql' => "SELECT usuario.nome AS Aluno, aluno.nivel_exp AS Experiência,
                COUNT(DISTINCT agendamento.id_agendamento) AS Agendamentos,
                COUNT(DISTINCT CASE WHEN agendamento.status = 'Concluido' THEN agendamento.id_agendamento END) AS Concluídos,
                COUNT(DISTINCT CASE WHEN agendamento.status = 'Cancelado' THEN agendamento.id_agendamento END) AS Cancelados,
                ROUND(COALESCE(SUM(registro_impressao.material_massa_g), 0), 1) AS `Material (g)`,
                COALESCE(SUM(registro_impressao.tempo_min), 0) AS `Tempo (min)`
            FROM aluno
            INNER JOIN usuario ON usuario.id_usuario = aluno.usuario_id
            INNER JOIN agendamento ON agendamento.aluno_id = aluno.id_aluno AND :periodo
            LEFT JOIN registro_impressao ON registro_impressao.agendamento_id = agendamento.id_agendamento
            GROUP BY aluno.id_aluno, usuario.nome, aluno.nivel_exp
            ORDER BY Agendamentos DESC, Aluno",
    ],
    [
        'titulo' => 'Projetos que mais utilizam',
        'sql' => "SELECT projeto.nome AS Projeto, usuario.nome AS Professor,
                COUNT(DISTINCT agendamento.id_agendamento) AS Agendamentos,
                ROUND(COALESCE(SUM(registro_impressao.material_massa_g), 0), 1) AS `Material (g)`,
                COALESCE(SUM(registro_impressao.tempo_min), 0) AS `Tempo (min)`
            FROM projeto
            INNER JOIN professor ON professor.id_professor = projeto.professor_id
            INNER JOIN usuario ON usuario.id_usuario = professor.usuario_id
            INNER JOIN agendamento ON agendamento.projeto_id = projeto.id_projeto AND :periodo
            LEFT JOIN registro_impressao ON registro_impressao.agendamento_id = agendamento.id_agendamento
            GROUP BY projeto.id_projeto, projeto.nome, usuario.nome
            ORDER BY Agendamentos DESC, Projeto",
    ],
    [
        'titulo' => 'Uso das impressoras',
        'sql' => "SELECT CONCAT(impressora.marca, ' ', impressora.modelo) AS Impressora, impressora.status AS Status,
                COUNT(DISTINCT agendamento.id_agendamento) AS Agendamentos,
                COUNT(registro_impressao.id_registro_impressao) AS `Impressões registradas`,
                ROUND(COALESCE(SUM(registro_impressao.tempo_min), 0) / 60, 1) AS `Horas de impressão`,
                ROUND(COALESCE(SUM(registro_impressao.material_massa_g), 0), 1) AS `Material (g)`
            FROM impressora
            LEFT JOIN agendamento ON agendamento.impressora_id = impressora.id_impressora AND :periodo
            LEFT JOIN registro_impressao ON registro_impressao.agendamento_id = agendamento.id_agendamento
            GROUP BY impressora.id_impressora, impressora.marca, impressora.modelo, impressora.status
            ORDER BY Agendamentos DESC, Impressora",
    ],
    [
        'titulo' => 'Consumo de material',
        'sql' => "SELECT material.tipo AS Tipo, material.cor AS Cor, material.quantidade_estoque AS `Estoque (un.)`,
                COUNT(registro_impressao.id_registro_impressao) AS Impressões,
                ROUND(COALESCE(SUM(registro_impressao.material_massa_g), 0), 1) AS `Consumido (g)`
            FROM material
            LEFT JOIN registro_impressao ON registro_impressao.material_id = material.id_material
                AND registro_impressao.agendamento_id IN (SELECT agendamento.id_agendamento FROM agendamento WHERE :periodo)
            GROUP BY material.id_material, material.tipo, material.cor, material.quantidade_estoque
            ORDER BY `Consumido (g)` DESC, Tipo, Cor",
    ],
    [
        'titulo' => 'Atendimentos por monitor',
        'sql' => "SELECT usuario.nome AS Monitor, monitor.ativo AS Ativo,
                COUNT(DISTINCT agendamento.id_agendamento) AS Agendamentos,
                COUNT(DISTINCT CASE WHEN agendamento.status = 'Concluido' THEN agendamento.id_agendamento END) AS Concluídos,
                (SELECT COUNT(*) FROM mensagem WHERE mensagem.monitor_id = monitor.id_monitor) AS `Mensagens enviadas`
            FROM monitor
            INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
            LEFT JOIN agendamento ON agendamento.monitor_id = monitor.id_monitor AND :periodo
            GROUP BY monitor.id_monitor, usuario.nome, monitor.ativo
            ORDER BY Agendamentos DESC, Monitor",
    ],
    [
        'titulo' => 'Agendamentos por status',
        'sql' => "SELECT agendamento.status AS Status, COUNT(*) AS Quantidade
            FROM agendamento WHERE :periodo
            GROUP BY agendamento.status ORDER BY Quantidade DESC",
    ],
    [
        'titulo' => 'Agendamentos por dia da semana',
        'nota' => 'Ajuda a dimensionar a escala de monitores.',
        'sql' => "SELECT ELT(WEEKDAY(agendamento.data_hora) + 1, 'Segunda-feira', 'Terça-feira', 'Quarta-feira',
                    'Quinta-feira', 'Sexta-feira', 'Sábado', 'Domingo') AS Dia,
                COUNT(*) AS Agendamentos
            FROM agendamento WHERE :periodo AND agendamento.status <> 'Cancelado'
            GROUP BY WEEKDAY(agendamento.data_hora) ORDER BY WEEKDAY(agendamento.data_hora)",
    ],
];

cabecalho('Relatórios de uso');
?>
<form method="get" class="filtros">
    <label>Agendamentos de <input type="date" name="de" value="<?= e($_GET['de'] ?? '') ?>"></label>
    <label>até <input type="date" name="ate" value="<?= e($_GET['ate'] ?? '') ?>"></label>
    <button type="submit">Aplicar</button>
    <a href="relatorios.php">Todo o período</a>
</form>
<?php
echo '<ol class="indice">';
foreach ($relatorios as $i => $r) {
    echo '<li><a href="#r' . $i . '">' . e($r['titulo']) . '</a></li>';
}
echo '</ol>';

foreach ($relatorios as $i => $r) {
    $sql = str_replace(':periodo', 'agendamento.data_hora BETWEEN ? AND ?', $r['sql']);
    $params = [];
    for ($k = 0; $k < substr_count($r['sql'], ':periodo'); $k++) {
        array_push($params, "$de 00:00:00", "$ate 23:59:59");
    }
    echo '<section class="consulta" id="r' . $i . '"><h2>' . e($r['titulo']) . '</h2>';
    if (!empty($r['nota'])) {
        echo '<p class="dica">' . e($r['nota']) . '</p>';
    }
    try {
        tabelaResultado(executar($db, $sql, $params)->get_result());
    } catch (mysqli_sql_exception $e) {
        aviso('Erro: ' . $e->getMessage(), 'erro');
    }
    echo '<details><summary>Ver SQL</summary><pre>' . e($r['sql']) . '</pre></details></section>';
}
rodape();
