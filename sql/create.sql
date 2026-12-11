
CREATE TABLE `usuario` (
  `id_usuario` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(45) NOT NULL,
  `email` VARCHAR(70) NOT NULL UNIQUE,
  `CPF` VARCHAR(11) NOT NULL UNIQUE,
  PRIMARY KEY (`id_usuario`));

CREATE TABLE `aluno` (
  `id_aluno` INT NOT NULL AUTO_INCREMENT,
  `matricula` VARCHAR(11) NOT NULL UNIQUE,
  `nivel_exp` VARCHAR(15) NOT NULL,
  `usuario_id` INT NOT NULL,
  PRIMARY KEY (`id_aluno`),
  CONSTRAINT `fk_aluno_usuario`
    FOREIGN KEY (`usuario_id`)
    REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `monitor` (
  `id_monitor` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `telefone` VARCHAR(11) NOT NULL,
  `ativo` VARCHAR(3) NOT NULL,
  PRIMARY KEY (`id_monitor`),
  CONSTRAINT `fk_monitor_usuario1`
    FOREIGN KEY (`usuario_id`)
    REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `curso` (
  `id_curso` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(45) NULL,
  PRIMARY KEY (`id_curso`));


CREATE TABLE `professor` (
  `id_professor` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `curso_id` INT NOT NULL,
  PRIMARY KEY (`id_professor`),
  CONSTRAINT `fk_professor_usuario1`
    FOREIGN KEY (`usuario_id`)
    REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_professor_curso1`
    FOREIGN KEY (`curso_id`)
    REFERENCES `curso` (`id_curso`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `impressora` (
  `id_impressora` INT NOT NULL AUTO_INCREMENT,
  `modelo` VARCHAR(45) NOT NULL,
  `marca` VARCHAR(45) NOT NULL,
  `status` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`id_impressora`));

CREATE TABLE `projeto` (
  `id_projeto` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(45) NULL,
  `descricao` VARCHAR(45) NULL,
  `professor_id` INT NOT NULL,
  PRIMARY KEY (`id_projeto`),
  CONSTRAINT `fk_projeto_professor1`
    FOREIGN KEY (`professor_id`)
    REFERENCES `professor` (`id_professor`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `agendamento` (
  `id_agendamento` INT NOT NULL AUTO_INCREMENT,
  `nome_arquivo` VARCHAR(45) NULL,
  `observacao` VARCHAR(45) NULL,
  `status` VARCHAR(10) NOT NULL,
  `data_criacao` DATETIME NOT NULL,
  `data_hora` DATETIME NOT NULL,
  `aluno_id` INT NOT NULL,
  `monitor_id` INT NOT NULL,
  `impressora_id` INT NOT NULL,
  `professor_id` INT NULL,
  `projeto_id` INT NULL,
  PRIMARY KEY (`id_agendamento`),
  CONSTRAINT `fk_agendamento_aluno1`
    FOREIGN KEY (`aluno_id`)
    REFERENCES `aluno` (`id_aluno`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_agendamento_monitor1`
    FOREIGN KEY (`monitor_id`)
    REFERENCES `monitor` (`id_monitor`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_agendamento_impressora1`
    FOREIGN KEY (`impressora_id`)
    REFERENCES `impressora` (`id_impressora`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_agendamento_professor1`
    FOREIGN KEY (`professor_id`)
    REFERENCES `professor` (`id_professor`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_agendamento_projeto1`
    FOREIGN KEY (`projeto_id`)
    REFERENCES `projeto` (`id_projeto`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `horario_disponivel` (
  `id_horario_disponivel` INT NOT NULL AUTO_INCREMENT,
  `monitor_id` INT NOT NULL,
  `dia_semana` VARCHAR(45) NOT NULL,
  `hora_inicio` TIME NOT NULL,
  `hora_final` TIME NOT NULL,
  PRIMARY KEY (`id_horario_disponivel`),
  CONSTRAINT `fk_horario_disponivel_monitor1`
    FOREIGN KEY (`monitor_id`)
    REFERENCES `monitor` (`id_monitor`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `disciplina` (
  `id_disciplina` INT NOT NULL AUTO_INCREMENT,
  `professor_id` INT NOT NULL,
  `nome` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`id_disciplina`),
  CONSTRAINT `fk_disciplina_professor1`
    FOREIGN KEY (`professor_id`)
    REFERENCES `professor` (`id_professor`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `material` (
  `id_material` INT NOT NULL AUTO_INCREMENT,
  `tipo` VARCHAR(45) NOT NULL,
  `cor` VARCHAR(45) NOT NULL,
  `quantidade_estoque` INT NOT NULL,
  PRIMARY KEY (`id_material`));

CREATE TABLE `horario_excecao` (
  `id_horario_excecao` INT NOT NULL AUTO_INCREMENT,
  `monitor_id` INT NOT NULL,
  `dia` DATE NOT NULL,
  `hora_inicio` TIME NOT NULL,
  `hora_final` TIME NOT NULL,
  PRIMARY KEY (`id_horario_excecao`),
  CONSTRAINT `fk_horario_excecao_monitor1`
    FOREIGN KEY (`monitor_id`)
    REFERENCES `monitor` (`id_monitor`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `mensagem` (
  `id_mensagem` INT NOT NULL AUTO_INCREMENT,
  `assunto` VARCHAR(45) NOT NULL,
  `texto` VARCHAR(300) NOT NULL,
  `data_envio` DATETIME NOT NULL,
  `agendamento_id` INT NOT NULL,
  `monitor_id` INT NOT NULL,
  PRIMARY KEY (`id_mensagem`),
  CONSTRAINT `fk_mensagem_agendamento1`
    FOREIGN KEY (`agendamento_id`)
    REFERENCES `agendamento` (`id_agendamento`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_mensagem_monitor1`
    FOREIGN KEY (`monitor_id`)
    REFERENCES `monitor` (`id_monitor`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `registro_impressao` (
  `id_registro_impressao` INT NOT NULL AUTO_INCREMENT,
  `data` DATE NULL,
  `material_massa_g` FLOAT NULL,
  `tempo_min` FLOAT NULL,
  `agendamento_id` INT NOT NULL,
  `material_id` INT NOT NULL,
  PRIMARY KEY (`id_registro_impressao`),
  CONSTRAINT `fk_registro_impressao_agendamento1`
    FOREIGN KEY (`agendamento_id`)
    REFERENCES `agendamento` (`id_agendamento`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_registro_impressao_material1`
    FOREIGN KEY (`material_id`)
    REFERENCES `material` (`id_material`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);

CREATE TABLE `curso_disciplina` (
  `id_curso_disciplina` INT NOT NULL AUTO_INCREMENT,
  `disciplina_id` INT NOT NULL,
  `curso_id` INT NOT NULL,
  PRIMARY KEY (`id_curso_disciplina`),
  CONSTRAINT `fk_curso_disciplina_disciplina`
    FOREIGN KEY (`disciplina_id`)
    REFERENCES `disciplina` (`id_disciplina`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT,
  CONSTRAINT `fk_curso_disciplina_curso`
    FOREIGN KEY (`curso_id`)
    REFERENCES `curso` (`id_curso`)
    ON DELETE RESTRICT
    ON UPDATE RESTRICT);
