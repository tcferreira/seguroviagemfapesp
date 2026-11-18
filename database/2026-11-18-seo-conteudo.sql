-- =====================================================================
-- Seguro Viagem FAPESP – conteúdo da revisão de SEO (nov/2026)
--
-- Rodar UMA vez no banco de produção (phpMyAdmin/Adminer, aba SQL),
-- junto com o deploy do código. Compatível com MySQL 5.7.
-- É idempotente: rodar de novo não duplica nem estraga nada.
-- Cada bloco tem o ID da tarefa da especificação (C1, C2...).
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- C1 – Title e meta description (og:title, og:description e twitter:*
-- usam os mesmos campos)
-- ---------------------------------------------------------------------
UPDATE si_company
   SET meta_title       = 'Seguro Viagem FAPESP 2026 | Seguro Saúde BEPE e BPE',
       meta_description = 'Seguro saúde exigido pela FAPESP para BEPE, BPE e Reunião Científica. Apólice com número do processo, valores 2026 e apoio na prestação de contas. Corretor SUSEP.'
 WHERE id = 1;

-- ---------------------------------------------------------------------
-- C2 – Subtítulo do topo e selos
--   H1 continua "Seguro Viagem FAPESP" (título do banner).
--   Selo 2: "+10 anos" -> "Desde 2011". Selo 3 ("100% aprovação") removido:
--   selo vazio não é exibido.
-- ---------------------------------------------------------------------
UPDATE app_banners
   SET subtitle = 'O seguro saúde exigido pela FAPESP para BEPE, BPE e Reuniões Científicas, com a apólice certa do embarque à prestação de contas.'
 WHERE status = 1
 ORDER BY order_by ASC, id ASC
 LIMIT 1;

UPDATE app_configuracoes
   SET valor = 'O seguro saúde exigido pela FAPESP para BEPE, BPE e Reuniões Científicas, com a apólice certa do embarque à prestação de contas.'
 WHERE chave = 'hero_subtitulo';

UPDATE app_configuracoes SET valor = 'Desde 2011' WHERE chave = 'hero_selo_2';
UPDATE app_configuracoes SET valor = ''           WHERE chave = 'hero_selo_3';

-- ---------------------------------------------------------------------
-- C5 – FAQ "Qual a diferença entre Seguro Viagem e Seguro Saúde para a
-- FAPESP?": remove a citação "(Resolução SUSEP 315/2014)" sem pôr outra
-- norma no lugar. O restante da resposta fica igual.
-- ---------------------------------------------------------------------
UPDATE app_faq
   SET resposta = REPLACE(resposta, ' (Resolução SUSEP 315/2014)', '')
 WHERE pergunta = 'Qual a diferença entre Seguro Viagem e Seguro Saúde para a FAPESP?';
