-- =====================================================================
-- Seção de depoimentos: título, subtítulo e link do Google editáveis em
-- Configurações (grupo "depoimentos"). Compatível com MySQL 5.7.
-- Idempotente: não sobrescreve valores já editados no admin.
-- =====================================================================

SET NAMES utf8mb4;

INSERT IGNORE INTO app_configuracoes (chave, titulo, valor, tipo, grupo, order_by) VALUES
('depoimentos_titulo',     'Depoimentos - Título',                    'O que estão falando sobre Otripulante',                         'text', 'depoimentos', 70),
('depoimentos_subtitulo',  'Depoimentos - Subtítulo (antes do link)', 'Depoimentos reais feitos por nossos clientes no Google Review,', 'text', 'depoimentos', 71),
('depoimentos_link_texto', 'Depoimentos - Texto do link',             'clique aqui e acesse todas as avaliações',                       'text', 'depoimentos', 72),
('depoimentos_link_url',   'Depoimentos - Link das avaliações (Google)', 'https://maps.app.goo.gl/CFDhEiTQWvJyeTtD9',                  'text', 'depoimentos', 73);
