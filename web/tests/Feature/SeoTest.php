<?php

namespace Tests\Feature;

use Tests\RefreshTestDatabase;
use Tests\TestCase;

/**
 * Aturan SEO yang pernah rusak diam-diam: judul kembar, canonical salah,
 * hreflang tidak timbal balik, dan remah roti yang beda antara markup
 * terstruktur dan yang kelihatan di layar.
 */
class SeoTest extends TestCase
{
    use RefreshTestDatabase;

    private const SITUS = 'https://grovehill.co.id';

    private function alamat(): array
    {
        $alamat = ['/', '/en', '/paket', '/en/paket', '/faq', '/en/faq',
                   '/tentang', '/en/tentang', '/daftar', '/en/register'];

        foreach (array_keys(config('grovehill_paket')) as $slug) {
            $alamat[] = '/paket/'.$slug;
            $alamat[] = '/en/paket/'.$slug;
        }

        return $alamat;
    }

    private function isi(string $url): string
    {
        return $this->get($url)->assertOk()->getContent();
    }

    private function tarik(string $html, string $pola): array
    {
        preg_match_all($pola, $html, $m);

        return $m[1] ?? [];
    }

    public function test_setiap_halaman_punya_satu_canonical_yang_menunjuk_dirinya(): void
    {
        foreach ($this->alamat() as $url) {
            $canon = $this->tarik(
                $this->isi($url),
                '#<link rel="canonical" href="([^"]+)"#i'
            );

            $this->assertCount(1, $canon, "Canonical di {$url}");
            $this->assertSame(
                self::SITUS.($url === '/' ? '/' : rtrim($url, '/')),
                $canon[0],
                "Canonical salah di {$url}"
            );
        }
    }

    public function test_canonical_tidak_pernah_membawa_query(): void
    {
        $canon = $this->tarik(
            $this->isi('/paket?utm_source=brosur&hal=2'),
            '#<link rel="canonical" href="([^"]+)"#i'
        );

        $this->assertSame([self::SITUS.'/paket'], $canon);
    }

    public function test_judul_dan_deskripsi_unik_di_semua_halaman(): void
    {
        $judul = $deskripsi = [];

        foreach ($this->alamat() as $url) {
            $html = $this->isi($url);

            $t = $this->tarik($html, '#<title>(.*?)</title>#si');
            $d = $this->tarik($html, '#<meta name="description" content="([^"]*)"#i');

            $this->assertCount(1, $t, "Judul di {$url}");
            $this->assertCount(1, $d, "Deskripsi di {$url}");
            $this->assertNotSame('', trim($d[0]), "Deskripsi kosong di {$url}");

            $judul[$url] = trim($t[0]);
            $deskripsi[$url] = trim($d[0]);
        }

        $judulKembar = array_keys(array_filter(array_count_values($judul), fn ($n) => $n > 1));
        $deskKembar  = array_keys(array_filter(array_count_values($deskripsi), fn ($n) => $n > 1));

        $this->assertSame([], $judulKembar, 'Judul kembar: '.implode(' | ', $judulKembar));
        $this->assertSame([], $deskKembar, 'Deskripsi kembar: '.implode(' | ', $deskKembar));
    }

    public function test_hreflang_timbal_balik(): void
    {
        foreach ($this->alamat() as $url) {
            $html = $this->isi($url);

            preg_match_all(
                '#<link rel="alternate" hreflang="([^"]+)" href="([^"]+)"#i',
                $html,
                $m,
                PREG_SET_ORDER
            );

            $peta = [];
            foreach ($m as $satu) {
                $peta[$satu[1]] = $satu[2];
            }

            $this->assertArrayHasKey('id', $peta, "hreflang id di {$url}");
            $this->assertArrayHasKey('en', $peta, "hreflang en di {$url}");
            $this->assertArrayHasKey('x-default', $peta, "hreflang x-default di {$url}");

            // Halaman pasangan harus menunjuk balik ke halaman ini.
            $pasangan = str_starts_with($url, '/en') ? $peta['id'] : $peta['en'];
            $balik = $this->tarik(
                $this->isi(parse_url($pasangan, PHP_URL_PATH)),
                '#<link rel="alternate" hreflang="'.(str_starts_with($url, '/en') ? 'en' : 'id').'" href="([^"]+)"#i'
            );

            $this->assertSame(
                [self::SITUS.($url === '/' ? '/' : rtrim($url, '/'))],
                $balik,
                "hreflang tidak timbal balik antara {$url} dan {$pasangan}"
            );
        }
    }

    public function test_remah_roti_terstruktur_sama_dengan_yang_terlihat(): void
    {
        foreach ($this->alamat() as $url) {
            $html = $this->isi($url);

            // Yang terlihat di layar.
            preg_match('#<nav aria-label="[^"]*"[^>]*>\s*<ol.*?</ol>#si', $html, $navm);
            $terlihat = [];
            if ($navm) {
                preg_match_all('#<(?:a|span)[^>]*>(.*?)</(?:a|span)>#si', $navm[0], $lm);
                foreach ($lm[1] ?? [] as $teks) {
                    $bersih = trim(html_entity_decode(strip_tags($teks), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($bersih !== '' && $bersih !== '›') {
                        $terlihat[] = $bersih;
                    }
                }
            }

            // Yang dikirim ke Google.
            $terstruktur = [];
            if (preg_match('#"@type":\s*"BreadcrumbList".*?"itemListElement":\s*(\[.*?\])\s*\}#si', $html, $bm)) {
                foreach (json_decode($bm[1], true) ?: [] as $item) {
                    $terstruktur[] = html_entity_decode((string) ($item['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
            }

            $this->assertSame(
                $terstruktur,
                $terlihat,
                "Remah roti beda antara markup dan tampilan di {$url}"
            );
        }
    }

    public function test_halaman_publik_boleh_diindeks(): void
    {
        foreach ($this->alamat() as $url) {
            $this->assertStringNotContainsString(
                'noindex',
                $this->isi($url),
                "Halaman publik {$url} malah dilarang diindeks"
            );
        }
    }
}
