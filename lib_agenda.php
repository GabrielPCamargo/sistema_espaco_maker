<?php
// Cálculo de disponibilidade dos monitores.
//
// Disponível = horario_disponivel do dia da semana
//              − horario_excecao daquele dia (provas, viagens...)
// Cada agendamento ocupa um intervalo de DURACAO_ATENDIMENTO minutos com o monitor.
require_once __DIR__ . '/lib.php';

const DURACAO_ATENDIMENTO = 30; // minutos
const STATUS_AGENDAMENTO = ['Pendente', 'Aprovado', 'Concluido', 'Cancelado'];
const DIAS_SEMANA = [
    1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira',
    5 => 'Sexta-feira', 6 => 'Sábado', 7 => 'Domingo',
];

function diaSemana(string $data): string
{
    return DIAS_SEMANA[(int) date('N', strtotime($data))];
}

/** 'HH:MM[:SS]' → minutos desde 00:00 */
function emMinutos(string $hora): int
{
    [$h, $m] = array_map('intval', explode(':', $hora));
    return $h * 60 + $m;
}

/** minutos desde 00:00 → 'HH:MM' */
function emHora(int $min): string
{
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
}

/** Remove de cada janela [ini, fim] os trechos bloqueados. */
function subtrairIntervalos(array $janelas, array $bloqueios): array
{
    foreach ($bloqueios as [$bIni, $bFim]) {
        $resto = [];
        foreach ($janelas as [$ini, $fim]) {
            if ($bFim <= $ini || $bIni >= $fim) {
                $resto[] = [$ini, $fim];
                continue;
            }
            if ($bIni > $ini) {
                $resto[] = [$ini, $bIni];
            }
            if ($bFim < $fim) {
                $resto[] = [$bFim, $fim];
            }
        }
        $janelas = $resto;
    }
    return $janelas;
}

/**
 * Disponibilidade de cada monitor ativo numa data.
 * Retorna [id_monitor => ['nome', 'grade' => [[ini,fim]], 'excecoes' => [[ini,fim]], 'janelas' => [[ini,fim]]]]
 */
function disponibilidadeDoDia(mysqli $db, string $data, ?int $monitorId = null): array
{
    $filtro = $monitorId ? ' AND monitor.id_monitor = ?' : '';
    $params = $monitorId ? [diaSemana($data), $monitorId] : [diaSemana($data)];

    $res = [];
    foreach (linhas($db, "SELECT monitor.id_monitor, usuario.nome, horario_disponivel.hora_inicio, horario_disponivel.hora_final
            FROM horario_disponivel
            INNER JOIN monitor ON monitor.id_monitor = horario_disponivel.monitor_id
            INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id
            WHERE horario_disponivel.dia_semana = ? AND monitor.ativo = 'Sim' $filtro
            ORDER BY usuario.nome, horario_disponivel.hora_inicio", $params) as $l) {
        $id = (int) $l['id_monitor'];
        $res[$id] ??= ['nome' => $l['nome'], 'grade' => [], 'excecoes' => []];
        $res[$id]['grade'][] = [emMinutos($l['hora_inicio']), emMinutos($l['hora_final'])];
    }
    if (!$res) {
        return [];
    }

    $ids = implode(',', array_keys($res));
    foreach (linhas($db, "SELECT monitor_id, hora_inicio, hora_final FROM horario_excecao
            WHERE dia = ? AND monitor_id IN ($ids)", [$data]) as $l) {
        $res[(int) $l['monitor_id']]['excecoes'][] = [emMinutos($l['hora_inicio']), emMinutos($l['hora_final'])];
    }
    foreach ($res as &$m) {
        $m['janelas'] = subtrairIntervalos($m['grade'], $m['excecoes']);
    }
    return $res;
}

/** Agendamentos não cancelados de uma data (opcionalmente ignorando um id). */
function agendamentosDoDia(mysqli $db, string $data, int $ignorarId = 0): array
{
    return linhas($db, "SELECT agendamento.id_agendamento, agendamento.monitor_id, agendamento.impressora_id,
            agendamento.data_hora, agendamento.status, agendamento.nome_arquivo, usuario.nome AS aluno
        FROM agendamento
        INNER JOIN aluno ON aluno.id_aluno = agendamento.aluno_id
        INNER JOIN usuario ON usuario.id_usuario = aluno.usuario_id
        WHERE DATE(agendamento.data_hora) = ? AND agendamento.status <> 'Cancelado'
          AND agendamento.id_agendamento <> ?
        ORDER BY agendamento.data_hora", [$data, $ignorarId]);
}

/**
 * Vagas de atendimento de cada monitor numa data, em intervalos de DURACAO_ATENDIMENTO.
 * Cada vaga: ['ini' => minutos, 'agendamento' => linha|null]
 */
function vagasDoDia(mysqli $db, string $data, ?int $monitorId = null): array
{
    $disp = disponibilidadeDoDia($db, $data, $monitorId);
    $ags = agendamentosDoDia($db, $data);
    foreach ($disp as $id => &$m) {
        $m['vagas'] = [];
        foreach ($m['janelas'] as [$ini, $fim]) {
            for ($t = $ini; $t + DURACAO_ATENDIMENTO <= $fim; $t += DURACAO_ATENDIMENTO) {
                $ocupado = null;
                foreach ($ags as $a) {
                    $h = emMinutos(substr($a['data_hora'], 11, 5));
                    if ((int) $a['monitor_id'] === $id && $h < $t + DURACAO_ATENDIMENTO && $h + DURACAO_ATENDIMENTO > $t) {
                        $ocupado = $a;
                        break;
                    }
                }
                $m['vagas'][] = ['ini' => $t, 'agendamento' => $ocupado];
            }
        }
    }
    return $disp;
}

/**
 * Confere se o horário pode ser agendado. Devolve a lista de problemas (vazia = ok).
 */
function validarHorario(mysqli $db, string $dataHora, int $monitorId, int $impressoraId, int $ignorarId = 0): array
{
    $problemas = [];
    $ts = strtotime($dataHora);
    if ($ts === false) {
        return ['Data e hora inválidas.'];
    }
    $data = date('Y-m-d', $ts);
    $min = emMinutos(date('H:i', $ts));
    $fim = $min + DURACAO_ATENDIMENTO;

    $monitor = linha($db, 'SELECT usuario.nome, monitor.ativo FROM monitor
        INNER JOIN usuario ON usuario.id_usuario = monitor.usuario_id WHERE id_monitor = ?', [$monitorId]);
    if (!$monitor) {
        return ['Monitor não encontrado.'];
    }
    if ($monitor['ativo'] !== 'Sim') {
        $problemas[] = "O monitor {$monitor['nome']} está inativo.";
    } else {
        $disp = disponibilidadeDoDia($db, $data, $monitorId)[$monitorId] ?? null;
        $cabe = false;
        foreach ($disp['janelas'] ?? [] as [$ini, $fimJanela]) {
            if ($min >= $ini && $fim <= $fimJanela) {
                $cabe = true;
            }
        }
        if (!$cabe) {
            $livres = array_map(fn($j) => emHora($j[0]) . '–' . emHora($j[1]), $disp['janelas'] ?? []);
            $problemas[] = "{$monitor['nome']} não atende em " . diaSemana($data) . ', ' . dataBr($data, false)
                . ' às ' . emHora($min) . ' (atendimento de ' . DURACAO_ATENDIMENTO . ' min). '
                . ($livres ? 'Horários desse dia: ' . implode(', ', $livres) . '.' : 'Não há horário disponível nesse dia.');
        }
    }

    foreach (agendamentosDoDia($db, $data, $ignorarId) as $a) {
        $h = emMinutos(substr($a['data_hora'], 11, 5));
        if ($h >= $fim || $h + DURACAO_ATENDIMENTO <= $min) {
            continue;
        }
        if ((int) $a['monitor_id'] === $monitorId) {
            $problemas[] = "O monitor já tem o agendamento #{$a['id_agendamento']} às " . emHora($h) . '.';
        }
        if ((int) $a['impressora_id'] === $impressoraId) {
            $problemas[] = "A impressora já está reservada pelo agendamento #{$a['id_agendamento']} às " . emHora($h) . '.';
        }
    }

    $impressora = linha($db, 'SELECT CONCAT(marca, " ", modelo) AS nome, status FROM impressora WHERE id_impressora = ?', [$impressoraId]);
    if (!$impressora) {
        $problemas[] = 'Impressora não encontrada.';
    } elseif ($impressora['status'] !== 'Disponível') {
        $problemas[] = "A impressora {$impressora['nome']} está com status \"{$impressora['status']}\".";
    }
    return $problemas;
}

/** Registra uma mensagem para o aluno de um agendamento (RF 05 / RF 06). */
function registrarMensagem(mysqli $db, int $agendamentoId, int $monitorId, string $assunto, string $texto): void
{
    executar($db, 'INSERT INTO mensagem (assunto, texto, data_envio, agendamento_id, monitor_id) VALUES (?, ?, ?, ?, ?)',
        [cortar($assunto, 45), cortar($texto, 300), date('Y-m-d H:i:s'), $agendamentoId, $monitorId]);
}

/** Nome curto do arquivo para assuntos de mensagem. */
function nomeCurto(?string $arquivo): string
{
    return $arquivo ? preg_replace('/\.stl$/i', '', $arquivo) : 'sem arquivo';
}
