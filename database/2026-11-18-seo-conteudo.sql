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

-- ---------------------------------------------------------------------
-- C6 – Texto da seção "O que a FAPESP Realmente Exige do Seu Seguro Viagem"
--   (app_configuracoes.secao3_texto). Trocas pontuais, cada uma só se ainda
--   não tiver sido aplicada.
-- ---------------------------------------------------------------------
-- 1) Fim do 1º parágrafo: SAGe
UPDATE app_configuracoes
   SET valor = REPLACE(valor,
       'podem comprometer a liberação de outras parcelas da bolsa ou a prestação de contas.',
       'podem comprometer a liberação de outras parcelas da bolsa ou a prestação de contas. O valor do seguro é solicitado e comprovado pelo SAGe, o sistema de gestão da FAPESP.')
 WHERE chave = 'secao3_texto'
   AND valor NOT LIKE '%comprovado pelo SAGe%';

-- 2) Lista de modalidades: nome oficial do auxílio para Reunião Científica
UPDATE app_configuracoes
   SET valor = REPLACE(valor,
       'e Reuniões Científicas têm exigências idênticas',
       'e Reuniões Científicas (Auxílio Participação em Reunião Científica no Exterior) têm exigências idênticas')
 WHERE chave = 'secao3_texto'
   AND valor NOT LIKE '%Auxílio Participação em Reunião Científica no Exterior%';

-- 3) Link para a seção nova "O que mudou na BEPE em 2026"
UPDATE app_configuracoes
   SET valor = REPLACE(valor,
       'no valor máximo de reembolso. Contar com',
       'no valor máximo de reembolso. <a href="#bepe-2026">Veja abaixo o que mudou na BEPE em 2026</a>. Contar com')
 WHERE chave = 'secao3_texto'
   AND valor NOT LIKE '%#bepe-2026%';

-- ---------------------------------------------------------------------
-- C10 – Credibilidade (seção "Por que confiar na nossa assessoria?")
--   - card "100% de aprovação ... (0 apólices recusadas)" desativado
--     (status = 0; para remover de vez, apague pelo admin)
--   - "+10 anos" -> "Desde 2011"
--   - "Corretores licenciados pela SUSEP" -> com o nº do registro
-- ---------------------------------------------------------------------
UPDATE app_autoridade
   SET status = 0
 WHERE numero = '100%' OR label LIKE '%apólices recusadas%';

UPDATE app_autoridade SET numero = 'Desde 2011' WHERE numero = '+10 anos';

UPDATE app_configuracoes
   SET valor = REPLACE(REPLACE(valor,
       'Corretores licenciados pela SUSEP', 'Corretores licenciados pela SUSEP (registro nº 10.2051752.1)'),
       'corretores licenciados pela SUSEP', 'corretores licenciados pela SUSEP (registro nº 10.2051752.1)')
 WHERE chave = 'pq_confiar_texto'
   AND valor NOT LIKE '%10.2051752.1%';

-- ---------------------------------------------------------------------
-- C11 – FAQ: 5 perguntas novas no INÍCIO, nesta ordem. As 8 atuais ficam
-- (com o ajuste da C5). O FAQPage do JSON-LD é gerado das mesmas linhas.
-- Na 1ª execução as perguntas existentes descem 5 posições; nas seguintes
-- nada acontece (guarda @c11_aplicado).
-- ---------------------------------------------------------------------
SET @c11_aplicado = (SELECT COUNT(*) FROM app_faq
                      WHERE pergunta = 'Quanto a FAPESP paga de seguro saúde em 2026?');

UPDATE app_faq SET order_by = order_by + 5 WHERE @c11_aplicado = 0;

INSERT INTO app_faq (pergunta, resposta, status, order_by)
SELECT novas.pergunta, novas.resposta, 1, novas.ordem
  FROM (
        SELECT 1 AS ordem,
               'Quanto a FAPESP paga de seguro saúde em 2026?' AS pergunta,
               'Para bolsas e auxílios no exterior, o valor é de R$ 1.680,00 por mês ou fração, vigente desde 01/09/2025, conforme a tabela oficial da FAPESP. A FAPESP reembolsa o valor do recibo até esse limite. Se o seguro custar mais, a diferença fica por conta do bolsista.' AS resposta
        UNION ALL
        SELECT 2,
               'Bolsista de Iniciação Científica ou Mestrado ainda pode fazer BEPE?',
               'Desde 01/09/2026, a BEPE em fluxo contínuo vale só para Doutorado Direto, Doutorado e Pós-Doutorado. Bolsistas de IC e Mestrado passam a concorrer por chamadas específicas da FAPESP. Se você for selecionado, o seguro segue as mesmas exigências.'
        UNION ALL
        SELECT 3,
               'Qual a duração da BEPE em 2026 e como fica o seguro na prorrogação?',
               'A duração padrão passou a ser de 6 meses, prorrogável por mais 6. Na prorrogação, o seguro precisa ser estendido (endosso) sem intervalo entre as vigências, e o novo comprovante deve ser enviado à FAPESP.'
        UNION ALL
        SELECT 4,
               'O seguro para a FAPESP precisa atender ao Tratado de Schengen?',
               'Se o destino for um país do Espaço Schengen, sim: a cobertura mínima para despesas médicas é de €30.000. Nossos planos para bolsistas já atendem esse requisito.'
        UNION ALL
        SELECT 5,
               'O seguro é diferente para BEPE, BPE e Reunião Científica?',
               'As exigências de cobertura são as mesmas. O que muda é o período de vigência e, por consequência, o valor máximo de reembolso.'
       ) AS novas
 WHERE @c11_aplicado = 0;

-- ---------------------------------------------------------------------
-- C13 – Densidade de termos: "seguro viagem FAPESP" no 1º parágrafo da
-- seção "O que a FAPESP Realmente Exige..." (os H2 e a descrição da seção
-- de valores estão no template).
-- ---------------------------------------------------------------------
UPDATE app_configuracoes
   SET valor = REPLACE(valor,
       'Diferente de seguros turísticos comuns, o seguro para bolsistas FAPESP deve atender',
       'Diferente de seguros turísticos comuns, o seguro viagem FAPESP deve atender')
 WHERE chave = 'secao3_texto';
