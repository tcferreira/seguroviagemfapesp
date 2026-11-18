<?php (defined('BASEPATH')) or exit('No direct script access allowed');

/**
 * Banner do hero: <picture> responsivo (AVIF, WebP e JPG) a partir das
 * variantes geradas por scripts/otimizar-banner.php e listadas em
 * assets/img/hero/manifest.json.
 *
 * Banner sem entrada no manifest (ex.: trocado pelo admin e ainda não
 * otimizado) é servido no arquivo original, com width/height corretos.
 */

// Espaço ocupado pelo banner no layout: largura da tela menos as margens do
// .container (2 x 24 px) até 768 px; coluna fixa de 420 px acima disso.
defined('BANNER_SIZES') or define('BANNER_SIZES', '(max-width: 768px) calc(100vw - 48px), 420px');
defined('BANNER_SIZES_MOBILE') or define('BANNER_SIZES_MOBILE', 'calc(100vw - 48px)');

if (!function_exists('banner_manifest')) {
    function banner_manifest()
    {
        static $manifest = null;
        if ($manifest === null) {
            $arquivo  = FCPATH . 'assets/img/hero/manifest.json';
            $dados    = is_file($arquivo) ? json_decode(file_get_contents($arquivo), true) : null;
            $manifest = is_array($dados) ? $dados : [];
        }
        return $manifest;
    }
}

if (!function_exists('banner_variantes')) {
    /** Entrada do manifest para o arquivo original, ou null se não houver. */
    function banner_variantes($arquivo)
    {
        $manifest = banner_manifest();
        if ($arquivo === null || $arquivo === '' || empty($manifest[$arquivo]['larguras'])) {
            return null;
        }
        return $manifest[$arquivo];
    }
}

if (!function_exists('banner_srcset')) {
    function banner_srcset(array $variantes, $formato)
    {
        $partes = [];
        foreach ($variantes['larguras'] as $largura) {
            $partes[] = base_url("assets/img/hero/{$variantes['hash']}-{$largura}.{$formato}") . " {$largura}w";
        }
        return implode(', ', $partes);
    }
}

if (!function_exists('banner_mobile_diferente')) {
    /**
     * Arquivo mobile, quando ele é de fato outra imagem (art direction).
     * Se for o mesmo conteúdo do desktop, o srcset já resolve o mobile.
     */
    function banner_mobile_diferente($banner)
    {
        if (empty($banner->image_mobile) || $banner->image_mobile === $banner->image) {
            return null;
        }
        $desktop = banner_variantes($banner->image);
        $mobile  = banner_variantes($banner->image_mobile);
        if ($desktop && $mobile && $desktop['hash'] === $mobile['hash']) {
            return null;
        }
        return $banner->image_mobile;
    }
}

if (!function_exists('banner_picture')) {
    /**
     * @param object $banner      linha de app_banners
     * @param string $alt         texto alternativo
     * @param bool   $prioritario true só para o banner visível no carregamento (LCP)
     */
    function banner_picture($banner, $alt, $prioritario = false)
    {
        if (empty($banner) || empty($banner->image)) {
            return '';
        }

        $e        = function ($valor) { return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'); };
        $desktop  = banner_variantes($banner->image);
        $mobileArq = banner_mobile_diferente($banner);
        $html     = "<picture>\n";

        // Imagem mobile diferente da desktop (art direction).
        if ($mobileArq) {
            $mobile = banner_variantes($mobileArq);
            if ($mobile) {
                foreach (['avif' => 'image/avif', 'webp' => 'image/webp', 'jpg' => 'image/jpeg'] as $formato => $tipo) {
                    $html .= '<source media="(max-width: 768px)" type="' . $tipo . '" srcset="' . $e(banner_srcset($mobile, $formato)) . '" sizes="' . BANNER_SIZES_MOBILE . "\">\n";
                }
            } else {
                $html .= '<source media="(max-width: 768px)" srcset="' . $e(base_url('userfiles/banners/' . $mobileArq)) . "\">\n";
            }
        }

        $atributos = $prioritario
            ? 'fetchpriority="high" decoding="async"'
            : 'loading="lazy" decoding="async"';

        if ($desktop) {
            $maior   = max($desktop['larguras']);
            $largura = $maior;
            $altura  = (int) round($maior * $desktop['altura'] / $desktop['largura']);
            $padrao  = in_array(768, $desktop['larguras']) ? 768 : $maior;

            $html .= '<source type="image/avif" srcset="' . $e(banner_srcset($desktop, 'avif')) . '" sizes="' . BANNER_SIZES . "\">\n";
            $html .= '<source type="image/webp" srcset="' . $e(banner_srcset($desktop, 'webp')) . '" sizes="' . BANNER_SIZES . "\">\n";
            $html .= '<img src="' . $e(base_url("assets/img/hero/{$desktop['hash']}-{$padrao}.jpg")) . '"'
                   . ' srcset="' . $e(banner_srcset($desktop, 'jpg')) . '" sizes="' . BANNER_SIZES . '"'
                   . ' width="' . $largura . '" height="' . $altura . '"'
                   . ' alt="' . $e($alt) . '" ' . $atributos . ">\n";
        } else {
            // Sem variantes otimizadas: arquivo original do admin.
            $caminho = FCPATH . 'userfiles/banners/' . $banner->image;
            $medidas = is_file($caminho) ? @getimagesize($caminho) : false;
            $html .= '<img src="' . $e(base_url('userfiles/banners/' . $banner->image)) . '"'
                   . ($medidas ? ' width="' . $medidas[0] . '" height="' . $medidas[1] . '"' : '')
                   . ' alt="' . $e($alt) . '" ' . $atributos . ">\n";
        }

        return $html . '</picture>';
    }
}

if (!function_exists('banner_preload')) {
    /**
     * <link rel="preload"> do banner principal (AVIF). Só é emitido quando há
     * variantes otimizadas e não existe imagem mobile diferente.
     */
    function banner_preload($banner)
    {
        if (empty($banner) || empty($banner->image) || banner_mobile_diferente($banner)) {
            return '';
        }
        $desktop = banner_variantes($banner->image);
        if (!$desktop) {
            return '';
        }
        return '<link rel="preload" as="image" type="image/avif"'
             . ' imagesrcset="' . htmlspecialchars(banner_srcset($desktop, 'avif'), ENT_QUOTES, 'UTF-8') . '"'
             . ' imagesizes="' . BANNER_SIZES . '" fetchpriority="high">';
    }
}
