<?php
// Cadastro de alunos (RF 01), professores (RF 10) e monitores (RF 03).
// Cada pessoa é uma linha em `usuario` + uma linha na tabela do seu papel.
require_once __DIR__ . '/lib.php';

$camposUsuario = [
    'nome'  => ['rotulo' => 'Nome', 'tipo' => 'text', 'max' => 45],
    'email' => ['rotulo' => 'E-mail', 'tipo' => 'email', 'max' => 70],
    'CPF'   => ['rotulo' => 'CPF (só números)', 'tipo' => 'text', 'max' => 11, 'padrao' => '\d{11}'],
];

$papeis = [
    'aluno' => [
        'titulo' => 'Alunos', 'singular' => 'aluno', 'pk' => 'id_aluno',
        'campos' => [
            'matricula' => ['rotulo' => 'Matrícula', 'tipo' => 'text', 'max' => 11],
            'nivel_exp' => ['rotulo' => 'Experiência com impressão 3D', 'tipo' => 'select', 'opcoes' => ['Iniciante', 'Intermediário', 'Avançado']],
        ],
        'lista' => 'SELECT aluno.id_aluno AS id, usuario.nome AS Nome, usuario.email AS `E-mail`, aluno.matricula AS Matrícula,
                aluno.nivel_exp AS Experiência,
                (SELECT COUNT(*) FROM agendamento WHERE agendamento.aluno_id = aluno.id_aluno) AS Agendamentos
            FROM aluno INNER JOIN usuario ON usuario.id_usuario = aluno.usuario_id ORDER BY usuario.nome',
        'filtro' => 'aluno',
    ],
    'professor' => [
        'titulo' => 'Professores', 'singular' => 'professor', 'pk' => 'id_professor',
        'campos' => [
            'curso_id' => ['rotulo' => 'Curso', 'tipo' => 'select', 'opcoes' => 'SELECT id_curso, nome FROM curso ORDER BY nome'],
        ],
        'lista' => 'SELECT professor.id_professor AS id, usuario.nome AS Nome, usuario.email AS `E-mail`, curso.nome AS Curso,
                (SELECT COUNT(*) FROM projeto WHERE projeto.professor_id = professor.id_professor) AS Projetos,
                (SELECT COUNT(*) FROM agendamento WHERE agendamento.professor_id = professor.id_professor) AS Agendamentos
            FROM professor
            INNER JOIN usuario ON usuario.id_usuario = professor.usuario_id
            INNER JOIN curso ON curso.id_curso = professor.curso_id
            ORDER BY usuario.nome',
    ],
    'monitor' => [
        'titulo' => 'Monitores', 'singular' => 'monitor', 'pk' => 'id_monitor',
        'campos' => [
            'telefone' => ['rotulo' => 'Telefone (DDD + número)', 'tipo' => 'text', 'max' => 11, 'padrao' => '\d{10,11}'],
            'ativo' => ['rotulo' => 'Ativo', 'tipo' => 'select', 'opcoes' => ['Sim', 'Não']],
        ],
        'lista' => "SELECT monitor.id_monitor AS id, usuario.nome AS Nome, usuario.email AS `E-mail`, monitor.telefone AS Telefone,
                monitor.ativo AS Ativo,
                (SELECT COUNT(*) FROM horario_disponivel WHERE horario_disponivel.monitor_id = monitor.id_monitor) AS `Horários semanais`,
                (SELECT COUNT(*) FROM agendamento WHERE agendamento.monitor_id = monitor.id_monitor) AS Agendamentos
            FROM monitor INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id ORDER BY monitor.ativo = 'Sim' DESC, usuario.nome",
        'filtro' => 'monitor',
    ],
];

$tipo = $_GET['tipo'] ?? 'aluno';
if (!isset($papeis[$tipo])) {
    $tipo = 'aluno';
}
$papel = $papeis[$tipo];
$pk = $papel['pk'];
$url = 'pessoas.php?tipo=' . $tipo;

$db = bancoOuSair('Pessoas');
$erro = null;
$valores = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($acao === 'salvar') {
            $valores = ['id' => $id];
            foreach ($camposUsuario + $papel['campos'] as $nome => $c) {
                $valores[$nome] = ouNull($_POST[$nome] ?? '');
                if ($valores[$nome] === null) {
                    throw new InvalidArgumentException("Preencha o campo \"{$c['rotulo']}\".");
                }
            }
            if (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('E-mail inválido.');
            }
            if (!preg_match('/^\d{11}$/', $valores['CPF'])) {
                throw new InvalidArgumentException('O CPF deve ter 11 dígitos, sem pontos ou traço.');
            }

            $usuario = [$valores['nome'], $valores['email'], $valores['CPF']];
            $dadosPapel = array_map(fn($n) => $valores[$n], array_keys($papel['campos']));
            $colsPapel = array_keys($papel['campos']);

            $db->begin_transaction();
            if ($id > 0) {
                $usuarioId = (int) valor($db, "SELECT usuario_id FROM `$tipo` WHERE `$pk` = ?", [$id]);
                executar($db, 'UPDATE usuario SET nome = ?, email = ?, CPF = ? WHERE id_usuario = ?', [...$usuario, $usuarioId]);
                $sets = implode(', ', array_map(fn($n) => "`$n` = ?", $colsPapel));
                executar($db, "UPDATE `$tipo` SET $sets WHERE `$pk` = ?", [...$dadosPapel, $id]);
            } else {
                executar($db, 'INSERT INTO usuario (nome, email, CPF) VALUES (?, ?, ?)', $usuario);
                $usuarioId = $db->insert_id;
                $cols = implode(', ', array_map(fn($n) => "`$n`", $colsPapel));
                $marcas = implode(', ', array_fill(0, count($colsPapel), '?'));
                executar($db, "INSERT INTO `$tipo` (usuario_id, $cols) VALUES (?, $marcas)", [$usuarioId, ...$dadosPapel]);
                $id = $db->insert_id;
            }
            $db->commit();
            redirecionar($url, ucfirst($papel['singular']) . " {$valores['nome']} salvo(a).");
        } elseif ($acao === 'excluir') {
            $db->begin_transaction();
            $usuarioId = (int) valor($db, "SELECT usuario_id FROM `$tipo` WHERE `$pk` = ?", [$id]);
            executar($db, "DELETE FROM `$tipo` WHERE `$pk` = ?", [$id]);
            // Apaga também o usuário se ele não tiver outro papel.
            $outros = valor($db, 'SELECT (SELECT COUNT(*) FROM aluno WHERE usuario_id = ?)
                + (SELECT COUNT(*) FROM professor WHERE usuario_id = ?)
                + (SELECT COUNT(*) FROM monitor WHERE usuario_id = ?)', [$usuarioId, $usuarioId, $usuarioId]);
            if ((int) $outros === 0) {
                executar($db, 'DELETE FROM usuario WHERE id_usuario = ?', [$usuarioId]);
            }
            $db->commit();
            redirecionar($url, ucfirst($papel['singular']) . " #$id excluído(a).");
        }
    } catch (Throwable $e) {
        try { $db->rollback(); } catch (Throwable $ignorado) {}
        if ($acao === 'excluir') {
            redirecionar($url, erroAmigavel($e), 'erro');
        }
        $erro = erroAmigavel($e);
    }
}

if ($valores === null && isset($_GET['editar'])) {
    $valores = linha($db, "SELECT `$tipo`.*, usuario.nome, usuario.email, usuario.CPF FROM `$tipo`
        INNER JOIN usuario ON usuario.id_usuario = `$tipo`.usuario_id WHERE `$pk` = ?", [(int) $_GET['editar']]);
    if ($valores) {
        $valores['id'] = $valores[$pk];
    }
} elseif ($valores === null && isset($_GET['novo'])) {
    $valores = ['id' => 0];
}

cabecalho('Pessoas');

echo '<nav class="abas">';
foreach ($papeis as $k => $p) {
    echo '<a class="' . ($k === $tipo ? 'ativo' : '') . '" href="?tipo=' . $k . '">' . e($p['titulo']) . '</a>';
}
echo '</nav>';

if ($erro) {
    aviso($erro, 'erro');
}

if ($valores !== null): ?>
    <h2><?= $valores['id'] ? 'Editar ' . e($papel['singular']) : 'Cadastrar ' . e($papel['singular']) ?></h2>
    <form method="post" action="<?= e($url) ?>" class="formulario">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= e($valores['id']) ?>">
        <?php foreach ($camposUsuario + $papel['campos'] as $nome => $c) {
            echo campo($nome, $c, $valores[$nome] ?? null, $db);
        } ?>
        <div class="botoes">
            <button type="submit">Salvar</button>
            <a href="<?= e($url) ?>" class="botao secundario">Cancelar</a>
            <?php if ($tipo === 'monitor' && $valores['id']): ?>
                <a class="botao secundario" href="cadastros.php?e=horario_disponivel&novo=1&monitor_id=<?= e($valores['id']) ?>">+ Horário semanal</a>
                <a class="botao secundario" href="cadastros.php?e=horario_excecao&novo=1&monitor_id=<?= e($valores['id']) ?>">+ Exceção</a>
            <?php endif; ?>
        </div>
    </form>
<?php endif;

$linhas = $db->query($papel['lista'])->fetch_all(MYSQLI_ASSOC);
?>
<div class="barra"><h2><?= e($papel['titulo']) ?></h2><a class="botao" href="<?= e($url) ?>&novo=1">+ Cadastrar <?= e($papel['singular']) ?></a></div>
<div class="rolagem">
<table>
    <thead><tr><th>#</th>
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
                if ($col !== 'id') echo '<td>' . e($v) . '</td>';
            } ?>
            <td class="acoes">
                <?php if (isset($papel['filtro'])): ?>
                    <a href="agendamentos.php?<?= e($papel['filtro']) ?>=<?= e($l['id']) ?>">Agendamentos</a>
                <?php endif; ?>
                <a href="<?= e($url) ?>&editar=<?= e($l['id']) ?>">Editar</a>
                <form method="post" action="<?= e($url) ?>" onsubmit="return confirm('Excluir <?= e($l['Nome']) ?>?');">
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
