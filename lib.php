<?php
require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set(FUSO_HORARIO);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Conecta ao banco. Com $semBanco = true conecta só ao servidor (usado na instalação). */
function conectar(bool $semBanco = false): mysqli
{
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, $semBanco ? null : DB_NAME, DB_PORT);
    $db->set_charset('utf8mb4');
    return $db;
}

/** Tenta conectar; devolve null e a mensagem de erro se o banco ainda não existir. */
function tentarConectar(?string &$erro = null): ?mysqli
{
    try {
        return conectar();
    } catch (mysqli_sql_exception $e) {
        $erro = $e->getMessage();
        return null;
    }
}

/**
 * Divide um arquivo .sql em comandos, sem alterar o texto de cada um.
 * - Corta no ';' que estiver fora de aspas e de comentários.
 * - Como create.sql não tem ';' entre as tabelas, também separa
 *   cada linha que começa com CREATE em um comando novo.
 * Comandos que são só comentários são descartados.
 */
function dividirSql(string $sql): array
{
    $pedacos = [];
    $atual = '';
    $aspas = null;
    $tam = strlen($sql);
    for ($i = 0; $i < $tam; $i++) {
        $c = $sql[$i];
        if ($aspas !== null) {
            $atual .= $c;
            if ($c === '\\' && $i + 1 < $tam) {
                $atual .= $sql[++$i];
            } elseif ($c === $aspas) {
                $aspas = null;
            }
        } elseif ($c === '-' && substr($sql, $i, 2) === '--') {
            $fim = strpos($sql, "\n", $i);
            $fim = $fim === false ? $tam : $fim;
            $atual .= substr($sql, $i, $fim - $i);
            $i = $fim - 1;
        } elseif ($c === ';') {
            $pedacos[] = $atual;
            $atual = '';
        } else {
            if ($c === "'" || $c === '"' || $c === '`') {
                $aspas = $c;
            }
            $atual .= $c;
        }
    }
    $pedacos[] = $atual;

    $comandos = [];
    foreach ($pedacos as $p) {
        $pendente = ''; // comentário que precede o próximo comando
        foreach (preg_split('/^(?=CREATE\s)/mi', $p) as $cmd) {
            $semComentario = trim(preg_replace('/^\s*--.*$/m', '', $cmd));
            if ($semComentario === '') {
                $pendente .= $cmd;
            } else {
                $comandos[] = trim($pendente . $cmd);
                $pendente = '';
            }
        }
    }
    return $comandos;
}

/** Separa as linhas de comentário (-- ...) do início de um comando. */
function separarComentario(string $cmd): array
{
    $comentario = [];
    $linhas = explode("\n", $cmd);
    while ($linhas && preg_match('/^\s*(--.*)?$/', $linhas[0], $m)) {
        if (!empty($m[1])) {
            $comentario[] = trim(substr(trim($m[1]), 2));
        }
        array_shift($linhas);
    }
    return [implode(' ', $comentario), trim(implode("\n", $linhas))];
}

function ehCreateView(string $sql): bool
{
    [, $semComentario] = separarComentario($sql);
    return (bool) preg_match('/^CREATE\s+(OR\s+REPLACE\s+)?VIEW\b/i', $semComentario);
}

function e($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function cabecalho(string $titulo): void
{
    $pagina = basename($_SERVER['SCRIPT_NAME']);
    $links = [
        'index.php'        => 'Início',
        'agendamentos.php' => 'Agendamentos',
        'horarios.php'     => 'Horários',
        'pessoas.php'      => 'Pessoas',
        'cadastros.php'    => 'Cadastros',
        'relatorios.php'   => 'Relatórios',
        'consultas.php'    => 'Consultas',
        'tabelas.php'      => 'Tabelas',
    ];
    if ($pagina === 'agendamento.php') {
        $pagina = 'agendamentos.php';
    }
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($titulo) . ' · Espaço Maker</title>';
    echo '<link rel="stylesheet" href="style.css"></head><body>';
    echo '<header><div class="marca">Espaço Maker <span>gestão de impressões 3D</span></div><nav>';
    foreach ($links as $href => $texto) {
        $ativo = $pagina === $href ? ' class="ativo"' : '';
        echo "<a href=\"$href\"$ativo>" . e($texto) . '</a>';
    }
    echo '</nav></header><main><h1>' . e($titulo) . '</h1>';
    foreach ($_SESSION['flash'] ?? [] as [$texto, $tipo]) {
        aviso($texto, $tipo);
    }
    unset($_SESSION['flash']);
}

function rodape(): void
{
    echo '</main></body></html>';
}

function aviso(string $texto, string $tipo = 'ok'): void
{
    echo '<div class="aviso ' . e($tipo) . '">' . e($texto) . '</div>';
}

/** Mostra um mysqli_result como tabela HTML. */
function tabelaResultado(mysqli_result $res): void
{
    $campos = $res->fetch_fields();
    echo '<div class="rolagem"><table><thead><tr>';
    foreach ($campos as $c) {
        echo '<th>' . e($c->name) . '</th>';
    }
    echo '</tr></thead><tbody>';
    $n = 0;
    while ($linha = $res->fetch_row()) {
        $n++;
        echo '<tr>';
        foreach ($linha as $v) {
            echo $v === null ? '<td class="nulo">NULL</td>' : '<td>' . e($v) . '</td>';
        }
        echo '</tr>';
    }
    if ($n === 0) {
        echo '<tr><td colspan="' . count($campos) . '" class="vazio">Nenhuma linha retornada.</td></tr>';
    }
    echo '</tbody></table></div><p class="contagem">' . $n . ' linha(s)</p>';
}

/** Executa um SQL e mostra o resultado (ou o erro). */
function executarEMostrar(mysqli $db, string $sql): void
{
    try {
        $res = $db->query($sql);
        if ($res instanceof mysqli_result) {
            tabelaResultado($res);
            $res->free();
        } else {
            aviso('Comando executado. Linhas afetadas: ' . $db->affected_rows);
        }
    } catch (mysqli_sql_exception $e) {
        aviso('Erro: ' . $e->getMessage(), 'erro');
    }
}

/** Lista [valor => rótulo] para montar <select>. */
function opcoes(mysqli $db, string $sql): array
{
    $lista = [];
    foreach ($db->query($sql)->fetch_all(MYSQLI_NUM) as [$id, $rotulo]) {
        $lista[$id] = $rotulo;
    }
    return $lista;
}

function campoSelect(string $nome, array $opcoes, $selecionado, bool $opcional = false): string
{
    $html = '<select name="' . e($nome) . '" id="' . e($nome) . '"' . ($opcional ? '' : ' required') . '>';
    $html .= '<option value="">' . ($opcional ? '— nenhum —' : '— selecione —') . '</option>';
    foreach ($opcoes as $valor => $rotulo) {
        $sel = (string) $valor === (string) $selecionado ? ' selected' : '';
        $html .= '<option value="' . e($valor) . "\"$sel>" . e($rotulo) . '</option>';
    }
    return $html . '</select>';
}

// ---------------------------------------------------------------------
// Utilidades de página
// ---------------------------------------------------------------------

/** Guarda uma mensagem para a próxima página e redireciona (padrão POST → redirect → GET). */
function redirecionar(string $url, ?string $mensagem = null, string $tipo = 'ok'): void
{
    if ($mensagem !== null) {
        $_SESSION['flash'][] = [$mensagem, $tipo];
    }
    header('Location: ' . $url);
    exit;
}

/** Abre o banco ou mostra a página de erro e encerra. */
function bancoOuSair(string $titulo): mysqli
{
    $erro = null;
    $db = tentarConectar($erro);
    if (!$db) {
        cabecalho($titulo);
        aviso('Banco indisponível: ' . $erro . ' — crie-o na página Início.', 'erro');
        rodape();
        exit;
    }
    return $db;
}

/** Traduz os erros mais comuns do MySQL para mensagens legíveis. */
function erroAmigavel(Throwable $e): string
{
    if ($e instanceof mysqli_sql_exception) {
        switch ($e->getCode()) {
            case 1451:
                return 'Não é possível excluir: este registro é usado por outros dados (por exemplo, agendamentos).';
            case 1452:
                return 'Um dos registros relacionados selecionados não existe.';
            case 1062:
                return 'Já existe um registro com esse valor: ' . $e->getMessage();
            case 1406:
                return 'Texto maior que o permitido: ' . $e->getMessage();
        }
    }
    return $e->getMessage();
}

// ---------------------------------------------------------------------
// Consultas com parâmetros (prepared statements)
// ---------------------------------------------------------------------

function executar(mysqli $db, string $sql, array $params = []): mysqli_stmt
{
    $st = $db->prepare($sql);
    $st->execute($params ? array_values($params) : null);
    return $st;
}

function linhas(mysqli $db, string $sql, array $params = []): array
{
    return executar($db, $sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function linha(mysqli $db, string $sql, array $params = []): ?array
{
    return executar($db, $sql, $params)->get_result()->fetch_assoc() ?: null;
}

function valor(mysqli $db, string $sql, array $params = [])
{
    $l = executar($db, $sql, $params)->get_result()->fetch_row();
    return $l ? $l[0] : null;
}

/** Converte '' em null para colunas opcionais. */
function ouNull($v): ?string
{
    $v = trim((string) $v);
    return $v === '' ? null : $v;
}

/** Corta um texto no tamanho da coluna. */
function cortar(string $texto, int $max): string
{
    return mb_strlen($texto) > $max ? mb_substr($texto, 0, $max - 1) . '…' : $texto;
}

function dataBr(?string $data, bool $comHora = true): string
{
    if (!$data) {
        return '';
    }
    return date($comHora ? 'd/m/Y H:i' : 'd/m/Y', strtotime($data));
}

function seloStatus(string $status): string
{
    $cores = [
        'Pendente' => 'pendente', 'Aprovado' => 'aprovado', 'Concluido' => 'concluido', 'Cancelado' => 'cancelado',
        'Disponível' => 'concluido', 'Em manutenção' => 'pendente', 'Inativa' => 'cancelado',
    ];
    return '<span class="status ' . ($cores[$status] ?? '') . '">' . e($status) . '</span>';
}

/**
 * Desenha um campo de formulário.
 * $def: ['rotulo', 'tipo' (text|number|decimal|date|time|datetime|select|textarea|nn), 'max', 'opcoes', 'opcional', 'ajuda']
 */
function campo(string $nome, array $def, $valor, ?mysqli $db = null): string
{
    $rotulo = e($def['rotulo']);
    $req = empty($def['opcional']) ? ' required' : '';
    $max = isset($def['max']) ? ' maxlength="' . (int) $def['max'] . '"' : '';
    $opcoes = $def['opcoes'] ?? [];
    if (is_string($opcoes) && $db) {
        $opcoes = opcoes($db, $opcoes);
    } elseif (is_array($opcoes) && array_is_list($opcoes)) {
        $opcoes = array_combine($opcoes, $opcoes);
    }

    switch ($def['tipo']) {
        case 'select':
            $html = campoSelect($nome, $opcoes, $valor, !empty($def['opcional']));
            break;
        case 'textarea':
            $html = '<textarea name="' . e($nome) . '" rows="4"' . $max . $req . '>' . e($valor) . '</textarea>';
            break;
        case 'nn':
            $marcados = array_map('strval', (array) $valor);
            $html = '<div class="checks">';
            foreach ($opcoes as $id => $texto) {
                $chk = in_array((string) $id, $marcados, true) ? ' checked' : '';
                $html .= '<label><input type="checkbox" name="' . e($nome) . '[]" value="' . e($id) . "\"$chk> " . e($texto) . '</label>';
            }
            $html .= '</div>';
            break;
        default:
            $tipos = ['text' => 'text', 'number' => 'number', 'decimal' => 'number', 'date' => 'date',
                      'time' => 'time', 'datetime' => 'datetime-local', 'email' => 'email'];
            $extra = $def['tipo'] === 'decimal' ? ' step="0.01" min="0"' : ($def['tipo'] === 'number' ? ' step="1" min="0"' : '');
            if (isset($def['padrao'])) {
                $extra .= ' pattern="' . e($def['padrao']) . '"';
            }
            if ($def['tipo'] === 'time' && $valor) {
                $valor = substr($valor, 0, 5);
            }
            if ($def['tipo'] === 'datetime' && $valor) {
                $valor = str_replace(' ', 'T', substr($valor, 0, 16));
            }
            $html = '<input type="' . $tipos[$def['tipo']] . '" name="' . e($nome) . '" value="' . e($valor) . '"' . $max . $req . $extra . '>';
    }
    $ajuda = isset($def['ajuda']) ? '<small>' . e($def['ajuda']) . '</small>' : '';
    $classe = in_array($def['tipo'], ['textarea', 'nn'], true) ? ' class="largo"' : '';
    return "<label$classe>$rotulo $html$ajuda</label>";
}
