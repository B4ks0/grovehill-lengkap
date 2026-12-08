<?php

namespace Tests\Unit;

use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Fungsi pembantu murni — tidak menyentuh basis data. Yang diuji di sini
 * justru bagian yang berkali-kali diam-diam rusak: peta slug ID/EN dan
 * pemilihan teks per bahasa.
 */
class PembantuTest extends TestCase
{
    public function test_peta_slug_bolak_balik_konsisten(): void
    {
        foreach (gh_peta_slug() as $id => $en) {
            $this->assertSame($en, gh_slug_en($id), "slug EN untuk {$id}");
            $this->assertSame($id, gh_slug_id($en), "slug ID untuk {$en}");
        }
    }

    public function test_slug_tanpa_pemetaan_dibiarkan_apa_adanya(): void
    {
        foreach (['/faq', '/tentang', '/paket', '/paket/reguler', ''] as $path) {
            $this->assertSame($path, gh_slug_en($path));
            $this->assertSame($path, gh_slug_id($path));
        }
    }

    /**
     * gh_url menentukan bahasa dari path permintaan yang sedang berjalan
     * (bukan dari app()->getLocale()), jadi di sini requestnya dipalsukan.
     */
    private function padaPath(string $path): void
    {
        $this->app->instance('request', Request::create($path, 'GET'));
    }

    public function test_gh_url_di_halaman_indonesia(): void
    {
        $this->padaPath('/faq');

        $this->assertSame('/', gh_url('/'));
        $this->assertSame('/daftar', gh_url('/daftar'));
        $this->assertSame('/faq', gh_url('/faq'));
        $this->assertSame('/paket/reguler', gh_url('/paket/reguler'));
    }

    public function test_gh_url_di_halaman_inggris_memakai_slug_inggris(): void
    {
        $this->padaPath('/en/faq');

        $this->assertSame('/en', gh_url('/'));
        $this->assertSame('/en/register', gh_url('/daftar'));
        $this->assertSame('/en/faq', gh_url('/faq'));
        $this->assertSame('/en/paket/reguler', gh_url('/paket/reguler'));
    }

    public function test_gh_t_memilih_teks_sesuai_bahasa(): void
    {
        $nilai = ['id' => 'Paket Reguler', 'en' => 'Regular Package'];

        app()->setLocale('id');
        $this->assertSame('Paket Reguler', gh_t($nilai));

        app()->setLocale('en');
        $this->assertSame('Regular Package', gh_t($nilai));

        $this->assertSame('teks biasa', gh_t('teks biasa'));
    }

    public function test_format_rupiah(): void
    {
        $this->assertSame('Rp 150.000', grovehill_money(150000));
        $this->assertSame('Rp 0', grovehill_money(0));
        $this->assertSame('Rp 1.250.000', grovehill_money(1250000));
    }

    public function test_nomor_whatsapp_dinormalkan(): void
    {
        $this->assertSame('628123456789', grovehill_whatsapp_number('08123456789'));
        $this->assertSame('628123456789', grovehill_whatsapp_number('+62 812-3456-789'));
        $this->assertNull(grovehill_whatsapp_number(null));
        $this->assertNull(grovehill_whatsapp_number(''));
    }

    public function test_setiap_paket_punya_nama_dua_bahasa(): void
    {
        $paket = config('grovehill_paket');
        $this->assertNotEmpty($paket);

        foreach ($paket as $slug => $p) {
            foreach (['nama', 'judul_h1', 'nama_ld'] as $kunci) {
                $this->assertArrayHasKey($kunci, $p, "{$slug}.{$kunci}");
                foreach (['id', 'en'] as $bahasa) {
                    $this->assertArrayHasKey($bahasa, $p[$kunci], "{$slug}.{$kunci}.{$bahasa}");
                    $this->assertNotSame('', trim($p[$kunci][$bahasa]), "{$slug}.{$kunci}.{$bahasa} kosong");
                }
            }

            // 'nama' boleh sama di dua bahasa — "Starter" memang satu kata yang
            // sama. Tapi judul dan nama panjang selalu memuat kata "Paket" /
            // "Package", jadi kalau identik berarti ada yang lupa diterjemahkan.
            foreach (['judul_h1', 'nama_ld'] as $kunci) {
                $this->assertNotSame(
                    $p[$kunci]['id'],
                    $p[$kunci]['en'],
                    "{$slug}.{$kunci} sama persis di ID dan EN — kemungkinan lupa diterjemahkan"
                );
            }
        }
    }
}
