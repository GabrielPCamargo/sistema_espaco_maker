<?php
require_once __DIR__ . '/lib.php';

cabecalho('Tabelas');

$erro = null;
$db = tentarConectar($erro);
if (!$db) {
    aviso('Banco indisponível: ' . $erro . ' — crie-o na página Início.', 'erro');
    rodape();
    exit;
}

// Só permite nomes que existem de fato no banco (tabelas e views).
$nomes = array_column($db->query('SHOW FULL TABLES')->fetch_all(MYSQLI_NUM), 1, 0);
$atual = $_GET['t'] ?? 'agendamento';
if (!isset($nomes[$atual])) {
    $atual = array_key_first($nomes);
}

echo '<nav class="abas">';
foreach ($nomes as $nome => $tipo) {
    $classe = ($nome === $atual ? 'ativo' : '') . ($tipo === 'VIEW' ? ' view' : '');
    echo '<a class="' . trim($classe) . '" href="?t=' . e($nome) . '">' . e($nome) . '</a>';
}
echo '</nav>';

echo '<h2>' . e($atual) . ($nomes[$atual] === 'VIEW' ? ' <small>(view)</small>' : '') . '</h2>';
executarEMostrar($db, "SELECT * FROM `$atual`");

echo '<details><summary>Estrutura</summary>';
executarEMostrar($db, "DESCRIBE `$atual`");
echo '</details>';

rodape();
