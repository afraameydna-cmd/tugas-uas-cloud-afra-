<?php
/**
 * Helper untuk modul "Gudang Produk Skincare".
 *
 * Konsep: satu S3 bucket = satu gudang/kategori (mis. "gudang-serum").
 * Setiap produk disimpan sebagai satu object JSON dengan Key berakhiran
 * ".json", berisi: nama, kategori, harga, stok, terjual, deskripsi.
 *
 * Riwayat penjualan disimpan di object khusus bernama SALES_LOG_KEY
 * (array JSON), satu bucket = satu buku catatan penjualan gudang itu.
 */

const SALES_LOG_KEY = '_riwayat_penjualan.json';

function isProductKey(string $key): bool
{
    return str_ends_with($key, '.json') && $key !== SALES_LOG_KEY;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'produk';
}

function formatRupiah($n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

/**
 * Menentukan bentuk kemasan & tema warna untuk ilustrasi produk berdasarkan
 * kategori. Karena tidak ada foto asli yang diunggah, kita render ilustrasi
 * vektor (botol/jar/tube) dengan shading & highlight agar terasa seperti
 * "product shot" alih-alih ikon datar.
 */
function productVisual(string $kategori): array
{
    $kategori = strtolower(trim($kategori));
    $map = [
        'serum'       => ['shape' => 'dropper', 'body' => '#1c8f82', 'liquid' => '#34d1bf', 'cap' => '#0e463f'],
        'essence'     => ['shape' => 'dropper', 'body' => '#c25f8c', 'liquid' => '#f0a3c1', 'cap' => '#6e2f47'],
        'sunscreen'   => ['shape' => 'tube',    'body' => '#f2a93b', 'liquid' => '#ffd27a', 'cap' => '#a86c14'],
        'moisturizer' => ['shape' => 'jar',     'body' => '#4d8ef2', 'liquid' => '#bcd6ff', 'cap' => '#2a5bb0'],
        'pelembab'    => ['shape' => 'jar',     'body' => '#4d8ef2', 'liquid' => '#bcd6ff', 'cap' => '#2a5bb0'],
        'toner'       => ['shape' => 'spray',   'body' => '#2a8fae', 'liquid' => '#a8e6f5', 'cap' => '#155a70'],
        'cleanser'    => ['shape' => 'pump',    'body' => '#5a49b8', 'liquid' => '#c7bdf7', 'cap' => '#2f2568'],
        'pembersih'   => ['shape' => 'pump',    'body' => '#5a49b8', 'liquid' => '#c7bdf7', 'cap' => '#2f2568'],
        'masker'      => ['shape' => 'tube',    'body' => '#2f9a5c', 'liquid' => '#9be8bb', 'cap' => '#15532f'],
        'mask'        => ['shape' => 'tube',    'body' => '#2f9a5c', 'liquid' => '#9be8bb', 'cap' => '#15532f'],
        'lip'         => ['shape' => 'lip',     'body' => '#c25f8c', 'liquid' => '#f0a3c1', 'cap' => '#3a3a3a'],
    ];
    foreach ($map as $key => $visual) {
        if ($kategori !== '' && str_contains($kategori, $key)) return $visual;
    }
    return ['shape' => 'dropper', 'body' => '#4a5a70', 'liquid' => '#8da0bd', 'cap' => '#26303e']; // default netral
}

/**
 * Render ilustrasi SVG produk (bentuk kemasan sesuai kategori) untuk dipakai
 * sebagai thumbnail kartu produk. $uid harus unik per kartu (mis. hash key
 * S3-nya) supaya definisi gradient tidak bentrok antar produk di halaman yang sama.
 */
function productVisualSvg(string $kategori, string $uid): string
{
    $v = productVisual($kategori);
    $uid = preg_replace('/[^a-zA-Z0-9]/', '', $uid);
    $gBody = "gb{$uid}";
    $gLiquid = "gl{$uid}";
    $gGlass = "gg{$uid}";

    $defs = "<defs>
        <linearGradient id=\"{$gBody}\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\">
          <stop offset=\"0\" stop-color=\"{$v['body']}\" stop-opacity=\"0.55\"/>
          <stop offset=\"1\" stop-color=\"{$v['body']}\" stop-opacity=\"0.95\"/>
        </linearGradient>
        <linearGradient id=\"{$gLiquid}\" x1=\"0\" y1=\"0\" x2=\"0\" y2=\"1\">
          <stop offset=\"0\" stop-color=\"{$v['liquid']}\" stop-opacity=\"0.9\"/>
          <stop offset=\"1\" stop-color=\"{$v['liquid']}\" stop-opacity=\"0.55\"/>
        </linearGradient>
        <linearGradient id=\"{$gGlass}\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"0\">
          <stop offset=\"0\" stop-color=\"#ffffff\" stop-opacity=\"0.35\"/>
          <stop offset=\"0.4\" stop-color=\"#ffffff\" stop-opacity=\"0.05\"/>
          <stop offset=\"1\" stop-color=\"#ffffff\" stop-opacity=\"0\"/>
        </linearGradient>
      </defs>";

    switch ($v['shape']) {
        case 'jar': // moisturizer: round jar with lid
            $body = "
              <ellipse cx=\"32\" cy=\"50\" rx=\"18\" ry=\"5\" fill=\"#000\" opacity=\"0.18\"/>
              <rect x=\"15\" y=\"24\" width=\"34\" height=\"24\" rx=\"6\" fill=\"url(#{$gBody})\" stroke=\"{$v['body']}\" stroke-width=\"1\"/>
              <rect x=\"15\" y=\"24\" width=\"14\" height=\"24\" rx=\"6\" fill=\"url(#{$gGlass})\"/>
              <rect x=\"13\" y=\"14\" width=\"38\" height=\"12\" rx=\"5\" fill=\"{$v['cap']}\" opacity=\"0.9\"/>
              <rect x=\"13\" y=\"14\" width=\"38\" height=\"4\" rx=\"2\" fill=\"#fff\" opacity=\"0.15\"/>";
            break;

        case 'tube': // sunscreen / mask: squeeze tube standing on cap
            $body = "
              <ellipse cx=\"32\" cy=\"56\" rx=\"9\" ry=\"3\" fill=\"#000\" opacity=\"0.18\"/>
              <path d=\"M22 14 L42 14 L38 50 Q32 55 26 50 Z\" fill=\"url(#{$gBody})\" stroke=\"{$v['body']}\" stroke-width=\"1\"/>
              <path d=\"M22 14 L28 14 L26 50 Q29 52.5 26 50Z\" fill=\"url(#{$gGlass})\"/>
              <rect x=\"24\" y=\"8\" width=\"16\" height=\"8\" rx=\"2\" fill=\"{$v['cap']}\"/>
              <rect x=\"26\" y=\"22\" width=\"12\" height=\"5\" rx=\"1.5\" fill=\"#fff\" opacity=\"0.7\"/>";
            break;

        case 'spray': // toner: bottle with spray trigger
            $body = "
              <ellipse cx=\"28\" cy=\"56\" rx=\"11\" ry=\"3\" fill=\"#000\" opacity=\"0.18\"/>
              <rect x=\"19\" y=\"24\" width=\"18\" height=\"32\" rx=\"4\" fill=\"url(#{$gBody})\" stroke=\"{$v['body']}\" stroke-width=\"1\"/>
              <rect x=\"19\" y=\"24\" width=\"7\" height=\"32\" rx=\"4\" fill=\"url(#{$gGlass})\"/>
              <rect x=\"24\" y=\"14\" width=\"8\" height=\"12\" fill=\"{$v['cap']}\"/>
              <path d=\"M32 16 L44 12 L44 16 L34 19 Z\" fill=\"{$v['cap']}\"/>
              <rect x=\"22\" y=\"6\" width=\"12\" height=\"8\" rx=\"2\" fill=\"{$v['cap']}\" opacity=\"0.85\"/>";
            break;

        case 'pump': // cleanser: pump bottle
            $body = "
              <ellipse cx=\"32\" cy=\"56\" rx=\"12\" ry=\"3\" fill=\"#000\" opacity=\"0.18\"/>
              <rect x=\"21\" y=\"22\" width=\"22\" height=\"34\" rx=\"5\" fill=\"url(#{$gBody})\" stroke=\"{$v['body']}\" stroke-width=\"1\"/>
              <rect x=\"21\" y=\"22\" width=\"9\" height=\"34\" rx=\"5\" fill=\"url(#{$gGlass})\"/>
              <rect x=\"26\" y=\"12\" width=\"12\" height=\"10\" rx=\"2\" fill=\"{$v['cap']}\"/>
              <rect x=\"29\" y=\"4\" width=\"6\" height=\"10\" rx=\"2\" fill=\"{$v['cap']}\"/>
              <rect x=\"25\" y=\"32\" width=\"14\" height=\"6\" rx=\"1.5\" fill=\"#fff\" opacity=\"0.6\"/>";
            break;

        case 'lip': // lip product: slim tube
            $body = "
              <ellipse cx=\"32\" cy=\"56\" rx=\"7\" ry=\"2.5\" fill=\"#000\" opacity=\"0.18\"/>
              <rect x=\"26\" y=\"30\" width=\"12\" height=\"26\" rx=\"3\" fill=\"url(#{$gBody})\" stroke=\"{$v['body']}\" stroke-width=\"1\"/>
              <path d=\"M27 30 L37 30 L34 16 Q32 12 30 16 Z\" fill=\"{$v['liquid']}\"/>
              <rect x=\"25\" y=\"8\" width=\"14\" height=\"10\" rx=\"2\" fill=\"{$v['cap']}\"/>";
            break;

        default: // dropper bottle: serum / essence
            $body = "
              <ellipse cx=\"32\" cy=\"56\" rx=\"11\" ry=\"3\" fill=\"#000\" opacity=\"0.18\"/>
              <rect x=\"21\" y=\"26\" width=\"22\" height=\"30\" rx=\"6\" fill=\"url(#{$gBody})\" stroke=\"{$v['body']}\" stroke-width=\"1\"/>
              <rect x=\"33\" y=\"32\" width=\"8\" height=\"18\" rx=\"3\" fill=\"url(#{$gLiquid})\"/>
              <rect x=\"21\" y=\"26\" width=\"9\" height=\"30\" rx=\"6\" fill=\"url(#{$gGlass})\"/>
              <rect x=\"26\" y=\"12\" width=\"12\" height=\"16\" rx=\"2\" fill=\"{$v['cap']}\"/>
              <rect x=\"29\" y=\"6\" width=\"6\" height=\"8\" rx=\"1.5\" fill=\"{$v['cap']}\" opacity=\"0.85\"/>";
            break;
    }

    return "<svg viewBox=\"0 0 64 64\" xmlns=\"http://www.w3.org/2000/svg\" class=\"product-thumb-svg\">{$defs}{$body}</svg>";
}

function defaultProduct(): array
{
    return [
        'nama'      => '',
        'kategori'  => '',
        'harga'     => 0,
        'stok'      => 0,
        'terjual'   => 0,
        'deskripsi' => '',
    ];
}

function readProduct($s3, string $bucket, string $key): ?array
{
    try {
        $obj = $s3->getObject(['Bucket' => $bucket, 'Key' => $key]);
        $data = json_decode((string) $obj['Body'], true);
        if (!is_array($data)) return null;
        return array_merge(defaultProduct(), $data);
    } catch (\Throwable $e) {
        return null;
    }
}

function writeProduct($s3, string $bucket, string $key, array $product): void
{
    $s3->putObject([
        'Bucket'      => $bucket,
        'Key'         => $key,
        'Body'        => json_encode($product, JSON_PRETTY_PRINT),
        'ContentType' => 'application/json',
    ]);
}

function readSalesLog($s3, string $bucket): array
{
    try {
        $obj = $s3->getObject(['Bucket' => $bucket, 'Key' => SALES_LOG_KEY]);
        $data = json_decode((string) $obj['Body'], true);
        return is_array($data) ? $data : [];
    } catch (\Throwable $e) {
        return [];
    }
}

function appendSalesLog($s3, string $bucket, array $entry): void
{
    $log = readSalesLog($s3, $bucket);
    $log[] = $entry;
    $s3->putObject([
        'Bucket'      => $bucket,
        'Key'         => SALES_LOG_KEY,
        'Body'        => json_encode($log, JSON_PRETTY_PRINT),
        'ContentType' => 'application/json',
    ]);
}

/** Ambang batas stok menipis */
const LOW_STOCK_THRESHOLD = 5;
