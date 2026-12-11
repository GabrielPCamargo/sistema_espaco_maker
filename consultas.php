<?php
require_once __DIR__ . '/lib.php';

// As consultas vêm direto de sql/queries.sql, executadas exatamente como estão no arquivo.
// Os CREATE VIEW são executados na instalação (página Início); aqui só mostramos o código.
$comandos = dividirSql(file_get_contents(__DIR__ . '/sql/queries.sql'));

cabecalho('Consultas (queries.sql)');

$erro = null;
$db = tentarConectar($erro);
if (!$db) {
    aviso('Banco indisponível: ' . $erro . ' — crie-o na página Início.', 'erro');
    rodape();
    exit;
}

$n = 0;
foreach ($comandos as $cmd) {
    [$comentario, $sql] = separarComentario($cmd);
    $view = ehCreateView($sql);
    $titulo = $view ? 'View' : 'Consulta ' . (++$n);
    if ($view && preg_match('/VIEW\s+`?(\w+)`?/i', $sql, $m)) {
        $titulo .= ' ' . $m[1];
    }

    echo '<section class="consulta"><h2>' . e($titulo) . '</h2>';
    if ($comentario !== '') {
        echo '<p class="dica">' . e($comentario) . '</p>';
    }
    echo '<pre>' . e($sql) . '</pre>';
    if ($view) {
        echo '<p class="dica">Criada na instalação do banco. Conteúdo em <a href="tabelas.php?t='
            . e($m[1] ?? '') . '">Tabelas</a>.</p>';
    } else {
        executarEMostrar($db, $sql);
    }
    echo '</section>';
}

// Consulta livre
$livre = $_POST['sql'] ?? '';
echo '<section class="consulta" id="livre"><h2>Consulta livre</h2>';
echo '<form method="post" action="#livre"><textarea name="sql" rows="6" placeholder="SELECT * FROM vAgendamentos;">' . e($livre) . '</textarea>';
echo '<button type="submit">Executar</button></form>';
if (trim($livre) !== '') {
    executarEMostrar($db, $livre);
}
echo '</section>';

rodape();
