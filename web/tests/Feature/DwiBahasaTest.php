<?php

namespace Tests\Feature;

use Tests\RefreshTestDatabase;
use Tests\TestCase;

/**
 * Halaman /en pernah 100% identik dengan versi Indonesia — duplikat isi yang
 * merugikan di mata Google, dan membingungkan pembaca. Empat kali pula teks
 * Indonesia bocor diam-diam ke sana setelah penyuntingan. Uji ini menjaganya.
 */
class DwiBahasaTest extends TestCase
{
    use RefreshTestDatabase;

    /** Kata yang mustahil muncul di halaman berbahasa Inggris. */
    private const KATA_INDONESIA = [
        ' dan ', ' yang ', ' dengan ', ' untuk ', ' tidak ', ' adalah ',
        ' bisa ', ' sudah ', ' juga ', 'Beranda', 'Biaya', 'Daftar Sekarang',
    ];

    /** Pasangan halaman: Indonesia => Inggris. */
    private function pasangan(): array
    {
        $pasangan = [
            '/'         => '/en',
            '/paket'    => '/en/paket',
            '/faq'      => '/en/faq',
            '/tentang'  => '/en/tentang',
            '/daftar'   => '/en/register',
        ];

        foreach (array_keys(config('grovehill_paket')) as $slug) {
            $pasangan['/paket/'.$slug] = '/en/paket/'.$slug;
        }

        return $pasangan;
    }

    /** Ambil teks yang benar-benar dibaca pengunjung, tanpa skrip dan gaya. */
    private function teksTampak(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        $html = preg_replace('#<(script|style|noscript)\b.*?</\1>#si', ' ', $html);
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $teks));
    }

    public function test_halaman_inggris_tidak_kebocoran_teks_indonesia(): void
    {
        foreach ($this->pasangan() as $en) {
            $teks = ' '.$this->teksTampak($en).' ';

            foreach (self::KATA_INDONESIA as $kata) {
                $this->assertStringNotContainsString(
                    $kata,
                    $teks,
                    "Teks Indonesia \"{$kata}\" bocor di {$en}"
                );
            }
        }
    }

    public function test_halaman_inggris_tidak_identik_dengan_versi_indonesia(): void
    {
        foreach ($this->pasangan() as $id => $en) {
            $teksId = $this->teksTampak($id);
            $teksEn = $this->teksTampak($en);

            $this->assertNotSame($teksId, $teksEn, "{$en} identik dengan {$id}");

            similar_text($teksId, $teksEn, $persen);
            $this->assertLessThan(
                80.0,
                $persen,
                sprintf('%s terlalu mirip dengan %s (%.1f%%) — kemungkinan belum diterjemahkan', $en, $id, $persen)
            );
        }
    }

    public function test_setiap_halaman_menautkan_ke_pasangan_bahasanya(): void
    {
        foreach ($this->pasangan() as $id => $en) {
            $this->get($id)->assertOk()->assertSee('href="'.$en.'"', false);
            $this->get($en)->assertOk()->assertSee('href="'.$id.'"', false);
        }
    }
}
