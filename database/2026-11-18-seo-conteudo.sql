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
