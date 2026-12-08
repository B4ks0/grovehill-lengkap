<?php

namespace App\Http\Controllers;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Funtime: sinkronisasi layar (laptop/proyektor) dengan HP admin/pengawas.
 * Tanpa database: satu sesi = satu entri cache (file) selama 12 jam.
 * Layar menjalankan permainan; HP admin mengirim perintah; HP pengawas hanya melihat.
 */
class FuntimeController extends Controller
{
    private const TTL = 43200; // 12 jam
    private const COMMANDS = ['theme', 'go', 'swap', 'back', 'again', 'ok', 'wrong', 'pass', 'turn', 'pause', 'plus', 'minus', 'win'];

    /** Beranda: daftar jenis permainan. */
    public function index()
    {
        return view('funtime.hub');
    }

    /** Permainan Duel Tebak Gambar (cara main -> pengaturan -> duel). */
    public function duel()
    {
        return view('funtime.duel', ['funtimeData' => $this->data()]);
    }

    public function phone(string $code)
    {
        $code = strtoupper($code);
        abort_unless(preg_match('/^[A-Z2-9]{6}$/', $code), 404);
        return view('funtime.hp', ['code' => $code, 'funtimeData' => $this->data()]);
    }

    /** Layar membuka sesi kontrol HP. */
    public function create(Request $request)
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) $code .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
        } while (Cache::has($this->key($code)));
        $session = [
            'token' => Str::random(40), 'admin' => Str::random(20), 'view' => Str::random(20),
            'state' => null, 'v' => 0, 'pushed' => 0, 'cmds' => [], 'seq' => 0, 'seen' => [], 'claimed' => false,
        ];
        Cache::put($this->key($code), $session, self::TTL);
        $entry = url('/funtime/admin') . '?c=' . $code;
        return response()->json([
            'code' => $code, 'token' => $session['token'],
            'entry_url' => $entry, 'entry_qr' => $this->qr($entry),
        ]);
    }

    /** HP: halaman untuk memasukkan kode dari layar. */
    public function enterPage(Request $request)
    {
        $c = strtoupper((string) $request->query('c', ''));
        return view('funtime.masuk', ['prefill' => preg_match('/^[A-Z2-9]{6}$/', $c) ? $c : '']);
    }

    /**
     * HP: masuk dengan kode. Admin hanya satu: begitu ada admin aktif, HP lain ditolak.
     * Bila HP admin hilang (tidak terlihat 20 detik), HP baru boleh mengambil alih;
     * kunci admin diganti sehingga HP lama kehilangan kendali.
     */
    public function enter(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|size:6', 'role' => 'required|in:admin,pengawas']);
        $code = strtoupper($data['code']);
        return $this->locked($code, function (array &$s) use ($data, $code) {
            $base = url('/funtime/hp/' . $code) . '?k=';
            if ($data['role'] === 'pengawas') return ['url' => $base . $s['view']];
            $seen = $s['seen']['admin'] ?? null;
            if (!empty($s['claimed']) && $seen !== null && $this->now() - $seen < 20000) {
                abort(409, 'Sudah ada HP admin yang memegang layar ini. Bila HP admin itu hilang atau mati, tunggu 20 detik lalu coba lagi.');
            }
            $s['claimed'] = true;
            $s['admin'] = Str::random(20);
            $s['seen']['admin'] = $this->now();
            return ['url' => $base . $s['admin']];
        });
    }

    /** Layar: kirim keadaan (bila berubah) dan ambil perintah baru. */
    public function sync(Request $request, string $code)
    {
        $data = $request->validate([
            'token' => 'required|string|size:40',
            'after' => 'required|integer|min:0',
            'state' => 'nullable|string|max:60000',
        ]);
        return $this->locked($code, function (array &$s) use ($data) {
            abort_unless(hash_equals($s['token'], $data['token']), 403);
            if (isset($data['state'])) {
                $state = json_decode($data['state'], true);
                abort_unless(is_array($state), 422);
                $s['state'] = $state; $s['v']++; $s['pushed'] = $this->now();
            }
            $s['seen']['layar'] = $this->now();
            $s['cmds'] = array_values(array_filter($s['cmds'], fn($c) => $c['seq'] > $data['after']));
            $now = $this->now();
            return [
                'now' => $now, 'cmds' => $s['cmds'],
                'hp' => ['admin' => isset($s['seen']['admin']) ? $now - $s['seen']['admin'] : null, 'pengawas' => isset($s['seen']['pengawas']) ? $now - $s['seen']['pengawas'] : null],
            ];
        });
    }

    /** HP: ambil keadaan terbaru (versi v). */
    public function watch(Request $request, string $code)
    {
        $data = $request->validate(['k' => 'required|string|size:20', 'v' => 'nullable|integer|min:0']);
        return $this->locked($code, function (array &$s) use ($data) {
            $role = $this->role($s, $data['k']);
            $s['seen'][$role] = $this->now();
            $now = $this->now();
            $out = ['now' => $now, 'v' => $s['v'], 'role' => $role, 'layar' => isset($s['seen']['layar']) ? $now - $s['seen']['layar'] : null];
            if ((int) ($data['v'] ?? -1) !== $s['v']) {
                $out['state'] = $s['state'];
                $out['pushed'] = $s['pushed'];
            }
            return $out;
        });
    }

    /** HP admin: kirim perintah ke layar. */
    public function command(Request $request, string $code)
    {
        $data = $request->validate([
            'k' => 'required|string|size:20',
            'type' => 'required|string|in:' . implode(',', self::COMMANDS),
            'arg' => 'nullable|integer|min:0|max:100',
            'v' => 'nullable|integer|min:0',
        ]);
        return $this->locked($code, function (array &$s) use ($data) {
            abort_unless($this->role($s, $data['k']) === 'admin', 403, 'Hanya admin yang bisa mengendalikan permainan.');
            $s['seq']++;
            $s['cmds'][] = ['seq' => $s['seq'], 't' => $this->now(), 'type' => $data['type'], 'arg' => $data['arg'] ?? null, 'v' => $data['v'] ?? null];
            $s['cmds'] = array_slice($s['cmds'], -40);
            $s['seen']['admin'] = $this->now();
            return ['ok' => true, 'seq' => $s['seq']];
        });
    }

    private function data(): array
    {
        $path = config('funtime.data_path') ?: resource_path('views/funtime/data.json');
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    private function role(array $s, string $k): string
    {
        if (hash_equals($s['admin'], $k)) return 'admin';
        if (hash_equals($s['view'], $k)) return 'pengawas';
        abort(403, 'Kendali admin sudah pindah ke HP lain, atau tautan ini tidak valid.');
    }

    private function locked(string $code, callable $fn)
    {
        $code = strtoupper($code);
        abort_unless(preg_match('/^[A-Z2-9]{6}$/', $code), 404);
        $key = $this->key($code);
        return Cache::lock($key . ':lock', 5)->block(3, function () use ($key, $fn) {
            $s = Cache::get($key);
            abort_unless(is_array($s), 404, 'Kode tidak ditemukan atau sesinya sudah berakhir. Periksa kode yang tampil di layar.');
            $out = $fn($s);
            Cache::put($key, $s, self::TTL);
            return response()->json($out)->header('Cache-Control', 'no-store');
        });
    }

    private function key(string $code): string
    {
        return 'funtime:' . $code;
    }

    private function now(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    private function qr(string $text): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd()));
        return preg_replace('/^<\?xml[^>]*>\s*/', '', $writer->writeString($text));
    }
}
