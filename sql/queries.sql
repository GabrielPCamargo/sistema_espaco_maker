select
   agendamento.nome_arquivo,
   agendamento.status,
   agendamento.data_hora,
   usuario.nome,
   impressora.modelo
from
   agendamento
   inner join impressora on impressora.id_impressora = agendamento.impressora_id
   inner join monitor on monitor.id_monitor = agendamento.monitor_id
   inner join usuario on usuario.id_usuario = monitor.usuario_id
order by
   agendamento.data_hora asc;



select
   id_agendamento,
   nome_arquivo,
   observacao,
   status
from
   agendamento
where
   nome_arquivo like '%suporte%';


SELECT DISTINCT
   impressora.modelo,
   impressora.marca,
   agendamento.impressora_id
from
   agendamento
   inner join impressora on impressora.id_impressora = agendamento.impressora_id;


select
   agendamento.id_agendamento,
   agendamento.nome_arquivo,
   agendamento.data_hora,
   agendamento.status
from
   agendamento
where
   agendamento.data_hora > '2026/12/06'
   AND agendamento.data_hora < '2026/12/09';



select
   agendamento.id_agendamento,
   agendamento.nome_arquivo,
   agendamento.status,
   agendamento.data_criacao,
   agendamento.data_hora
from
   agendamento
where
   agendamento.status = 'Concluido'
   and agendamento.data_criacao < '2026/12/01'
   and agendamento.data_hora < '2026/12/06';


select
   agendamento.id_agendamento,
   usuario_aluno.nome as 'Aluno',
   usuario_monitor.nome as 'Monitor',
   usuario_professor.nome as 'Professor',
   projeto.descricao,
   agendamento.data_hora
FROM
   agendamento
   inner join aluno on agendamento.aluno_id = aluno.id_aluno
   inner join usuario as usuario_aluno on usuario_aluno.id_usuario = aluno.usuario_id
   inner join professor on agendamento.professor_id = professor.id_professor
   inner join usuario as usuario_professor on usuario_professor.id_usuario = professor.usuario_id
   inner join monitor on agendamento.monitor_id = monitor.id_monitor
   inner join usuario as usuario_monitor on usuario_monitor.id_usuario = monitor.usuario_id
   inner join projeto on projeto.id_projeto = agendamento.projeto_id
order by
   agendamento.data_hora asc;



-- A view vAgendamentos evita repetir sete INNER JOINs entre agendamento, aluno, professor, monitor, usuario (em três papéis) e projeto, centraliza os nomes legíveis de aluno, monitor e professor junto à descrição do projeto e à data do agendamento, e deixa a ordenação pronta para as consultas.

create view
   vAgendamentos as (
       select
           agendamento.id_agendamento,
           usuario_aluno.nome as 'Aluno',
           usuario_monitor.nome as 'Monitor',
           usuario_professor.nome as 'Professor',
           projeto.descricao,
           agendamento.data_hora
       FROM
           agendamento
           inner join aluno on agendamento.aluno_id = aluno.id_aluno
           inner join usuario as usuario_aluno on usuario_aluno.id_usuario = aluno.usuario_id
           inner join professor on agendamento.professor_id = professor.id_professor
           inner join usuario as usuario_professor on usuario_professor.id_usuario = professor.usuario_id
           inner join monitor on agendamento.monitor_id = monitor.id_monitor
           inner join usuario as usuario_monitor on usuario_monitor.id_usuario = monitor.usuario_id
           inner join projeto on projeto.id_projeto = agendamento.projeto_id
       order by
           agendamento.data_hora asc
   );

SELECT
   `Aluno`,
   COUNT(`id_agendamento`) AS `Demandas`
FROM `vAgendamentos`
GROUP BY `Aluno`
ORDER BY `Demandas` DESC;

SELECT
   Aluno,
   descricao
FROM `vAgendamentos`
WHERE data_hora > '2026/12/15';



select
   agendamento.nome_arquivo,
   agendamento.status,
   agendamento.data_hora,
   impressora.modelo,
   impressora.marca,
   usuario.nome as 'Monitor',
   registro_impressao.data
from
   agendamento
   inner join impressora on agendamento.impressora_id = impressora.id_impressora
   inner join monitor on agendamento.monitor_id = monitor.id_monitor
   inner join usuario on monitor.usuario_id = usuario.id_usuario
   inner join registro_impressao on agendamento.id_agendamento = registro_impressao.agendamento_id;



-- A view vImpressoras evita repetir quatro INNER JOINs entre agendamento, impressora, monitor, usuario e registro_impressao, reúne informações legíveis sobre impressoras, monitores e datas, e filtra apenas as impressões já registradas.

CREATE VIEW vImpressoras AS (
   SELECT
       agendamento.nome_arquivo,
       agendamento.status,
       agendamento.data_hora,
       impressora.modelo,
       impressora.marca,
       usuario.nome AS 'Monitor',
       registro_impressao.data
   FROM agendamento
   INNER JOIN impressora
       ON agendamento.impressora_id = impressora.id_impressora
   INNER JOIN monitor
       ON agendamento.monitor_id = monitor.id_monitor
   INNER JOIN usuario
       ON monitor.usuario_id = usuario.id_usuario
   INNER JOIN registro_impressao
       ON agendamento.id_agendamento = registro_impressao.agendamento_id
);

SELECT
   modelo AS 'Impressora',
   COUNT(modelo) AS 'Impressões'
FROM `vImpressoras`
GROUP BY modelo
ORDER BY 'Impressões';




SELECT
   nome_arquivo,
   Monitor,
   data
FROM `vImpressoras`
WHERE nome_arquivo LIKE '%suporte%';



SELECT
   COUNT(*)
FROM registro_impressao
WHERE registro_impressao.material_massa_g < 100;





SELECT
   ROUND(SUM(registro_impressao.material_massa_g), 2) AS 'Material gasto'
FROM registro_impressao;



SELECT
   MAX(registro_impressao.tempo_min) AS 'Maior tempo de impressão'
FROM registro_impressao;


SELECT
   usuario.nome,
   COUNT(*) AS total_agendamentos
FROM `include_1`.`agendamento`
INNER JOIN professor
   ON agendamento.professor_id = professor.id_professor
INNER JOIN usuario
   ON usuario.id_usuario = professor.usuario_id
GROUP BY professor_id
ORDER BY total_agendamentos DESC;






