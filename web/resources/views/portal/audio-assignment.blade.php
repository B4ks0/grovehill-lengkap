<x-layouts.app title="Tugas Audio - Grovehill LMS">
@php
    $submitted = $submission !== null && $submission->submitted_at !== null;   // draf (submitted_at NULL) BUKAN pengumpulan
    $expiresAt = $assignment->published_at?->addDays($assignment->publication_days);
    $submissionFileUrl = null;
    $recordingLimitMinutes = min(max((int) ($assignment->estimated_minutes ?: 1), 1), 7);
    $recordingLimitSeconds = $recordingLimitMinutes * 60;
    // teks instruksi tanpa marker sumber materi (marker ditampilkan terpisah lewat partial 'sumber-materi')
    $briefText = trim(preg_replace('/\s*\[\[\s*sumber\s*\|\s*\d+\s*\|\s*[^\]]+?\s*\]\]\s*/u', ' ', $assignment->brief ?? ''));

    if ($submitted && $submission?->file_path) {
        $submissionFilePath = trim((string) $submission->file_path);
        // Use the auth-gated serve route for private audio files
        $submissionFileUrl = preg_match('/^https?:\/\//i', $submissionFilePath)
            ? $submissionFilePath
            : route('portal.submissions.audio', $submission);
    }
@endphp

<section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
    <a href="{{ route('portal.assignments') }}" class="inline-flex items-center text-sm font-black text-[color:var(--gh-muted)]">
        ← Kembali
    </a>

    <div class="mt-4 overflow-hidden rounded-[24px] border border-[var(--gh-line)] bg-white shadow-sm">
        <div class="bg-cyan-50 px-4 py-4 sm:px-5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="gh-pill bg-cyan-100 px-2 py-0.5 text-[10px] font-black text-cyan-700">Audio</span>
                <span class="gh-pill px-2 py-0.5 text-[10px] font-black {{ $submitted ? 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]' : 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]' }}">
                    {{ $submitted ? 'Sudah dikirim' : 'Belum dikerjakan' }}
                </span>
                @if ($expiresAt && ! $submitted)
                    <span class="text-xs font-bold text-cyan-700">Berakhir {{ $expiresAt->locale('id')->translatedFormat('d M Y') }}</span>
                @endif
                <span class="text-xs font-bold text-cyan-700">Limit rekaman {{ $recordingLimitMinutes }} menit</span>
            </div>
            <h1 class="mt-3 text-2xl font-black leading-tight text-[color:var(--gh-ink)]">{{ $assignment->title }}</h1>
            <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">{{ $briefText }}</p>
        </div>

        @if (session('status'))
            <div class="border-t border-[var(--gh-line)] bg-[var(--gh-mint)] px-4 py-3 text-sm font-bold text-[color:var(--gh-green-dark)]">
                {{ session('status') }}
            </div>
        @endif

        <div class="px-4 pt-4 sm:px-5">
            @include('portal.partials.sumber-materi')
        </div>

        @if ($submitted)
            <div class="space-y-4 px-4 py-5 sm:px-5">
                <div class="rounded-[18px] bg-[var(--gh-mint)] p-4">
                    <p class="text-xs font-black uppercase text-[color:var(--gh-green-dark)]">Rekamanmu</p>
                    @if ($submissionFileUrl)
                        <audio class="mt-3 w-full" controls preload="metadata" src="{{ $submissionFileUrl }}"></audio>
                    @endif
                    @if ($submission->response)
                        <p class="mt-3 text-sm leading-6 text-[color:var(--gh-body)]">{{ $submission->response }}</p>
                    @endif
                </div>
            </div>
        @else
            <form id="audio-assignment-form" method="POST" action="{{ route('submissions.store') }}" enctype="multipart/form-data" class="space-y-4 px-4 py-5 sm:px-5">
                @csrf
                <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
                <input id="audio-file-input" class="sr-only" type="file" name="audio_file" accept="audio/*,.webm,.weba,.m4a,.mp3,.wav,.ogg,.aac,.mp4">

                @error('audio_file')
                    <p class="rounded-[12px] bg-red-50 px-3 py-2 text-xs font-bold text-red-600">{{ $message }}</p>
                @enderror

                @include('portal.partials.assignment-rules', ['type' => 'audio'])

                <div class="rounded-[22px] border border-cyan-100 bg-cyan-50 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p id="recording-status" class="text-sm font-black text-cyan-800">Siap merekam, limit {{ $recordingLimitMinutes }} menit</p>
                            <p id="recording-timer" class="mt-1 font-mono text-3xl font-black text-[color:var(--gh-ink)]">00:00</p>
                        </div>
                        <div id="recording-dot" class="h-4 w-4 rounded-full bg-cyan-300"></div>
                    </div>

                    <canvas id="wave-canvas" class="mt-4 h-28 w-full rounded-[18px]" style="background:#1c1c1e" height="112"></canvas>

                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <button id="audio-start-btn" type="button" onclick="ghStartAudioRecording()"
                                class="rounded-full bg-cyan-600 px-4 py-3 text-xs font-black text-white">
                            Start record
                        </button>
                        <button id="audio-stop-btn" type="button" onclick="ghStopAudioRecording()" disabled
                                class="rounded-full bg-slate-200 px-4 py-3 text-xs font-black text-slate-500">
                            Stop
                        </button>
                        <button id="audio-reset-btn" type="button" onclick="ghResetAudioRecording()" disabled
                                class="rounded-full border border-[var(--gh-line)] px-4 py-3 text-xs font-black text-[color:var(--gh-body)]">
                            Ulangi
                        </button>
                        <label for="audio-file-input"
                               class="cursor-pointer rounded-full border border-[var(--gh-line)] bg-white px-4 py-3 text-center text-xs font-black text-[color:var(--gh-body)]">
                            Upload
                        </label>
                    </div>

                    <audio id="audio-preview" class="mt-4 hidden w-full" controls preload="metadata"></audio>
                </div>

                <textarea class="input min-h-24 text-sm" name="response"
                          placeholder="Catatan untuk teacher (opsional)."></textarea>

                <button type="button" onclick="ghSubmitAudioAssignment()" class="gh-btn-green w-full py-3 text-sm">
                    Kirim rekaman
                </button>
            </form>
        @endif
    </div>
</section>

@unless ($submitted)
<script>
let ghAudioRecorder = null;
let ghAudioChunks = [];
let ghAudioStream = null;
let ghAudioContext = null;
let ghAudioAnalyser = null;
let ghWaveAnimation = null;
let ghTimerInterval = null;
let ghLimitTimeout = null;
let ghRecordingStartedAt = null;
let ghStoppedByLimit = false;
let ghAudioReady = false;
let ghSamples = [];          // amplitude history [0..1] captured during recording
let ghSampleInterval = null; // setInterval for sample capture
let ghPlaybackFrac = 1.0;    // 0..1 — red playhead position during preview
const GH_AUDIO_LIMIT_SECONDS = {{ $recordingLimitSeconds }};
const GH_AUDIO_LIMIT_LABEL = '{{ $recordingLimitMinutes }} menit';
const ghWaveCanvas = document.getElementById('wave-canvas');
const ghWaveCtx = ghWaveCanvas ? ghWaveCanvas.getContext('2d') : null;

// ── Waveform constants ────────────────────────────────────────────────────────
const GH_WF_BG       = '#1c1c1e';
const GH_WF_BAR_ON   = 'rgba(255,255,255,0.82)';
const GH_WF_BAR_OFF  = 'rgba(255,255,255,0.22)';
const GH_WF_HEAD     = '#ef4444';  // red playhead
const GH_WF_BAR_W    = 2;          // bar width px
const GH_WF_GAP      = 1;          // gap between bars px

document.addEventListener('DOMContentLoaded', function () {
    ghDrawIdleWave();
    const audioInput = document.getElementById('audio-file-input');
    if (!audioInput) return;

    audioInput.addEventListener('change', function () {
        const file = audioInput.files && audioInput.files[0];
        if (!file) return;
        ghAudioReady = false;
        ghValidateUploadedAudio(file);
    });
});

function ghSetStatus(text, tone = 'muted') {
    const status = document.getElementById('recording-status');
    const dot = document.getElementById('recording-dot');
    if (status) {
        status.textContent = text;
        status.className = 'text-sm font-black ' + (tone === 'error' ? 'text-red-600' : tone === 'recording' ? 'text-red-600' : tone === 'ok' ? 'text-cyan-800' : 'text-cyan-800');
    }
    if (dot) {
        dot.className = 'h-4 w-4 rounded-full ' + (tone === 'recording' ? 'animate-pulse bg-red-500' : tone === 'ok' ? 'bg-cyan-500' : tone === 'error' ? 'bg-red-400' : 'bg-cyan-300');
    }
}

function ghSetButtons(isRecording, hasAudio) {
    document.getElementById('audio-start-btn').disabled = isRecording;
    document.getElementById('audio-stop-btn').disabled = !isRecording;
    document.getElementById('audio-reset-btn').disabled = isRecording || !hasAudio;
}

function ghStartTimer() {
    ghRecordingStartedAt = Date.now();
    ghUpdateTimer();
    ghTimerInterval = window.setInterval(ghUpdateTimer, 250);
    ghLimitTimeout = window.setTimeout(function () {
        if (ghAudioRecorder && ghAudioRecorder.state === 'recording') {
            ghStoppedByLimit = true;
            ghSetStatus('Limit ' + GH_AUDIO_LIMIT_LABEL + ' tercapai. Rekaman dihentikan otomatis.', 'ok');
            ghStopAudioRecording();
        }
    }, GH_AUDIO_LIMIT_SECONDS * 1000);
}

function ghStopTimer() {
    if (ghTimerInterval) window.clearInterval(ghTimerInterval);
    if (ghLimitTimeout) window.clearTimeout(ghLimitTimeout);
    ghTimerInterval = null;
    ghLimitTimeout = null;
}

function ghUpdateTimer() {
    const timer = document.getElementById('recording-timer');
    if (!timer || !ghRecordingStartedAt) return;
    const seconds = Math.floor((Date.now() - ghRecordingStartedAt) / 1000);
    if (seconds >= GH_AUDIO_LIMIT_SECONDS && ghAudioRecorder && ghAudioRecorder.state === 'recording') {
        ghStoppedByLimit = true;
        ghSetStatus('Limit ' + GH_AUDIO_LIMIT_LABEL + ' tercapai. Rekaman dihentikan otomatis.', 'ok');
        ghStopAudioRecording();
    }
    const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
    const secs = String(seconds % 60).padStart(2, '0');
    timer.textContent = mins + ':' + secs;
}

function ghResetTimer() {
    ghRecordingStartedAt = null;
    const timer = document.getElementById('recording-timer');
    if (timer) timer.textContent = '00:00';
}

function ghResizeWaveCanvas() {
    if (!ghWaveCanvas || !ghWaveCtx) return;
    const ratio = window.devicePixelRatio || 1;
    const rect = ghWaveCanvas.getBoundingClientRect();
    const nw = Math.max(1, Math.floor(rect.width  * ratio));
    const nh = Math.max(1, Math.floor(rect.height * ratio));
    if (ghWaveCanvas.width !== nw || ghWaveCanvas.height !== nh) {
        ghWaveCanvas.width  = nw;
        ghWaveCanvas.height = nh;
        ghWaveCtx.setTransform(ratio, 0, 0, ratio, 0, 0);
    }
}

// Draw dark-theme bar waveform with red playhead.
// samples  : float[] amplitude values 0..1
// headFrac : 0..1 — where the red vertical line sits (1 = far right)
function ghDrawBars(samples, headFrac) {
    if (!ghWaveCanvas || !ghWaveCtx) return;
    ghResizeWaveCanvas();
    const W    = ghWaveCanvas.getBoundingClientRect().width;
    const H    = ghWaveCanvas.getBoundingClientRect().height;
    const step = GH_WF_BAR_W + GH_WF_GAP;
    const headX = Math.round(Math.min(Math.max(headFrac, 0), 1) * W);

    // Background
    ghWaveCtx.fillStyle = GH_WF_BG;
    ghWaveCtx.fillRect(0, 0, W, H);

    if (samples.length === 0) {
        // Idle: dim horizontal line
        ghWaveCtx.strokeStyle = GH_WF_BAR_OFF;
        ghWaveCtx.lineWidth   = 1;
        ghWaveCtx.beginPath();
        ghWaveCtx.moveTo(0,   H / 2);
        ghWaveCtx.lineTo(W,   H / 2);
        ghWaveCtx.stroke();
    } else {
        const numBars = Math.floor(W / step);
        for (let i = 0; i < numBars; i++) {
            const x    = i * step;
            const frac = numBars > 1 ? i / (numBars - 1) : 0;
            const sIdx = Math.round(frac * (samples.length - 1));
            const amp  = samples[sIdx] ?? 0;
            const bH   = Math.max(2, amp * H * 0.86);
            const y    = (H - bH) / 2;
            ghWaveCtx.fillStyle = (x <= headX) ? GH_WF_BAR_ON : GH_WF_BAR_OFF;
            ghWaveCtx.fillRect(x, y, GH_WF_BAR_W, bH);
        }
    }

    // Red playhead line (always shown during / after recording)
    if (samples.length > 0) {
        ghWaveCtx.strokeStyle = GH_WF_HEAD;
        ghWaveCtx.lineWidth   = 2;
        ghWaveCtx.beginPath();
        ghWaveCtx.moveTo(headX, 0);
        ghWaveCtx.lineTo(headX, H);
        ghWaveCtx.stroke();
    }
}

function ghDrawIdleWave() {
    ghSamples      = [];
    ghPlaybackFrac = 1.0;
    ghDrawBars([], 1.0);
}

function ghWirePlayhead(audioEl) {
    if (!audioEl) return;
    audioEl.addEventListener('timeupdate', function () {
        if (!audioEl.duration) return;
        ghPlaybackFrac = audioEl.currentTime / audioEl.duration;
        ghDrawBars(ghSamples, ghPlaybackFrac);
    });
    audioEl.addEventListener('seeked', function () {
        if (!audioEl.duration) return;
        ghPlaybackFrac = audioEl.currentTime / audioEl.duration;
        ghDrawBars(ghSamples, ghPlaybackFrac);
    });
    audioEl.addEventListener('ended', function () {
        ghPlaybackFrac = 1.0;
        ghDrawBars(ghSamples, 1.0);
    });
}

function ghStartWave(stream) {
    if (!ghWaveCanvas || !ghWaveCtx) return;
    ghAudioContext  = new (window.AudioContext || window.webkitAudioContext)();
    ghAudioAnalyser = ghAudioContext.createAnalyser();
    ghAudioAnalyser.fftSize = 256;
    const source = ghAudioContext.createMediaStreamSource(stream);
    source.connect(ghAudioAnalyser);
    const data = new Uint8Array(ghAudioAnalyser.fftSize);
    ghSamples = [];

    // Capture amplitude sample every 80ms → ~750 samples per minute
    ghSampleInterval = window.setInterval(function () {
        if (!ghAudioAnalyser) return;
        ghAudioAnalyser.getByteTimeDomainData(data);
        let sum = 0;
        for (let i = 0; i < data.length; i++) {
            const v = (data[i] - 128) / 128;
            sum += v * v;
        }
        // Scale RMS up so normal speech fills ~60-80% of bar height
        ghSamples.push(Math.min(Math.sqrt(sum / data.length) * 5, 1));
    }, 80);

    // Animation: redraw bars each frame, playhead always at right edge
    function draw() {
        ghWaveAnimation = requestAnimationFrame(draw);
        ghDrawBars(ghSamples, 1.0);
    }
    draw();
}

function ghStopWave() {
    if (ghWaveAnimation)  { cancelAnimationFrame(ghWaveAnimation); ghWaveAnimation = null; }
    if (ghSampleInterval) { clearInterval(ghSampleInterval); ghSampleInterval = null; }
    if (ghAudioContext)   { ghAudioContext.close(); ghAudioContext = null; }
    ghAudioAnalyser = null;
    // Keep bars visible; wire preview playhead
    ghPlaybackFrac = 1.0;
    ghDrawBars(ghSamples, 1.0);
    ghWirePlayhead(document.getElementById('audio-preview'));
}

// Extract waveform bars from an audio File/Blob using Web Audio decodeAudioData
function ghExtractWaveform(fileOrBlob, onDone) {
    const reader = new FileReader();
    reader.onload = function (e) {
        const tmpCtx = new (window.AudioContext || window.webkitAudioContext)();
        tmpCtx.decodeAudioData(e.target.result, function (buffer) {
            tmpCtx.close();
            const raw    = buffer.getChannelData(0);
            const target = 300; // number of samples to store
            const block  = Math.floor(raw.length / target);
            const out    = [];
            for (let i = 0; i < target; i++) {
                let sum = 0;
                for (let j = 0; j < block; j++) {
                    sum += Math.abs(raw[i * block + j] || 0);
                }
                out.push(Math.min(sum / block * 4, 1));
            }
            onDone(out);
        }, function () {
            tmpCtx.close();
            onDone([]);  // decode failed — show flat
        });
    };
    reader.onerror = function () { onDone([]); };
    reader.readAsArrayBuffer(fileOrBlob);
}

async function ghStartAudioRecording() {
    if (!navigator.mediaDevices || !window.MediaRecorder) {
        ghSetStatus('Browser ini belum support rekam langsung. Pakai upload audio.', 'error');
        return;
    }

    try {
        ghAudioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
        ghAudioChunks = [];
        ghStoppedByLimit = false;
        const preferredMime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
            ? 'audio/webm;codecs=opus'
            : (MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : '');
        ghAudioRecorder = new MediaRecorder(
            ghAudioStream,
            preferredMime ? { mimeType: preferredMime } : undefined
        );
        ghAudioRecorder.ondataavailable = function (event) {
            if (event.data && event.data.size > 0) ghAudioChunks.push(event.data);
        };
        ghAudioRecorder.onstop = function () {
            const mime = ghAudioRecorder.mimeType || 'audio/webm';
            const blob = new Blob(ghAudioChunks, { type: mime });
            const file = new File([blob], 'assignment-{{ $assignment->id }}-' + Date.now() + '.webm', { type: mime });
            const input = document.getElementById('audio-file-input');
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            ghShowAudioPreview(blob, ghStoppedByLimit ? 'Limit ' + GH_AUDIO_LIMIT_LABEL + ' tercapai. Rekaman siap dikirim' : 'Rekaman siap dikirim');
            if (ghAudioStream) ghAudioStream.getTracks().forEach(track => track.stop());
            ghStopWave();
            ghStopTimer();
            ghSetButtons(false, true);
        };
        ghAudioRecorder.start();
        ghSetStatus('Sedang merekam', 'recording');
        ghSetButtons(true, false);
        ghStartTimer();
        ghStartWave(ghAudioStream);
    } catch (error) {
        ghSetStatus('Izin mikrofon ditolak atau mikrofon tidak tersedia.', 'error');
        ghSetButtons(false, false);
        ghStopTimer();
        ghStopWave();
    }
}

function ghStopAudioRecording() {
    if (ghAudioRecorder && ghAudioRecorder.state === 'recording') {
        ghAudioRecorder.stop();
    }
}

function ghShowAudioPreview(fileOrBlob, statusText) {
    const preview = document.getElementById('audio-preview');
    if (!preview) return;
    preview.src = URL.createObjectURL(fileOrBlob);
    preview.classList.remove('hidden');
    ghAudioReady = true;
    ghSetStatus(statusText, 'ok');
    // Playhead wiring is done by caller (ghStopWave for recorded, ghValidateUploadedAudio for uploads)
}

function ghValidateUploadedAudio(file) {
    const input = document.getElementById('audio-file-input');
    const probe = document.createElement('audio');
    const probeUrl = URL.createObjectURL(file);
    probe.preload = 'metadata';
    probe.onloadedmetadata = function () {
        URL.revokeObjectURL(probeUrl);
        if (Number.isFinite(probe.duration) && probe.duration > GH_AUDIO_LIMIT_SECONDS + 0.5) {
            if (input) input.value = '';
            ghAudioReady = false;
            ghSetButtons(false, false);
            ghSetStatus('Audio melebihi limit ' + GH_AUDIO_LIMIT_LABEL + '. Rekam atau upload ulang.', 'error');
            ghSamples = []; ghDrawBars([], 1.0);
            return;
        }
        // Extract waveform from the uploaded file, then show preview
        ghExtractWaveform(file, function (waveData) {
            ghSamples      = waveData;
            ghPlaybackFrac = 1.0;
            ghDrawBars(ghSamples, 1.0);
            ghShowAudioPreview(file, 'Audio siap dikirim');
            ghWirePlayhead(document.getElementById('audio-preview'));
            ghSetButtons(false, true);
        });
    };
    probe.onerror = function () {
        URL.revokeObjectURL(probeUrl);
        if (input) input.value = '';
        ghAudioReady = false;
        ghSetButtons(false, false);
        ghSetStatus('Audio tidak bisa dibaca. Coba rekam ulang atau upload file lain.', 'error');
        ghSamples = []; ghDrawBars([], 1.0);
    };
    probe.src = probeUrl;
}

function ghResetAudioRecording() {
    const input = document.getElementById('audio-file-input');
    const preview = document.getElementById('audio-preview');
    if (input) input.value = '';
    if (preview) {
        preview.pause();
        preview.removeAttribute('src');
        preview.classList.add('hidden');
    }
    ghAudioChunks  = [];
    ghAudioReady   = false;
    ghStoppedByLimit = false;
    ghStopTimer();
    ghSetStatus('Siap merekam, limit ' + GH_AUDIO_LIMIT_LABEL, 'muted');
    ghResetTimer();
    ghSetButtons(false, false);
    ghDrawIdleWave(); // clears ghSamples and redraws dark idle
}

function ghSubmitAudioAssignment() {
    const input = document.getElementById('audio-file-input');
    if (!input || !input.files || input.files.length === 0 || !ghAudioReady) {
        ghSetStatus('Rekam atau upload audio dulu sebelum dikirim.', 'error');
        return;
    }
    document.getElementById('audio-assignment-form').submit();
}

window.addEventListener('resize', function () { ghDrawBars(ghSamples, ghPlaybackFrac); });
</script>
@endunless
</x-layouts.app>
