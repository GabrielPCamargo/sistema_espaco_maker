INSERT INTO `usuario` (`id_usuario`, `nome`, `email`, `CPF`) VALUES
(1, 'Ana Luiza Silva', 'ana.silva@uergs.edu.br', '12345678901'),
(2, 'Bruno Henrique Costa', 'bruno.costa@uergs.edu.br', '23456789012'),
(3, 'Carla Mendes Rocha', 'carla.rocha@uergs.edu.br', '34567890123'),
(4, 'Diego Almeida Santos', 'diego.santos@uergs.edu.br', '45678901234'),
(5, 'Eduarda Oliveira Lima', 'eduarda.lima@uergs.edu.br', '56789012345'),
(6, 'Felipe Martins Souza', 'felipe.souza@uergs.edu.br', '67890123456'),
(7, 'Gabriel Pereira Nunes', 'gabriel.nunes@uergs.edu.br', '78901234567'),
(8, 'Helena Ribeiro Alves', 'helena.alves@uergs.edu.br', '89012345678'),
(9, 'Igor Cavalcanti Dias', 'igor.dias@uergs.edu.br', '90123456789'),
(10, 'Lucas Fernandes Tavares', 'lucas.tavares@uergs.edu.br', '10293847560'),
(11, 'Mariana Oliveira Castro', 'mariana.castro@uergs.edu.br', '19283746501'),
(12, 'Natália Barbosa Vieira', 'natalia.vieira@uergs.edu.br', '21345678902'),
(13, 'Otávio Mendes Cardoso', 'otavio.cardoso@uergs.edu.br', '32456789013'),
(14, 'Paula Cristina Freitas', 'paula.freitas@uergs.edu.br', '43567890124'),
(15, 'Rafael Augusto Teixeira', 'rafael.teixeira@uergs.edu.br', '54678901235'),
(16, 'Sofia Andrade Monteiro', 'sofia.monteiro@uergs.edu.br', '65789012346'),
(17, 'Thiago Nascimento Gomes', 'thiago.gomes@uergs.edu.br', '76890123457'),
(18, 'Vanessa Araújo Pinto', 'vanessa.pinto@uergs.edu.br', '87901234568'),
(19, 'William Correia Borges', 'william.borges@uergs.edu.br', '98012345679'),
(20, 'Yasmin Farias Rezende', 'yasmin.rezende@uergs.edu.br', '11223344556'),
(21, 'Arthur Rocha Mendes', 'arthur.mendes@uergs.edu.br', '22334455667'),
(22, 'Beatriz Lima Costa', 'beatriz.costa@uergs.edu.br', '33445566778'),
(23, 'Caio Henrique Alves', 'caio.alves@uergs.edu.br', '44556677889'),
(24, 'Daniela Souza Ribeiro', 'daniela.ribeiro@uergs.edu.br', '55667788990'),
(25, 'Eduardo Pereira Gomes', 'eduardo.gomes@uergs.edu.br', '66778899001'),
(26, 'Fernanda Martins Dias', 'fernanda.dias@uergs.edu.br', '77889900112'),
(27, 'Gustavo Andrade Pinto', 'gustavo.pinto@uergs.edu.br', '88990011223'),
(28, 'Heloísa Teixeira Borges', 'heloisa.borges@uergs.edu.br', '99001122334'),
(29, 'Ivan Cavalcanti Freitas', 'ivan.freitas@uergs.edu.br', '10111213141'),
(30, 'Juliana Barbosa Cardoso', 'juliana.cardoso@uergs.edu.br', '12131415161');


INSERT INTO `aluno` (`id_aluno`, `matricula`, `nivel_exp`, `usuario_id`) VALUES
(1, '12345678901', 'Iniciante', 1),
(2, '23456789012', 'Intermediário', 2),
(3, '34567890123', 'Avançado', 3),
(4, '45678901234', 'Iniciante', 4),
(5, '56789012345', 'Intermediário', 5),
(6, '67890123456', 'Avançado', 6),
(7, '21345678902', 'Iniciante', 12),
(8, '32456789013', 'Intermediário', 13),
(9, '43567890124', 'Avançado', 14),
(10, '54678901235', 'Iniciante', 15),
(11, '65789012346', 'Intermediário', 16),
(12, '76890123457', 'Avançado', 17);

INSERT INTO `curso` (`id_curso`, `nome`) VALUES
(1, 'Engenharia de Controle e Automação'),
(2, 'Engenharia de Computação'),
(3, 'Engenharia de Bioprocessos e Biotecnologia'),
(4, 'Engenharia de Energia'),
(5, 'Engenharia Mecânica'),
(6, 'Engenharia de Produção'),
(7, 'Engenharia de Pesca'),
(8, 'Design'),
(9, 'Engenharia de Transporte e Mobilidade'),
(10, 'Engenharia Química');

INSERT INTO `impressora` (`id_impressora`, `modelo`, `marca`, `status`) VALUES
(1, 'MK4S', 'Prusa Research', 'Disponível'),
(2, 'X1 Carbon', 'Bambu Lab', 'Disponível'),
(3, 'Ender-3 V3 KE', 'Creality', 'Em manutenção'),
(4, 'Form 3+', 'Formlabs', 'Disponível'),
(5, 'A1 mini', 'Bambu Lab', 'Disponível'),
(6, 'Neptune 4 Pro', 'Elegoo', 'Disponível'),
(7, 'K1C', 'Creality', 'Em manutenção'),
(8, 'Saturn 4 Ultra', 'Elegoo', 'Disponível'),
(9, 'CORE One', 'Prusa Research', 'Disponível'),
(10, 'S1 Pro', 'Anycubic', 'Inativa');


INSERT INTO `material` (`id_material`, `tipo`, `cor`, `quantidade_estoque`) VALUES
(1, 'PLA', 'Preto', 6),
(2, 'PLA', 'Branco', 4),
(3, 'PETG', 'Azul', 3),
(4, 'ABS', 'Cinza', 2),
(5, 'Resina Fotopolímera', 'Transparente', 2),
(6, 'PLA', 'Vermelho', 5),
(7, 'PETG', 'Preto', 4),
(8, 'TPU', 'Verde', 2),
(9, 'ABS', 'Branco', 3),
(10, 'Resina Fotopolímera', 'Cinza', 2);

INSERT INTO `monitor` (`id_monitor`, `usuario_id`, `telefone`, `ativo`) VALUES
(1, 7, '51991112233', 'Sim'),
(2, 8, '51992223344', 'Sim'),
(3, 9, '51993334455', 'Não'),
(4, 18, '51994445566', 'Sim'),
(5, 19, '51995556677', 'Sim'),
(6, 21, '51996667788', 'Não'),
(7, 22, '51997778899', 'Não'),
(8, 23, '51998889900', 'Não');

INSERT INTO `professor` (`id_professor`, `usuario_id`, `curso_id`) VALUES
(1, 10, 1),
(2, 11, 2),
(3, 20, 1),
(4, 24, 4),
(5, 25, 5),
(6, 26, 6),
(7, 27, 7),
(8, 28, 8),
(9, 29, 9),
(10, 30, 10);


INSERT INTO `horario_disponivel` (`id_horario_disponivel`, `monitor_id`, `dia_semana`, `hora_inicio`, `hora_final`) VALUES
(1, 1, 'Segunda-feira', '08:00:00', '12:00:00'),
(2, 1, 'Quarta-feira', '14:00:00', '18:00:00'),
(3, 2, 'Terça-feira', '08:00:00', '12:00:00'),
(4, 2, 'Quinta-feira', '13:30:00', '17:30:00'),
(5, 4, 'Segunda-feira', '14:00:00', '18:00:00'),
(6, 4, 'Quarta-feira', '08:00:00', '12:00:00'),
(7, 5, 'Terça-feira', '14:00:00', '18:00:00'),
(8, 5, 'Sexta-feira', '14:00:00', '18:00:00');


INSERT INTO `horario_excecao` (`id_horario_excecao`, `monitor_id`, `dia`, `hora_inicio`, `hora_final`) VALUES
(1, 1, '2026-12-07', '09:00:00', '11:00:00'),
(2, 2, '2026-12-08', '08:00:00', '10:00:00'),
(3, 1, '2026-12-09', '14:00:00', '16:00:00'),
(4, 2, '2026-12-10', '13:30:00', '15:30:00'),
(5, 4, '2026-12-07', '14:00:00', '16:30:00'),
(6, 5, '2026-12-18', '14:00:00', '16:30:00'),
(7, 4, '2026-12-09', '10:00:00', '12:00:00'),
(8, 5, '2026-12-08', '14:00:00', '15:00:00');

INSERT INTO `projeto` (`id_projeto`, `nome`, `descricao`, `professor_id`) VALUES
(1, 'Case ESP32 e sensores', 'Caixa de proteção em PLA para bancada', 1),
(2, 'Suporte carretel filamento', 'Suporte giratório para rolos de 1 kg', 2),
(3, 'Carenagem robô AGV', 'Peças estruturais e suporte ultrassom', 1),
(4, 'Grade organizadora cabos', 'Peça encaixável para fios de lab', 2),
(5, 'Suporte sensor HC-SR04', 'Fixação frontal para robótica móvel', 5),
(6, 'Bocal direcionador ar', 'Duto de resfriamento para impressão', 6),
(7, 'Adaptador tubo PTFE', 'Conector rápido para extrusora', 7),
(8, 'Estante bobinas PLA', 'Estrutura modular para filamentos', 8),
(9, 'Gabinete fonte 12V', 'Caixa ventilada para fonte de bancada', 9),
(10, 'Garra robótica didática', 'Dedos articulados para testes de servo', 10),
(11, 'Tampa proteção hotend', 'Cobertura térmica para cabeça de impressão', 1),
(12, 'Suporte câmera inspeção', 'Braço articulado para acompanhar peças', 2),
(13, 'Moldura painel OLED', 'Acabamento para display de bancada', 3),
(14, 'Roda tração AGV', 'Cubo usinado e banda para robô móvel', 4),
(15, 'Coletor cavacos e resíduos', 'Bandeja de limpeza para área de trabalho', 5),
(16, 'Base nivelamento bancada', 'Calço ajustável para equipamentos do lab', 6);

INSERT INTO `disciplina` (`id_disciplina`, `professor_id`, `nome`) VALUES
(1, 1, 'Sistemas Embarcados e Robótica'),
(2, 2, 'Prototipagem e Manufatura Aditiva'),
(3, 3, 'Instrumentação e Eletrônica Aplicada'),
(4, 4, 'Mecânica Aplicada e Robótica Móvel'),
(5, 5, 'Sensores, Controle e Automação'),
(6, 6, 'Fabricação Digital e Processos'),
(7, 7, 'Sistemas Mecânicos e Extrusão'),
(8, 8, 'Gestão de Recursos e Manufatura'),
(9, 9, 'Eletrônica de Bancada e Potência'),
(10, 10, 'Sistemas Robóticos e Atuadores');


INSERT INTO `curso_disciplina` (`id_curso_disciplina`, `curso_id`, `disciplina_id`) VALUES
(1, 2, 1),
(2, 1, 1),
(3, 8, 2),
(4, 6, 2),
(5, 2, 3),
(6, 4, 3),
(7, 1, 4),
(8, 5, 4),
(9, 9, 4),
(10, 1, 5),
(11, 2, 5),
(12, 6, 6),
(13, 5, 6),
(14, 10, 6),
(15, 5, 7),
(16, 6, 7),
(17, 6, 8),
(18, 9, 8),
(19, 4, 9),
(20, 2, 9),
(21, 1, 10),
(22, 5, 10);

INSERT INTO `agendamento` (`id_agendamento`, `nome_arquivo`, `observacao`, `status`, `data_criacao`, `data_hora`, `aluno_id`, `monitor_id`, `impressora_id`, `professor_id`, `projeto_id`) VALUES
(1, 'case_esp32_sensores.stl', 'PLA preto 0.2mm', 'Concluido', '2026-12-02 14:15:00', '2026-12-07 08:15:00', 1, 1, 1, 1, 1),
(2, 'suporte_carretel_filamento.stl', 'Rolamento 608ZZ encaixe', 'Concluido', '2026-12-03 14:20:00', '2026-12-08 10:15:00', 2, 2, 1, 2, 2),
(3, 'carenagem_robo_agv.stl', 'Preenchimento 30% PLA', 'Concluido', '2026-12-02 09:00:00', '2026-12-07 16:45:00', 3, 4, 2, 1, 3),
(4, 'grade_organizadora_cabos.stl', 'PLA cinza disponivel', 'Aprovado', '2026-12-07 11:30:00', '2026-12-09 16:15:00', 4, 1, 1, 2, 4),
(5, 'suporte_sensor_hcsr04.stl', 'Fixacao frontal robótica', 'Concluido', '2026-12-04 15:10:00', '2026-12-08 15:30:00', 5, 5, 3, 5, 5),
(6, 'bocal_direcionador_ar.stl', 'PETG resistente calor', 'Aprovado', '2026-12-07 16:45:00', '2026-12-09 08:30:00', 6, 4, 2, 6, 6),
(7, 'adaptador_tubo_ptfe.stl', 'Bico 0.4mm sem suporte', 'Aprovado', '2026-12-08 10:20:00', '2026-12-10 15:45:00', 1, 2, 1, 7, 7),
(8, 'estante_bobinas_pla.stl', 'Modulo lateral esquerdo', 'Aprovado', '2026-12-08 15:10:00', '2026-12-11 14:30:00', 2, 5, 1, 8, 8),
(9, 'gabinete_fonte_12v.stl', 'Abertura para cooler 40mm', 'Pendente', '2026-12-09 17:05:00', '2026-12-14 08:30:00', 3, 1, 2, 9, 9),
(10, 'garra_robotica_didatica.stl', '3 unidades para teste servo', 'Pendente', '2026-12-08 15:50:00', '2026-12-15 15:00:00', 4, 5, 2, 10, 10),
(11, 'tampa_protecao_hotend.stl', 'Altura de camada 0.16mm', 'Pendente', '2026-12-09 08:30:00', '2026-12-16 09:00:00', 5, 4, 1, 1, 11),
(12, 'suporte_camera_inspecao.stl', 'Braco articulado bancada', 'Pendente', '2026-12-09 16:15:00', '2026-12-16 14:30:00', 6, 1, 3, 2, 12),
(13, 'moldura_painel_oled.stl', 'Acabamento frontal 0.16mm', 'Aprovado', '2026-12-04 14:40:00', '2026-12-11 16:00:00', 1, 5, 3, 3, 13),
(14, 'roda_tracao_agv.stl', 'Alta densidade 50% infill', 'Pendente', '2026-12-09 08:50:00', '2026-12-14 15:00:00', 2, 4, 3, 4, 14),
(15, 'coletor_cavacos_residuos.stl', 'Bandeja de limpeza lab', 'Cancelado', '2026-12-08 11:45:00', '2026-12-15 09:00:00', 3, 2, 2, 5, 15),
(16, 'base_nivelamento_bancada.stl', 'Calco ajustavel 4 unidades', 'Pendente', '2026-12-11 15:30:00', '2026-12-18 17:00:00', 4, 5, 1, 6, 16),
(17, 'suporte_bateria_robo.stl', 'PLA preto, encaixe testado', 'Concluido', '2026-11-30 09:00:00', '2026-12-02 14:30:00', 7, 1, 1, 1, 11),
(18, 'carcaca_sensor_temperatura.stl', 'PETG azul, sem suportes', 'Concluido', '2026-12-01 11:30:00', '2026-12-03 14:00:00', 8, 2, 2, 2, 12),
(19, 'engrenagem_reducao_agv.stl', 'PLA branco, camada 0.16mm', 'Concluido', '2026-12-02 08:15:00', '2026-12-09 08:30:00', 9, 4, 4, 3, 13),
(20, 'suporte_motor_nema17.stl', 'Falha de adesao na primeira camada', 'Cancelado', '2026-12-04 14:00:00', '2026-12-11 14:30:00', 10, 5, 6, 4, 14),
(21, 'tampa_caixa_eletronica.stl', 'Interrupcao por falta de filamento', 'Cancelado', '2026-11-30 11:00:00', '2026-12-07 11:30:00', 11, 1, 5, 5, 15),
(22, 'polia_correia_gt2.stl', 'Bico entupido durante a impressao', 'Cancelado', '2026-12-01 09:30:00', '2026-12-08 11:30:00', 12, 2, 9, 6, 16);

INSERT INTO `mensagem` (`id_mensagem`, `assunto`, `texto`, `data_envio`, `agendamento_id`, `monitor_id`) VALUES
(1, 'Impressao concluida - Case ESP32', 'Seu arquivo case_esp32_sensores.stl foi impresso em PLA preto e ja esta disponivel para retirada na bancada.', '2026-12-07 11:15:00', 1, 1),
(2, 'Impressao concluida - Suporte carretel', 'A peca suporte_carretel_filamento.stl concluiu a impressao; teste o encaixe do rolamento 608ZZ ao retirar.', '2026-12-08 11:45:00', 2, 2),
(3, 'Impressao concluida - Carenagem AGV', 'As pecas de carenagem_robo_agv.stl com 30% de preenchimento foram finalizadas sem falhas.', '2026-12-07 17:50:00', 3, 4),
(4, 'Agendamento aprovado - Grade cabos', 'Seu agendamento de grade_organizadora_cabos.stl foi aprovado. Compareca no horario marcado com o arquivo fatiado.', '2026-12-07 11:30:00', 4, 1),
(5, 'Impressao concluida - Suporte HC-SR04', 'O suporte_sensor_hcsr04.stl foi impresso com suporte conforme solicitado e esta pronto na mesa da impressora.', '2026-12-08 17:30:00', 5, 5),
(6, 'Agendamento aprovado - Bocal ar PETG', 'Agendamento aprovado para bocal_direcionador_ar.stl. Certifique-se de usar bobina de PETG compativel com o hotend.', '2026-12-07 16:45:00', 6, 4),
(7, 'Agendamento aprovado - Adaptador PTFE', 'Reserva aprovada para adaptador_tubo_ptfe.stl com bico de 0.4 mm sem necessidade de estruturas de suporte.', '2026-12-08 10:20:00', 7, 2),
(8, 'Agendamento aprovado - Estante bobinas', 'Seu agendamento de estante_bobinas_pla.stl foi aprovado para o turno da tarde na sexta-feira.', '2026-12-08 15:10:00', 8, 5),
(9, 'Agendamento aprovado - Moldura OLED', 'Agendamento aprovado para moldura_painel_oled.stl com acabamento fino de 0.16 mm.', '2026-12-04 14:40:00', 13, 5),
(10, 'Agendamento cancelado - Coletor cavacos', 'O agendamento de coletor_cavacos_residuos.stl foi cancelado. Caso precise refazer, envie uma nova solicitacao.', '2026-12-15 09:00:00', 15, 2),
(11, 'Impressao concluida - Suporte bateria', 'O arquivo suporte_bateria_robo.stl foi impresso em PLA preto e esta disponivel para retirada.', '2026-12-02 15:30:00', 17, 1),
(12, 'Impressao concluida - Carcaca sensor', 'A carcaca_sensor_temperatura.stl foi impressa em PETG azul e esta pronta para retirada.', '2026-12-03 15:00:00', 18, 2),
(13, 'Impressao concluida - Engrenagem AGV', 'A engrenagem_reducao_agv.stl foi finalizada com camada de 0.16mm e esta disponivel para retirada.', '2026-12-09 09:00:00', 19, 4),
(14, 'Falha na impressao - Suporte motor', 'A impressao de suporte_motor_nema17.stl falhou por falta de adesao na primeira camada. Entre em contato para reagendar.', '2026-12-11 15:00:00', 20, 5),
(15, 'Falha na impressao - Tampa eletronica', 'A impressao de tampa_caixa_eletronica.stl foi interrompida por falta de filamento. Entre em contato para reagendar.', '2026-12-07 12:00:00', 21, 1),
(16, 'Falha na impressao - Polia correia', 'A impressao de polia_correia_gt2.stl falhou devido ao entupimento do bico. Entre em contato para reagendar.', '2026-12-08 12:00:00', 22, 2);

INSERT INTO `registro_impressao` (`id_registro_impressao`, `data`, `material_massa_g`, `tempo_min`, `agendamento_id`, `material_id`) VALUES
(1, '2026-12-07', 48.5, 145, 1, 1),
(2, '2026-12-08', 92, 260, 2, 1),
(3, '2026-12-07', 135.4, 380, 3, 1),
(4, '2026-12-08', 24, 75, 5, 1),
(5, '2026-12-02', 36.2, 110, 17, 1),
(6, '2026-12-03', 58.7, 185, 18, 3),
(7, '2026-12-09', 41.3, 130, 19, 2);

