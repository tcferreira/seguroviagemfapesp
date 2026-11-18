<?php
/**
 * Gera versões otimizadas (AVIF, WebP e JPG) dos banners do hero.
 *
 * Uso (na raiz do projeto, na sua máquina — não no servidor):
 *   php scripts/otimizar-banner.php userfiles/banners/<arquivo>.png [outro.png ...]
 *
 * Requer no PATH: magick (ImageMagick 7), cwebp e avifenc
 *   brew install imagemagick webp libavif
 *
 * Saída:
 *   assets/img/hero/<hash>-<largura>.<avif|webp|jpg>
 *   assets/img/hero/manifest.json   (nome do arquivo original -> variantes)
 *
 * O nome das variantes leva o hash do conteúdo (cache-busting): podem ser
 * servidas com Cache-Control immutable. O helper banner_helper.php lê o
 * manifest; banner sem entrada no manifest é servido no formato original.
 *
 * Depois de rodar, suba a pasta assets/img/hero/ inteira para o servidor.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Larguras geradas. O banner ocupa 420 px no desktop e a largura da tela
// (menos 48 px de margem) até 768 px; 1280 cobre telas 2x e 3x.
const LARGURAS = [480, 768, 1280];

$raiz       = dirname(__DIR__);
$destino    = $raiz . '/assets/img/hero';
$manifesto  = $destino . '/manifest.json';
$arquivos   = array_slice($argv, 1);

if (!$arquivos) {
    fwrite(STDERR, "Uso: php scripts/otimizar-banner.php userfiles/banners/<arquivo> [...]\n");
    exit(1);
}

foreach (['magick', 'cwebp', 'avifenc'] as $bin) {
    exec('command -v ' . escapeshellarg($bin), $saida, $codigo);
    if ($codigo !== 0) {
        fwrite(STDERR, "Ferramenta não encontrada: {$bin}\n");
        exit(1);
    }
}

if (!is_dir($destino) && !mkdir($destino, 0755, true)) {
    fwrite(STDERR, "Não foi possível criar {$destino}\n");
    exit(1);
}

$dados = is_file($manifesto) ? json_decode(file_get_contents($manifesto), true) : [];
if (!is_array($dados)) {
    $dados = [];
}

function rodar($comando)
{
    exec($comando . ' 2>&1', $saida, $codigo);
    if ($codigo !== 0) {
        fwrite(STDERR, "Falhou: {$comando}\n" . implode("\n", $saida) . "\n");
        exit(1);
    }
}

foreach ($arquivos as $arquivo) {
    $info = @getimagesize($arquivo);
    if (!$info) {
        fwrite(STDERR, "Imagem inválida: {$arquivo}\n");
        exit(1);
    }
    list($larguraOriginal, $alturaOriginal) = $info;

    $hash     = substr(sha1_file($arquivo), 0, 12);
    $larguras = [];

    foreach (LARGURAS as $largura) {
        if ($largura > $larguraOriginal) {
            continue;
        }
        $base = "{$destino}/{$hash}-{$largura}";
        $png  = "{$base}.tmp.png";

        // PNG intermediário redimensionado (entrada para os encoders).
        rodar(sprintf('magick %s -resize %dx -strip %s', escapeshellarg($arquivo), $largura, escapeshellarg($png)));
        rodar(sprintf('magick %s -sampling-factor 4:2:0 -quality 78 -interlace JPEG %s', escapeshellarg($png), escapeshellarg("{$base}.jpg")));
        rodar(sprintf('cwebp -quiet -q 75 -m 6 %s -o %s', escapeshellarg($png), escapeshellarg("{$base}.webp")));
        rodar(sprintf('avifenc -q 55 -s 4 %s %s', escapeshellarg($png), escapeshellarg("{$base}.avif")));
        unlink($png);

        $larguras[] = $largura;
        printf(
            "%s  %4dw  avif %4d KB | webp %4d KB | jpg %4d KB\n",
            basename($arquivo),
            $largura,
            round(filesize("{$base}.avif") / 1024),
            round(filesize("{$base}.webp") / 1024),
            round(filesize("{$base}.jpg") / 1024)
        );
    }

    $dados[basename($arquivo)] = [
        'hash'     => $hash,
        'largura'  => $larguraOriginal,
        'altura'   => $alturaOriginal,
        'larguras' => $larguras,
    ];
}

ksort($dados);
file_put_contents($manifesto, json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
echo "Manifest atualizado: assets/img/hero/manifest.json\n";
