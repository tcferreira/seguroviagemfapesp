<?php
/**
 * Limpa o cache de página do site (application/cache) depois de qualquer POST
 * no admin, para que alterações de conteúdo apareçam na hora.
 *
 * O site guarda a home em cache (Home::index, $this->output->cache()). Os
 * arquivos de cache do CodeIgniter têm como nome um md5 de 32 caracteres;
 * só esses são apagados (index.html e .htaccess ficam).
 */
class LimparCacheSite
{
    public function limpar()
    {
        if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            return;
        }

        $pasta = dirname(FCPATH) . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR;
        $arquivos = glob($pasta . '*');
        if (!$arquivos) {
            return;
        }

        foreach ($arquivos as $arquivo) {
            if (is_file($arquivo) && preg_match('/^[a-f0-9]{32}$/', basename($arquivo))) {
                @unlink($arquivo);
            }
        }
    }
}
