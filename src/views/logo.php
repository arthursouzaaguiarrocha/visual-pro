<?php
/**
 * Logo do sistema.
 *
 * Procura o arquivo da logo em public/assets, src/views, assets e public (nesta ordem de
 * pastas), seguindo a ordem de nomes abaixo. Basta colocar a imagem em QUALQUER uma dessas
 * pastas com um destes nomes. Para trocar a logo, use um nome que apareça antes na lista.
 *
 * Importante: este arquivo NÃO imprime nada ao ser incluído (só define as funções).
 */
if (!function_exists('logo_find')) {
    /**
     * @param bool $apenasRaster true = só PNG/JPG (o Dompdf do PDF não lê SVG/WebP)
     * @return array{path:string,mime:string,dir:string}|null
     */
    function logo_find(bool $apenasRaster = false): ?array
    {
        $root = dirname(__DIR__, 2);
        $dirs = [$root . '/public/assets', __DIR__, $root . '/assets', $root . '/public'];
        $mimes = [
            'jpeg' => 'image/jpeg', 'jpg' => 'image/jpeg', 'png' => 'image/png',
            'webp' => 'image/webp', 'svg' => 'image/svg+xml',
        ];
        $nomes = [
            'logo-visual.jpeg', 'logo-visual2.png', 'logo-visual2.jpg', 'logo-visual2.jpeg',
            'logo-visual.jpg', 'logo-visual.png', 'logo-visual.svg',
        ];

        $valido = static function (string $path, string $ext) use ($mimes, $apenasRaster): bool {
            if (!isset($mimes[$ext])) return false;
            if ($apenasRaster && in_array($ext, ['svg', 'webp'], true)) return false;
            return is_file($path) && is_readable($path) && filesize($path) > 0;
        };

        // 1) nomes conhecidos, na ordem de preferência
        foreach ($nomes as $nome) {
            $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
            foreach ($dirs as $dir) {
                $path = $dir . '/' . $nome;
                if ($valido($path, $ext)) {
                    return ['path' => $path, 'mime' => $mimes[$ext], 'dir' => $dir];
                }
            }
        }

        // 2) qualquer arquivo "logo*.ext" (o mais recente primeiro)
        $achados = [];
        foreach ($dirs as $dir) {
            foreach (array_keys($mimes) as $ext) {
                foreach (glob($dir . '/logo*.' . $ext) ?: [] as $path) {
                    if ($valido($path, $ext)) $achados[$path] = ['path' => $path, 'mime' => $mimes[$ext], 'dir' => $dir];
                }
            }
        }
        if ($achados) {
            uasort($achados, static fn($a, $b) => filemtime($b['path']) <=> filemtime($a['path']));
            return reset($achados);
        }
        return null;
    }
}

if (!function_exists('logo_src')) {
    /** Valor para usar em <img src="...">. Nunca devolve caminho de disco. */
    function logo_src(): string
    {
        static $cache = null;
        if ($cache !== null) return $cache;

        $f = logo_find();
        if ($f !== null) {
            $publicDir = dirname(__DIR__, 2) . '/public/';
            // Arquivo grande dentro de /public: serve por URL (o navegador guarda em cache).
            if (filesize($f['path']) > 150000 && str_starts_with($f['path'], $publicDir) && function_exists('public_url')) {
                return $cache = public_url(substr($f['path'], strlen($publicDir)));
            }
            // Caso comum: embute na página, sem depender da pasta pública do servidor.
            return $cache = 'data:' . $f['mime'] . ';base64,' . base64_encode((string) file_get_contents($f['path']));
        }

        error_log('[Visual Pro] Logo não encontrada (procurei em public/assets, src/views, assets e public).');
        // Marca provisória (nunca fica imagem quebrada)
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="220" height="64" viewBox="0 0 220 64">'
            . '<rect width="220" height="64" rx="12" fill="#1f2937"/>'
            . '<text x="110" y="40" text-anchor="middle" font-family="Arial,sans-serif" font-size="24" font-weight="700" fill="#ffffff">Visual Pro</text></svg>';
        return $cache = 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
    }
}
