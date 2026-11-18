<?php (defined('BASEPATH')) or exit('No direct script access allowed');

if (!function_exists('asset_url')) {
    /**
     * URL de arquivo estático com cache-busting (?v=<data de modificação>).
     * /assets e /userfiles são servidos com cache de 1 ano (immutable), então
     * um arquivo substituído com o mesmo nome precisa mudar de URL.
     */
    function asset_url($relativo)
    {
        $relativo = ltrim($relativo, '/');
        $caminho  = FCPATH . $relativo;
        $url      = base_url($relativo);
        return is_file($caminho) ? $url . '?v=' . base_convert((string) filemtime($caminho), 10, 36) : $url;
    }
}

if (!function_exists('img_dimensoes')) {
    /**
     * Atributos width/height de uma imagem local (caminho relativo à raiz do
     * site), para o navegador reservar o espaço e evitar CLS.
     * Retorna string vazia se o arquivo não existir.
     */
    function img_dimensoes($relativo)
    {
        $caminho = FCPATH . ltrim($relativo, '/');
        $medidas = is_file($caminho) ? @getimagesize($caminho) : false;
        return $medidas ? ' width="' . $medidas[0] . '" height="' . $medidas[1] . '"' : '';
    }
}
