<?php

namespace Tests\Feature;

use Tests\RefreshTestDatabase;
use Tests\TestCase;

/**
 * Semua alamat publik harus hidup. Uji ini yang menangkap kalau sebuah
 * halaman mati diam-diam setelah rute atau slug diubah.
 */
class HalamanPublikTest extends TestCase
{
    use RefreshTestDatabase;

    /** Seluruh alamat publik, termasuk satu halaman per paket di dua bahasa. */
    private function alamatPublik(): array
    {
        $alamat = ['/', '/en', '/paket', '/en/paket', '/faq', '/en/faq',
                   '/tentang', '/en/tentang', '/daftar', '/en/register', '/sitemap.xml'];

        foreach (array_keys(config('grovehill_paket')) as $slug) {
            $alamat[] = '/paket/'.$slug;
            $alamat[] = '/en/paket/'.$slug;
        }

        return $alamat;
    }

    public function test_semua_alamat_publik_membalas_200(): void
    {
        foreach ($this->alamatPublik() as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), "Alamat gagal: {$url}");
        }
    }

    public function test_paket_yang_tidak_ada_membalas_404(): void
    {
        $this->get('/paket/tidak-ada-paket-ini')->assertNotFound();
        $this->get('/en/paket/tidak-ada-paket-ini')->assertNotFound();
    }

    public function test_setiap_paket_menampilkan_judulnya(): void
    {
        foreach (config('grovehill_paket') as $slug => $p) {
            $this->get('/paket/'.$slug)->assertOk()->assertSee($p['judul_h1']['id'], false);
            $this->get('/en/paket/'.$slug)->assertOk()->assertSee($p['judul_h1']['en'], false);
        }
    }
}
