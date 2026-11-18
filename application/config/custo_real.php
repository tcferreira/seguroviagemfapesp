<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Seção "Quanto custa o seguro na prática" (tarefa C8 da revisão de SEO)
| -------------------------------------------------------------------------
| Valores REAIS de apólices emitidas pela Otripulante, enviados pelo
| Nicolas. Não preencha com estimativas.
|
| Enquanto 'custo_real_linhas' estiver vazio ou 'custo_real_referencia' não
| estiver preenchida, a seção e o item "Custo real" do menu NÃO aparecem.
|
| Exemplo de linha:
|   [
|       'destino'     => 'Europa (Schengen)',
|       'duracao'     => '6 meses',
|       'cobertura'   => '€ 30.000',
|       'custo'       => 'R$ 0.000,00',
|       'dentro_teto' => true,   // true = "Sim", false = "Não"
|   ],
|
| Ao publicar, atualize também SITE_DATA_ATUALIZACAO (config/constants.php).
*/
$config['custo_real_linhas'] = [];

// Mês/ano dos valores, ex.: 'novembro/2026'
$config['custo_real_referencia'] = '';
