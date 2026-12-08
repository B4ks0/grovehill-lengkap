<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class Class1BPresentationController extends Controller
{
    private function statePath(): string
    {
        return storage_path('app/private/class1b-daily-activities-state.json');
    }

    private function tokenPath(): string
    {
        return storage_path('app/private/class1b-daily-activities-remote-token.txt');
    }

    private function authorized(string $token): void
    {
        $stored = @file_get_contents($this->tokenPath());
        abort_unless($stored !== false && hash_equals(trim($stored), $token), 404);
    }

    private function defaultState(): array
    {
        return [
            'slide' => 0, 'mood' => -1, 'focused' => -1, 'meaning' => false,
            'action' => 0, 'sentence' => 0, 'challenge' => false,
            'writingAnswers' => false, 'guessOrder' => [0, 1, 2, 3, 4, 5],
            'guessIndex' => 0, 'guessRevealed' => false,
            'scoreA' => 0, 'scoreB' => 0, 'reviewExample' => false,
            'elapsed' => 0,
        ];
    }

    private function readState(): array
    {
        $path = $this->statePath();
        if (! is_file($path)) {
            return ['revision' => 0, 'state' => $this->defaultState()];
        }
        $file = fopen($path, 'rb');
        if (! $file) {
            return ['revision' => 0, 'state' => $this->defaultState()];
        }
        try {
            flock($file, LOCK_SH);
            $data = json_decode(stream_get_contents($file), true);
            return is_array($data) && isset($data['revision'], $data['state'])
                ? $data : ['revision' => 0, 'state' => $this->defaultState()];
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }

    public function display(): View
    {
        return view('class-1b-daily-activities', ['remoteMode' => false]);
    }

    public function remote(string $token): View
    {
        $this->authorized($token);
        return view('class-1b-daily-activities', ['remoteMode' => true, 'remoteToken' => $token]);
    }

    public function state(): JsonResponse
    {
        return response()->json($this->readState())->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request, string $token): JsonResponse
    {
        $this->authorized($token);
        $raw = $request->input('state');
        abort_unless(is_array($raw), 422);
        $int = static fn (string $key, int $min, int $max, int $default): int =>
            isset($raw[$key]) && filter_var($raw[$key], FILTER_VALIDATE_INT) !== false
                ? max($min, min($max, (int) $raw[$key])) : $default;
        $bool = static fn (string $key): bool => ! empty($raw[$key]);
        $order = $raw['guessOrder'] ?? [];
        if (! is_array($order) || count($order) !== 6 || array_keys($order) !== range(0, 5)) {
            $order = [0, 1, 2, 3, 4, 5];
        }
        $order = array_map('intval', $order);
        $sorted = $order;
        sort($sorted);
        if ($sorted !== range(0, 5)) {
            $order = [0, 1, 2, 3, 4, 5];
        }
        $state = [
            'slide' => $int('slide', 0, 8, 0),
            'mood' => $int('mood', -1, 2, -1),
            'focused' => $int('focused', -1, 5, -1),
            'meaning' => $bool('meaning'),
            'action' => $int('action', 0, 5, 0),
            'sentence' => $int('sentence', 0, 5, 0),
            'challenge' => $bool('challenge'),
            'writingAnswers' => $bool('writingAnswers'),
            'guessOrder' => $order,
            'guessIndex' => $int('guessIndex', 0, 5, 0),
            'guessRevealed' => $bool('guessRevealed'),
            'scoreA' => $int('scoreA', 0, 999, 0),
            'scoreB' => $int('scoreB', 0, 999, 0),
            'reviewExample' => $bool('reviewExample'),
            'elapsed' => $int('elapsed', 0, 86400, 0),
        ];
        $path = $this->statePath();
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0770, true);
        }
        $file = fopen($path, 'c+b');
        abort_unless($file, 503);
        try {
            flock($file, LOCK_EX);
            rewind($file);
            $previous = json_decode(stream_get_contents($file), true);
            $revision = (int) ($previous['revision'] ?? 0) + 1;
            $data = ['revision' => $revision, 'state' => $state];
            rewind($file);
            ftruncate($file, 0);
            fwrite($file, json_encode($data, JSON_UNESCAPED_SLASHES));
            fflush($file);
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }
}
