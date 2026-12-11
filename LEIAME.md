# Espaço Maker — aplicação PHP + MySQL (XAMPP)

## Como rodar

1. Copie a pasta `espaco_maker` para dentro do `htdocs` do XAMPP
   (Linux: `/opt/lampp/htdocs/`, Windows: `C:\xampp\htdocs\`).
2. No painel do XAMPP, ligue **Apache** e **MySQL**.
3. Abra <http://localhost/espaco_maker/> e clique em **Criar / recriar banco com os dados de teste**.

Se o seu MySQL tiver senha ou outra porta, ajuste `config.php`.

## Arquivos SQL

A aplicação executa os comandos de `sql/create.sql`, `sql/insert.sql` e `sql/queries.sql` sem alterá-los:

- O banco se chama `include_1`, porque é o nome usado em uma das consultas (`` `include_1`.`agendamento` ``).
- A instalação executa todos os comandos de `create.sql` e `insert.sql` e os `CREATE VIEW` de `queries.sql`.
  Como `create.sql` não tem `;` entre as tabelas, cada `CREATE` é separado automaticamente.
- A página Consultas lê `queries.sql` e executa cada `SELECT` exatamente como está no arquivo.

## Páginas

| Página | Requisitos | O que faz |
|---|---|---|
| `index.php` | — | Painel: pendências, próximos agendamentos, atendimento do dia; instalação do banco |
| `agendamentos.php` | RF 02, 04, 05, 13 | Lista com filtros (status, aluno, monitor, período); novo/editar/excluir. O horário é validado contra a disponibilidade do monitor, as exceções, outros agendamentos e o status da impressora |
| `agendamento.php?id=` | RF 05, 06, 07 | Detalhe: troca rápida de status, mensagens ao aluno e registro da impressão (material, gramas, tempo, sucesso/falha) |
| `horarios.php` | RF 03, 04, 08 | Vagas livres/ocupadas por dia e monitor (clique para agendar), grade semanal e próximas exceções |
| `pessoas.php` | RF 01, 03, 10 | Cadastro de alunos, professores e monitores (`usuario` + tabela do papel) |
| `cadastros.php` | RF 03, 08, 09, 12 | Impressoras, materiais, cursos, disciplinas (com cursos N:N), projetos, horários semanais e exceções |
| `relatorios.php` | RF 11 | Uso por curso, aluno, projeto, impressora, material, monitor, status e dia da semana, com filtro de período |
| `consultas.php` | — | Todas as consultas de `queries.sql`, executadas como estão, + SQL livre |
| `tabelas.php` | — | Conteúdo e estrutura de qualquer tabela ou view |

## Regras adotadas

- Cada atendimento ocupa **30 minutos** com o monitor (`DURACAO_ATENDIMENTO` em `lib_agenda.php`).
- Vagas = horários semanais do monitor ativo − exceções do dia − agendamentos não cancelados.
- Alterar status ou horário de um agendamento gera automaticamente uma mensagem ao aluno (tabela `mensagem`).
  O envio por e-mail não está configurado.
- Registrar a impressão com **sucesso** muda o status para `Concluido`; com **falha**, para `Cancelado`.
- Não há login: todas as telas ficam acessíveis (aluno, monitor e coordenador usam a mesma interface).

Requer PHP 8.1 ou mais novo (o XAMPP 8.1/8.2 já atende).
