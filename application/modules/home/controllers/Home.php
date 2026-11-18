<?php (defined('BASEPATH')) or exit('No direct script access allowed');

class Home extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        // Carregar todos os dados da LP
        $data = [];

        // Configurações gerais
        $data['configs'] = $this->get_all_configs();
        $data['company'] = $this->company;

        // S1 - Hero / Banners
        $data['banners'] = $this->db->where('status', 1)->order_by('order_by', 'ASC')->order_by('id', 'ASC')->get('app_banners')->result();

        // S2 - Números de Autoridade
        $data['autoridade'] = $this->db->where('status', 1)->order_by('order_by', 'ASC')->get('app_autoridade')->result();

        // Seguradoras Parceiras
        $data['seguradoras'] = $this->db->where('status', 1)->order_by('order_by', 'ASC')->get('app_seguradoras')->result();

        // S5 - Tabela de Valores
        $data['valores'] = $this->db->where('status', 1)->order_by('order_by', 'ASC')->get('app_valores')->result();

        // S7 - Depoimentos
        $data['depoimentos'] = $this->db->where('status', 1)->order_by('order_by', 'ASC')->get('app_depoimentos')->result();

        // S8 - FAQ
        $data['faq'] = $this->db->where('status', 1)->order_by('order_by', 'ASC')->order_by('id', 'ASC')->get('app_faq')->result();

        // WhatsApp
        $whatsapp = isset($data['configs']['whatsapp_numero']) ? $data['configs']['whatsapp_numero'] : '';
        $msg = isset($data['configs']['whatsapp_mensagem']) ? $data['configs']['whatsapp_mensagem'] : 'Olá, tenho uma bolsa FAPESP e preciso de orientação sobre o seguro viagem';
        $data['whatsapp_link'] = 'https://wa.me/' . preg_replace('/\D/', '', $whatsapp) . '?text=' . urlencode($msg);

        // Custo real de apólices (C8): só aparece quando os valores forem preenchidos
        $this->config->load('custo_real');
        $linhas     = $this->config->item('custo_real_linhas');
        $referencia = trim((string) $this->config->item('custo_real_referencia'));
        $data['custo_real'] = (!empty($linhas) && $referencia !== '')
            ? ['linhas' => $linhas, 'referencia' => $referencia]
            : null;

        $data['jsonld'] = $this->jsonld($data['company'], $data['faq']);

        $this->load->helper(['banner', 'imagem']);
        $this->load->view('home', $data);

        // Cache de página (HTML servido como estático pelo CodeIgniter).
        // Só no domínio de produção; o admin apaga o cache a cada POST
        // (admin/hooks/LimparCacheSite.php). CACHE_PAGINA_MINUTOS=0 desliga.
        $minutos = get_environment('CACHE_PAGINA_MINUTOS');
        $minutos = ($minutos === false) ? 60 : (int) $minutos;
        if ($minutos > 0 && $this->config->item('base_url') === SITE_URL_CANONICA) {
            $this->output->cache($minutos);
        }
    }

    /**
     * JSON-LD único (@graph): WebSite, InsuranceAgency, Person (autor), WebPage
     * e FAQPage. O FAQPage é gerado das mesmas linhas de app_faq que o FAQ
     * visível, então perguntas e respostas são sempre idênticas.
     * Sem AggregateRating/Review: avaliações do próprio site são self-serving.
     */
    private function jsonld($company, array $faq)
    {
        $url = SITE_URL_CANONICA;

        $perguntas = [];
        foreach ($faq as $f) {
            $perguntas[] = [
                '@type'          => 'Question',
                'name'           => $f->pergunta,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->resposta],
            ];
        }

        $grafo = [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'      => 'WebSite',
                    '@id'        => $url . '#website',
                    'url'        => $url,
                    'name'       => 'Seguro Viagem FAPESP',
                    'inLanguage' => 'pt-BR',
                    'publisher'  => ['@id' => $url . '#org'],
                ],
                [
                    '@type'       => 'InsuranceAgency',
                    '@id'         => $url . '#org',
                    'name'        => 'Otripulante Seguro Viagem',
                    'url'         => 'https://otripulante.com/',
                    'logo'        => $url . 'assets/img/logos/otripulante.png',
                    'foundingDate' => '2011',
                    'telephone'   => '+55-51-98300-2290',
                    'address'     => [
                        '@type'           => 'PostalAddress',
                        'streetAddress'   => 'Rod. José Carlos Daux, 4150 – ACATE, salas 1-2 – Saco Grande',
                        'addressLocality' => 'Florianópolis',
                        'addressRegion'   => 'SC',
                        'postalCode'      => '88032-005',
                        'addressCountry'  => 'BR',
                    ],
                    'areaServed'  => 'BR',
                    'sameAs'      => [
                        'https://otripulante.com/',
                        'https://www.instagram.com/otripulanteviagens/',
                        'https://g.page/r/CVhaaldE_dqbEBM',
                    ],
                ],
                [
                    '@type'     => 'Person',
                    '@id'       => $url . '#autor',
                    'name'      => 'Nicolas Ramos de Aguiar',
                    'jobTitle'  => 'Corretor de Seguros – SUSEP 10.2051752.1',
                    'worksFor'  => ['@id' => $url . '#org'],
                ],
                [
                    '@type'        => 'WebPage',
                    '@id'          => $url . '#webpage',
                    'url'          => $url,
                    'name'         => $company->meta_title,
                    'isPartOf'     => ['@id' => $url . '#website'],
                    'about'        => ['@id' => $url . '#org'],
                    'author'       => ['@id' => $url . '#autor'],
                    'reviewedBy'   => ['@id' => $url . '#autor'],
                    'dateModified' => SITE_DATA_ATUALIZACAO,
                    'inLanguage'   => 'pt-BR',
                ],
                [
                    '@type'      => 'FAQPage',
                    '@id'        => $url . '#faq',
                    'mainEntity' => $perguntas,
                ],
            ],
        ];

        // JSON_HEX_TAG: impede que "</script>" em algum texto feche a tag.
        return json_encode($grafo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /**
     * /sitemap.xml — uma única URL (a home canônica), com lastmod igual à data
     * de atualização do conteúdo (SITE_DATA_ATUALIZACAO).
     */
    public function sitemap()
    {
        // Só responde pela URL pública /sitemap.xml (não por /home/sitemap).
        if ($this->uri->uri_string() !== 'sitemap.xml') {
            show_404();
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
             . "  <url>\n"
             . '    <loc>' . SITE_URL_CANONICA . "</loc>\n"
             . '    <lastmod>' . SITE_DATA_ATUALIZACAO . "</lastmod>\n"
             . "  </url>\n"
             . "</urlset>\n";

        $this->output
            ->set_content_type('application/xml', 'UTF-8')
            ->set_output($xml);
    }

    /**
     * Recebe lead via AJAX (seção 9 - CTA final)
     */
    public function lead()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        $data = [
            'nome'             => $this->input->post('nome'),
            'email'            => $this->input->post('email'),
            'telefone'         => $this->input->post('telefone'),
            'modalidade_bolsa' => $this->input->post('modalidade_bolsa'),
            'pais_destino'     => $this->input->post('pais_destino'),
            'duracao'          => $this->input->post('duracao'),
            'mensagem'         => $this->input->post('mensagem'),
            'origem'           => 'landing-page',
            'status'           => 'novo'
        ];

        $this->db->insert('app_leads', $data);

        $this->toJson([
            'status'  => 'success',
            'message' => 'Recebemos seu contato! Em breve um especialista entrará em contato.'
        ]);
    }
}
