<?php
// Cadastro genérico (listar / criar / editar / excluir) das tabelas simples.
require_once __DIR__ . '/lib_agenda.php';

$sqlMonitores = "SELECT monitor.id_monitor, CONCAT(usuario.nome, IF(monitor.ativo = 'Sim', '', ' (inativo)'))
    FROM monitor INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id ORDER BY usuario.nome";
$sqlProfessores = 'SELECT professor.id_professor, usuario.nome
    FROM professor INNER JOIN usuario ON usuario.id_usuario = professor.usuario_id ORDER BY usuario.nome';

$validarHoras = function (array $v): ?string {
    return $v['hora_final'] <= $v['hora_inicio'] ? 'A hora final deve ser depois da hora inicial.' : null;
};

$entidades = [
    'impressora' => [
        'titulo' => 'Impressoras', 'singular' => 'impressora', 'pk' => 'id_impressora',
        'campos' => [
            'marca'  => ['rotulo' => 'Marca', 'tipo' => 'text', 'max' => 45],
            'modelo' => ['rotulo' => 'Modelo', 'tipo' => 'text', 'max' => 45],
            'status' => ['rotulo' => 'Status', 'tipo' => 'select', 'opcoes' => ['Disponível', 'Em manutenção', 'Inativa']],
        ],
        'lista' => 'SELECT impressora.id_impressora AS id, marca AS Marca, modelo AS Modelo, status AS Status,
                (SELECT COUNT(*) FROM agendamento WHERE agendamento.impressora_id = impressora.id_impressora) AS Agendamentos
            FROM impressora ORDER BY marca, modelo',
    ],
    'material' => [
        'titulo' => 'Materiais', 'singular' => 'material', 'pk' => 'id_material',
        'campos' => [
            'tipo' => ['rotulo' => 'Tipo', 'tipo' => 'text', 'max' => 45, 'ajuda' => 'PLA, PETG, ABS, TPU, Resina...'],
            'cor'  => ['rotulo' => 'Cor', 'tipo' => 'text', 'max' => 45],
            'quantidade_estoque' => ['rotulo' => 'Quantidade em estoque', 'tipo' => 'number', 'ajuda' => 'Número de rolos/frascos'],
        ],
        'lista' => 'SELECT material.id_material AS id, tipo AS Tipo, cor AS Cor, quantidade_estoque AS Estoque,
                ROUND(COALESCE(SUM(registro_impressao.material_massa_g), 0), 1) AS `Consumido (g)`
            FROM material LEFT JOIN registro_impressao ON registro_impressao.material_id = material.id_material
            GROUP BY material.id_material, tipo, cor, quantidade_estoque ORDER BY tipo, cor',
    ],
    'curso' => [
        'titulo' => 'Cursos', 'singular' => 'curso', 'pk' => 'id_curso',
        'campos' => ['nome' => ['rotulo' => 'Nome', 'tipo' => 'text', 'max' => 45]],
        'lista' => 'SELECT curso.id_curso AS id, curso.nome AS Curso,
                (SELECT COUNT(*) FROM professor WHERE professor.curso_id = curso.id_curso) AS Professores,
                (SELECT COUNT(*) FROM curso_disciplina WHERE curso_disciplina.curso_id = curso.id_curso) AS Disciplinas
            FROM curso ORDER BY curso.nome',
    ],
    'disciplina' => [
        'titulo' => 'Disciplinas', 'singular' => 'disciplina', 'pk' => 'id_disciplina',
        'campos' => [
            'nome' => ['rotulo' => 'Nome', 'tipo' => 'text', 'max' => 45],
            'professor_id' => ['rotulo' => 'Professor', 'tipo' => 'select', 'opcoes' => $sqlProfessores],
            // Relação N:N com curso através de curso_disciplina
            'cursos' => ['rotulo' => 'Cursos que oferecem a disciplina', 'tipo' => 'nn', 'opcional' => true,
                'tabela' => 'curso_disciplina', 'fk' => 'disciplina_id', 'outro' => 'curso_id',
                'opcoes' => 'SELECT id_curso, nome FROM curso ORDER BY nome'],
        ],
        'lista' => "SELECT disciplina.id_disciplina AS id, disciplina.nome AS Disciplina, usuario.nome AS Professor,
                GROUP_CONCAT(curso.nome ORDER BY curso.nome SEPARATOR ', ') AS Cursos
            FROM disciplina
            INNER JOIN professor ON professor.id_professor = disciplina.professor_id
            INNER JOIN usuario ON usuario.id_usuario = professor.usuario_id
            LEFT JOIN curso_disciplina ON curso_disciplina.disciplina_id = disciplina.id_disciplina
            LEFT JOIN curso ON curso.id_curso = curso_disciplina.curso_id
            GROUP BY disciplina.id_disciplina, disciplina.nome, usuario.nome ORDER BY disciplina.nome",
    ],
    'projeto' => [
        'titulo' => 'Projetos', 'singular' => 'projeto', 'pk' => 'id_projeto',
        'campos' => [
            'nome' => ['rotulo' => 'Nome', 'tipo' => 'text', 'max' => 45, 'opcional' => true],
            'descricao' => ['rotulo' => 'Descrição', 'tipo' => 'text', 'max' => 45, 'opcional' => true],
            'professor_id' => ['rotulo' => 'Professor responsável', 'tipo' => 'select', 'opcoes' => $sqlProfessores],
        ],
        'lista' => 'SELECT projeto.id_projeto AS id, projeto.nome AS Projeto, projeto.descricao AS Descrição, usuario.nome AS Professor,
                (SELECT COUNT(*) FROM agendamento WHERE agendamento.projeto_id = projeto.id_projeto) AS Agendamentos
            FROM projeto
            INNER JOIN professor ON professor.id_professor = projeto.professor_id
            INNER JOIN usuario ON usuario.id_usuario = professor.usuario_id
            ORDER BY projeto.nome',
    ],
    'horario_disponivel' => [
        'titulo' => 'Horários semanais', 'singular' => 'horário', 'pk' => 'id_horario_disponivel',
        'campos' => [
            'monitor_id' => ['rotulo' => 'Monitor', 'tipo' => 'select', 'opcoes' => $sqlMonitores],
            'dia_semana' => ['rotulo' => 'Dia da semana', 'tipo' => 'select', 'opcoes' => array_values(DIAS_SEMANA)],
            'hora_inicio' => ['rotulo' => 'Início', 'tipo' => 'time'],
            'hora_final' => ['rotulo' => 'Fim', 'tipo' => 'time'],
        ],
        'validar' => $validarHoras,
        'lista' => "SELECT horario_disponivel.id_horario_disponivel AS id, usuario.nome AS Monitor, dia_semana AS Dia,
                TIME_FORMAT(hora_inicio, '%H:%i') AS Início, TIME_FORMAT(hora_final, '%H:%i') AS Fim
            FROM horario_disponivel
            INNER JOIN monitor ON monitor.id_monitor = horario_disponivel.monitor_id
            INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
            ORDER BY usuario.nome, FIELD(dia_semana, " . implode(',', array_map(fn($d) => "'$d'", DIAS_SEMANA)) . '), hora_inicio',
    ],
    'horario_excecao' => [
        'titulo' => 'Exceções de horário', 'singular' => 'exceção', 'pk' => 'id_horario_excecao',
        'campos' => [
            'monitor_id' => ['rotulo' => 'Monitor', 'tipo' => 'select', 'opcoes' => $sqlMonitores],
            'dia' => ['rotulo' => 'Dia', 'tipo' => 'date'],
            'hora_inicio' => ['rotulo' => 'Indisponível de', 'tipo' => 'time'],
            'hora_final' => ['rotulo' => 'até', 'tipo' => 'time'],
        ],
        'validar' => $validarHoras,
        'lista' => "SELECT horario_excecao.id_horario_excecao AS id, usuario.nome AS Monitor,
                DATE_FORMAT(dia, '%d/%m/%Y') AS Dia,
                TIME_FORMAT(hora_inicio, '%H:%i') AS Início, TIME_FORMAT(hora_final, '%H:%i') AS Fim
            FROM horario_excecao
            INNER JOIN monitor ON monitor.id_monitor = horario_excecao.monitor_id
            INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
            ORDER BY horario_excecao.dia DESC, hora_inicio",
    ],
];

$chave = $_GET['e'] ?? 'impressora';
if (!isset($entidades[$chave])) {
    $chave = 'impressora';
}
$ent = $entidades[$chave];
$tabela = $chave;
$pk = $ent['pk'];
$url = 'cadastros.php?e=' . $chave;

$db = bancoOuSair($ent['titulo']);

$erro = null;
$valores = null; // valores do formulário quando há erro

/** Separa campos comuns dos campos N:N. */
$comuns = array_filter($ent['campos'], fn($c) => $c['tipo'] !== 'nn');
$nns = array_filter($ent['campos'], fn($c) => $c['tipo'] === 'nn');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($acao === 'salvar') {
            $valores = ['id' => $id];
            foreach ($ent['campos'] as $nome => $c) {
                $valores[$nome] = $c['tipo'] === 'nn' ? array_map('intval', $_POST[$nome] ?? []) : ouNull($_POST[$nome] ?? '');
                if (empty($c['opcional']) && $valores[$nome] === null) {
                    throw new InvalidArgumentException("Preencha o campo \"{$c['rotulo']}\".");
                }
            }
            if (isset($ent['validar']) && ($msg = $ent['validar']($valores))) {
                throw new InvalidArgumentException($msg);
            }

            $db->begin_transaction();
            $params = array_map(fn($n) => $valores[$n], array_keys($comuns));
            if ($id > 0) {
                $sets = implode(', ', array_map(fn($n) => "`$n` = ?", array_keys($comuns)));
                executar($db, "UPDATE `$tabela` SET $sets WHERE `$pk` = ?", [...$params, $id]);
            } else {
                $cols = implode(', ', array_map(fn($n) => "`$n`", array_keys($comuns)));
                $marcas = implode(', ', array_fill(0, count($comuns), '?'));
                executar($db, "INSERT INTO `$tabela` ($cols) VALUES ($marcas)", $params);
                $id = $db->insert_id;
            }
            foreach ($nns as $nome => $c) {
                executar($db, "DELETE FROM `{$c['tabela']}` WHERE `{$c['fk']}` = ?", [$id]);
                foreach ($valores[$nome] as $outro) {
                    executar($db, "INSERT INTO `{$c['tabela']}` (`{$c['fk']}`, `{$c['outro']}`) VALUES (?, ?)", [$id, $outro]);
                }
            }
            $db->commit();
            redirecionar($url, ucfirst($ent['singular']) . " #$id salvo(a).");
        } elseif ($acao === 'excluir') {
            $db->begin_transaction();
            foreach ($nns as $c) {
                executar($db, "DELETE FROM `{$c['tabela']}` WHERE `{$c['fk']}` = ?", [$id]);
            }
            executar($db, "DELETE FROM `$tabela` WHERE `$pk` = ?", [$id]);
            $db->commit();
            redirecionar($url, ucfirst($ent['singular']) . " #$id excluído(a).");
        }
    } catch (Throwable $e) {
        try { $db->rollback(); } catch (Throwable $ignorado) {}
        if ($acao === 'excluir') {
            redirecionar($url, erroAmigavel($e), 'erro');
        }
        $erro = erroAmigavel($e);
    }
}

// Registro em edição
if ($valores === null && isset($_GET['editar'])) {
    $valores = linha($db, "SELECT * FROM `$tabela` WHERE `$pk` = ?", [(int) $_GET['editar']]);
    if ($valores) {
        $valores['id'] = $valores[$pk];
        foreach ($nns as $nome => $c) {
            $valores[$nome] = array_column(linhas($db, "SELECT `{$c['outro']}` FROM `{$c['tabela']}` WHERE `{$c['fk']}` = ?", [$valores['id']]), $c['outro']);
        }
    }
} elseif ($valores === null && isset($_GET['novo'])) {
    $valores = ['id' => 0];
}

cabecalho('Cadastros');

echo '<nav class="abas">';
foreach ($entidades as $k => $en) {
    echo '<a class="' . ($k === $chave ? 'ativo' : '') . '" href="?e=' . $k . '">' . e($en['titulo']) . '</a>';
}
echo '</nav>';

if ($erro) {
    aviso($erro, 'erro');
}

if ($valores !== null): ?>
    <h2><?= $valores['id'] ? 'Editar ' . e($ent['singular']) . ' #' . e($valores['id']) : 'Novo(a) ' . e($ent['singular']) ?></h2>
    <form method="post" action="<?= e($url) ?>" class="formulario">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= e($valores['id']) ?>">
        <?php foreach ($ent['campos'] as $nome => $c) {
            echo campo($nome, $c, $valores[$nome] ?? ($_GET[$nome] ?? null), $db);
        } ?>
        <div class="botoes">
            <button type="submit">Salvar</button>
            <a href="<?= e($url) ?>" class="botao secundario">Cancelar</a>
        </div>
    </form>
<?php endif;

$linhas = $db->query($ent['lista'])->fetch_all(MYSQLI_ASSOC);
?>
<div class="barra"><h2><?= e($ent['titulo']) ?></h2><a class="botao" href="<?= e($url) ?>&novo=1">+ Novo(a) <?= e($ent['singular']) ?></a></div>
<div class="rolagem">
<table>
    <thead><tr>
        <th>#</th>
        <?php foreach (array_keys($linhas[0] ?? []) as $col) {
            if ($col !== 'id') echo '<th>' . e($col) . '</th>';
        } ?>
        <th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($linhas as $l): ?>
        <tr>
            <td><?= e($l['id']) ?></td>
            <?php foreach ($l as $col => $v) {
                if ($col === 'id') continue;
                echo $col === 'Status' ? '<td>' . seloStatus((string) $v) . '</td>' : '<td>' . e($v) . '</td>';
            } ?>
            <td class="acoes">
                <a href="<?= e($url) ?>&editar=<?= e($l['id']) ?>">Editar</a>
                <form method="post" action="<?= e($url) ?>" onsubmit="return confirm('Excluir #<?= e($l['id']) ?>?');">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id" value="<?= e($l['id']) ?>">
                    <button type="submit" class="link perigo">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$linhas): ?><tr><td colspan="9" class="vazio">Nenhum registro.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<p class="contagem"><?= count($linhas) ?> registro(s)</p>
<?php rodape();
