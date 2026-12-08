<x-layouts.app title="Profil - Grovehill LMS">
    <section class="mx-auto max-w-lg px-3 py-5 sm:px-6 sm:py-8">

        {{-- Header kartu profil --}}
        @php
            // Program les: privat (punya paket) atau classroom (tanpa paket).
            $program = strtolower($student->program ?? 'privat');
            $isClassroom = $program === 'classroom';
            $pkg = strtolower($student->package ?? 'starter');
            // Warna kartu: classroom pakai ungu/biru, privat ikut paketnya.
            $pkgColor = $isClassroom
                ? ['bg-[var(--gh-blue-bg)]', 'text-[color:var(--gh-blue-dark)]', 'border-[var(--gh-blue)]']
                : match($pkg) {
                    'reguler'  => ['bg-[var(--gh-blue-bg)]',  'text-[color:var(--gh-blue-dark)]',  'border-[var(--gh-blue)]'],
                    'intensif' => ['bg-[var(--gh-yellow-bg)]','text-[color:var(--gh-yellow-dark)]','border-[var(--gh-yellow)]'],
                    default    => ['bg-[var(--gh-mint)]',     'text-[color:var(--gh-green-dark)]', 'border-[var(--gh-green)]'],
                };
            $programLabel = $isClassroom ? 'Classroom' : 'Privat';
        @endphp

        <div class="gh-card overflow-hidden border-t-4 {{ $pkgColor[2] }}">
            {{-- Avatar + nama --}}
            <div class="flex items-center gap-3 p-4">
                <div class="shrink-0">
                    <button type="button" id="gh-avatar-trigger" onclick="ghAvatarTriggerClick()"
                            class="relative block" style="border:none;background:none;padding:0;cursor:pointer;">
                        <span id="gh-avatar-visual" style="display:block;">
                            @if ($student->avatar)
                                <img src="{{ asset('storage/'.$student->avatar) }}"
                                     style="width:56px;height:56px;border-radius:50%;object-fit:cover;flex-shrink:0;display:block;"
                                     class="ring-2 ring-[var(--gh-line)]">
                            @else
                                <div class="{{ $pkgColor[0] }} {{ $pkgColor[1] }} text-xl font-black" style="width:56px;height:56px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    {{ strtoupper(substr($student->nickname ?? $student->name, 0, 1)) }}
                                </div>
                            @endif
                        </span>
                        <span class="absolute bottom-0 right-0 flex h-5 w-5 items-center justify-center rounded-full bg-[var(--gh-green)] text-white shadow">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                            </svg>
                        </span>
                    </button>
                    <input type="file" id="gh-avatar-input" accept="image/*" capture="user" class="hidden">
                </div>

                <div class="min-w-0">
                    <p class="truncate font-black text-[color:var(--gh-ink)]">{{ $student->name }}</p>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        <span class="gh-pill {{ $pkgColor[0] }} px-3 py-1 text-xs font-black {{ $pkgColor[1] }}">{{ $programLabel }}</span>
                        @if ($isClassroom)
                            @if ($student->package)
                                <span class="gh-pill bg-[var(--gh-cream)] px-3 py-1 text-xs font-black text-[color:var(--gh-ink)]">Kelas {{ $student->package }}</span>
                            @endif
                        @else
                            <span class="gh-pill bg-[var(--gh-cream)] px-3 py-1 text-xs font-black text-[color:var(--gh-ink)]">{{ ucfirst($pkg) }}</span>
                        @endif
                        <span class="gh-pill bg-[var(--gh-cream)] px-3 py-1 text-xs font-black text-[color:var(--gh-ink)]">{{ $student->english_level }}</span>
                        @if ($student->instructor_name)
                            <span class="gh-pill bg-[var(--gh-blue-bg)] px-3 py-1 text-xs font-black text-[color:var(--gh-blue-dark)]">{{ $student->instructor_name }}</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Popup foto profil: lihat / ganti (crop) / hapus --}}
            <div id="gh-avatar-popup" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.5)">
                <div class="w-full max-w-sm rounded-[24px] bg-white p-6 shadow-2xl">

                    {{-- Mode: lihat foto + aksi --}}
                    <div id="gh-avatar-view" class="hidden">
                        <div class="flex justify-center">
                            <img id="gh-avatar-view-img" src="" alt="Foto profil"
                                 style="width:200px;height:200px;border-radius:50%;object-fit:cover;"
                                 class="ring-4 ring-[var(--gh-line)]">
                        </div>
                        <div class="mt-5 flex flex-col gap-2">
                            <button type="button" onclick="ghAvatarChooseFile()" class="gh-btn-green w-full py-3 text-sm">Ganti foto</button>
                            <button type="button" onclick="ghAvatarShowDelete()" class="w-full rounded-full border border-[var(--gh-line)] py-3 text-sm font-black text-red-500">Hapus foto</button>
                            <button type="button" onclick="ghAvatarClosePopup()" class="w-full py-2 text-sm font-black text-[color:var(--gh-muted)]">Tutup</button>
                        </div>
                    </div>

                    {{-- Mode: atur crop (drag + zoom, bingkai bulat) --}}
                    <div id="gh-avatar-crop" class="hidden">
                        <p class="text-center text-sm font-black text-[color:var(--gh-ink)]">Geser & perbesar untuk atur foto</p>
                        <div class="mt-3 flex justify-center">
                            <div id="gh-crop-stage"
                                 class="ring-4 ring-[var(--gh-line)]"
                                 style="position:relative;width:280px;height:280px;border-radius:50%;overflow:hidden;background:#f1f5f9;touch-action:none;">
                                <canvas id="gh-crop-canvas" width="280" height="280" style="display:block;cursor:grab;"></canvas>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center gap-3 px-2">
                            <span class="text-xs font-black text-[color:var(--gh-muted)]">−</span>
                            <input type="range" id="gh-crop-zoom" min="1" max="3" step="0.01" value="1" class="w-full">
                            <span class="text-xs font-black text-[color:var(--gh-muted)]">+</span>
                        </div>
                        <div class="mt-5 flex gap-3">
                            <button type="button" onclick="ghAvatarCancelCrop()" class="flex-1 rounded-full border border-[var(--gh-line)] py-3 text-sm font-black text-[color:var(--gh-body)]">Batal</button>
                            <button type="button" id="gh-crop-save-btn" onclick="ghAvatarSaveCrop()" class="gh-btn-green flex-1 py-3 text-sm">Simpan</button>
                        </div>
                    </div>

                    {{-- Mode: konfirmasi hapus --}}
                    <div id="gh-avatar-delete" class="hidden">
                        <p class="text-lg font-black text-[color:var(--gh-ink)]">Hapus foto profil?</p>
                        <p class="mt-1 text-sm text-[color:var(--gh-body)]">Yakin mau hapus foto profil ini? Tindakan ini tidak bisa dibatalkan.</p>
                        <div class="mt-5 flex gap-3">
                            <button type="button" onclick="ghAvatarShowView()" class="flex-1 rounded-full border border-[var(--gh-line)] py-3 text-sm font-black text-[color:var(--gh-body)]">Batal</button>
                            <button type="button" id="gh-avatar-delete-btn" onclick="ghAvatarDoDelete()" class="flex-1 rounded-full bg-red-500 py-3 text-sm font-black text-white">Ya, hapus</button>
                        </div>
                    </div>

                </div>
            </div>

            <script>
            (() => {
                const trigger    = document.getElementById('gh-avatar-trigger');
                const visual     = document.getElementById('gh-avatar-visual');
                const fileInput  = document.getElementById('gh-avatar-input');
                const popup      = document.getElementById('gh-avatar-popup');
                const viewMode   = document.getElementById('gh-avatar-view');
                const cropMode   = document.getElementById('gh-avatar-crop');
                const deleteMode = document.getElementById('gh-avatar-delete');
                const viewImg    = document.getElementById('gh-avatar-view-img');
                const canvas     = document.getElementById('gh-crop-canvas');
                const ctx        = canvas.getContext('2d');
                const zoomSlider = document.getElementById('gh-crop-zoom');
                const saveBtn    = document.getElementById('gh-crop-save-btn');
                const deleteBtn  = document.getElementById('gh-avatar-delete-btn');

                const CSRF       = @json(csrf_token());
                const UPLOAD_URL = @json(route('portal.profile.avatar'));
                const DELETE_URL = @json(route('portal.profile.avatar.delete'));
                const PKG_BG     = @json($pkgColor[0]);
                const PKG_TEXT   = @json($pkgColor[1]);
                const INITIAL    = @json(strtoupper(substr($student->nickname ?? $student->name, 0, 1)));

                let avatarUrl = @json($student->avatar ? asset('storage/'.$student->avatar) : null);

                const CANVAS_SIZE = 280;
                const OUTPUT_SIZE = 480;

                let img = null, baseScale = 1, scale = 1, panX = 0, panY = 0;
                let dragging = false, dragStart = null;

                function renderAvatarVisual() {
                    if (avatarUrl) {
                        visual.innerHTML = '<img src="' + avatarUrl + '" style="width:56px;height:56px;border-radius:50%;object-fit:cover;flex-shrink:0;display:block;" class="ring-2 ring-[var(--gh-line)]">';
                    } else {
                        visual.innerHTML = '<div class="' + PKG_BG + ' ' + PKG_TEXT + ' text-xl font-black" style="width:56px;height:56px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">' + INITIAL + '</div>';
                    }
                }

                function openPopup() {
                    popup.classList.remove('hidden');
                    popup.classList.add('flex');
                }
                function closePopup() {
                    popup.classList.add('hidden');
                    popup.classList.remove('flex');
                    viewMode.classList.add('hidden');
                    cropMode.classList.add('hidden');
                    deleteMode.classList.add('hidden');
                    img = null;
                }
                window.ghAvatarClosePopup = closePopup;

                function showView() {
                    viewMode.classList.remove('hidden');
                    cropMode.classList.add('hidden');
                    deleteMode.classList.add('hidden');
                    viewImg.src = avatarUrl || '';
                    openPopup();
                }
                window.ghAvatarShowView = showView;

                function showDelete() {
                    viewMode.classList.add('hidden');
                    cropMode.classList.add('hidden');
                    deleteMode.classList.remove('hidden');
                }
                window.ghAvatarShowDelete = showDelete;

                function showCrop() {
                    viewMode.classList.add('hidden');
                    deleteMode.classList.add('hidden');
                    cropMode.classList.remove('hidden');
                    openPopup();
                }

                window.ghAvatarTriggerClick = function () {
                    if (avatarUrl) {
                        showView();
                    } else {
                        fileInput.click();
                    }
                };

                window.ghAvatarChooseFile = function () {
                    fileInput.click();
                };

                window.ghAvatarCancelCrop = function () {
                    img = null;
                    if (avatarUrl) { showView(); } else { closePopup(); }
                };

                fileInput.addEventListener('change', () => {
                    const file = fileInput.files[0];
                    fileInput.value = '';
                    if (!file) return;

                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const image = new Image();
                        image.onload = () => {
                            img = image;
                            baseScale = Math.max(CANVAS_SIZE / img.width, CANVAS_SIZE / img.height);
                            scale = baseScale;
                            panX = (CANVAS_SIZE - img.width * scale) / 2;
                            panY = (CANVAS_SIZE - img.height * scale) / 2;
                            zoomSlider.value = '1';
                            showCrop();
                            drawCrop();
                        };
                        image.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                });

                function clampPan() {
                    const w = img.width * scale;
                    const h = img.height * scale;
                    panX = Math.min(0, Math.max(CANVAS_SIZE - w, panX));
                    panY = Math.min(0, Math.max(CANVAS_SIZE - h, panY));
                }

                function drawCrop() {
                    if (!img) return;
                    ctx.clearRect(0, 0, CANVAS_SIZE, CANVAS_SIZE);
                    ctx.drawImage(img, panX, panY, img.width * scale, img.height * scale);
                }

                function pointerPos(e) {
                    if (e.touches && e.touches.length) {
                        return { x: e.touches[0].clientX, y: e.touches[0].clientY };
                    }
                    return { x: e.clientX, y: e.clientY };
                }

                function dragStartHandler(e) {
                    if (!img) return;
                    dragging = true;
                    const p = pointerPos(e);
                    dragStart = { x: p.x, y: p.y, panX, panY };
                    canvas.style.cursor = 'grabbing';
                    e.preventDefault();
                }
                function dragMoveHandler(e) {
                    if (!dragging || !img) return;
                    const p = pointerPos(e);
                    panX = dragStart.panX + (p.x - dragStart.x);
                    panY = dragStart.panY + (p.y - dragStart.y);
                    clampPan();
                    drawCrop();
                    e.preventDefault();
                }
                function dragEndHandler() {
                    dragging = false;
                    canvas.style.cursor = 'grab';
                }

                canvas.addEventListener('mousedown', dragStartHandler);
                window.addEventListener('mousemove', dragMoveHandler);
                window.addEventListener('mouseup', dragEndHandler);
                canvas.addEventListener('touchstart', dragStartHandler, { passive: false });
                window.addEventListener('touchmove', dragMoveHandler, { passive: false });
                window.addEventListener('touchend', dragEndHandler);

                zoomSlider.addEventListener('input', () => {
                    if (!img) return;
                    const factor = parseFloat(zoomSlider.value);
                    const newScale = baseScale * factor;
                    const cx = (CANVAS_SIZE / 2 - panX) / scale;
                    const cy = (CANVAS_SIZE / 2 - panY) / scale;
                    scale = newScale;
                    panX = CANVAS_SIZE / 2 - cx * scale;
                    panY = CANVAS_SIZE / 2 - cy * scale;
                    clampPan();
                    drawCrop();
                });

                function resetSaveBtn() {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Simpan';
                }

                window.ghAvatarSaveCrop = function () {
                    if (!img) return;
                    saveBtn.disabled = true;
                    saveBtn.textContent = 'Menyimpan...';

                    const out = document.createElement('canvas');
                    out.width = OUTPUT_SIZE;
                    out.height = OUTPUT_SIZE;
                    const outCtx = out.getContext('2d');
                    const ratio = OUTPUT_SIZE / CANVAS_SIZE;
                    outCtx.drawImage(img, panX * ratio, panY * ratio, img.width * scale * ratio, img.height * scale * ratio);

                    out.toBlob((blob) => {
                        if (!blob) { resetSaveBtn(); return; }
                        const formData = new FormData();
                        formData.append('avatar', blob, 'avatar.jpg');
                        formData.append('_token', CSRF);

                        fetch(UPLOAD_URL, { method: 'POST', body: formData, headers: { 'Accept': 'application/json' } })
                            .then((res) => {
                                if (!res.ok) throw new Error('upload failed');
                                return res.json();
                            })
                            .then((data) => {
                                avatarUrl = data.url;
                                renderAvatarVisual();
                                img = null;
                                closePopup();
                            })
                            .catch(() => {
                                alert('Gagal mengunggah foto. Coba lagi ya.');
                            })
                            .finally(resetSaveBtn);
                    }, 'image/jpeg', 0.9);
                };

                window.ghAvatarDoDelete = function () {
                    deleteBtn.disabled = true;
                    deleteBtn.textContent = 'Menghapus...';

                    fetch(DELETE_URL, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    })
                        .then((res) => {
                            if (!res.ok) throw new Error('delete failed');
                            return res.json();
                        })
                        .then(() => {
                            avatarUrl = null;
                            renderAvatarVisual();
                            closePopup();
                        })
                        .catch(() => {
                            alert('Gagal menghapus foto. Coba lagi ya.');
                        })
                        .finally(() => {
                            deleteBtn.disabled = false;
                            deleteBtn.textContent = 'Ya, hapus';
                        });
                };
            })();
            </script>

            {{-- Statistik aktivitas belajar --}}
            <div class="border-t border-[var(--gh-line)] bg-[var(--gh-cream)]"
                 style="display:grid;grid-template-columns:repeat(2,1fr);">
                <div class="border-r border-[var(--gh-line)] px-2 py-3 text-center">
                    <p class="text-base font-black text-[color:var(--gh-green-dark)]">{{ $totalSessions }}</p>
                    <p class="text-[9px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Sesi</p>
                </div>
                <div class="border-r border-[var(--gh-line)] px-2 py-3 text-center">
                    <p class="text-base font-black {{ $monthSessions < 4 ? 'text-[color:var(--gh-yellow-dark)]' : 'text-[color:var(--gh-green-dark)]' }}">{{ $monthSessions }}/8</p>
                    <p class="text-[9px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Bulan ini</p>
                </div>
            </div>

        </div>

        @if (session('status'))
            <div class="mt-3 rounded-[14px] bg-[var(--gh-mint)] px-4 py-2.5 text-sm font-black text-[color:var(--gh-green-dark)]">
                {{ session('status') }}
            </div>
        @endif

        {{-- Info --}}
        <div class="gh-card mt-4 divide-y divide-[var(--gh-line)]">
            <p class="px-4 py-3 text-[10px] font-black uppercase tracking-widest text-[color:var(--gh-muted)]">Data Pribadi</p>
            @foreach ([
                ['Nama panggilan', $student->nickname],
                ['Nama lengkap',   $student->name],
                ['Email',          $student->email],
                ['No. HP',         $student->phone],
                ['Usia',           $student->age ? $student->age.' tahun' : null],
                ['Domisili',       $student->domicile],
                ['Wali',           $student->guardian_name],
            ] as [$label, $value])
                @if ($value)
                    <div class="flex items-start justify-between gap-3 px-4 py-3">
                        <span class="shrink-0 text-xs font-black uppercase text-[color:var(--gh-muted)]">{{ $label }}</span>
                        <span class="text-right text-sm font-bold text-[color:var(--gh-ink)]">{{ $value }}</span>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="gh-card mt-3 divide-y divide-[var(--gh-line)]">
            <p class="px-4 py-3 text-[10px] font-black uppercase tracking-widest text-[color:var(--gh-muted)]">Akademik</p>
            @foreach ([
                ['Program',      $programLabel],
                ['Kelas',        $isClassroom ? ($student->package ?: '—') : null],
                ['Level CEFR',   $student->english_level],
                ['Paket',        $isClassroom ? null : ucfirst($student->package ?? '—')],
                ['Instruktur',   $student->instructor_name],
            ] as [$label, $value])
                @if ($value)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <span class="text-xs font-black uppercase text-[color:var(--gh-muted)]">{{ $label }}</span>
                        <span class="text-sm font-bold text-[color:var(--gh-ink)]">{{ $value }}</span>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Ganti password mandiri --}}
        <div class="gh-card mt-4">
            <button type="button" onclick="ghTogglePw()" class="flex w-full items-center justify-between px-4 py-3">
                <span class="text-[10px] font-black uppercase tracking-widest text-[color:var(--gh-muted)]">🔑 Ganti Password</span>
                <span id="gh-pw-caret" class="text-sm font-black text-[color:var(--gh-muted)]">▾</span>
            </button>
            <div id="gh-pw-body" class="border-t border-[var(--gh-line)] px-4 py-4" style="display:none">
                @if ($errors->any())
                    <div class="mb-3 rounded-[14px] px-4 py-2.5 text-sm font-black" style="background:#fdecec;color:#b42318">
                        {{ $errors->first() }}
                    </div>
                @endif
                <form method="POST" action="{{ route('portal.profile.password') }}">
                    @csrf
                    <label class="mb-1 block text-xs font-black uppercase text-[color:var(--gh-muted)]">Password lama</label>
                    <input type="password" name="current_password" required autocomplete="current-password"
                           style="width:100%;padding:12px 14px;border:1px solid var(--gh-line);border-radius:14px;font-size:14px;font-weight:600;margin-bottom:12px;background:#fff">
                    <label class="mb-1 block text-xs font-black uppercase text-[color:var(--gh-muted)]">Password baru</label>
                    <input type="password" name="new_password" required autocomplete="new-password" minlength="6"
                           style="width:100%;padding:12px 14px;border:1px solid var(--gh-line);border-radius:14px;font-size:14px;font-weight:600;margin-bottom:12px;background:#fff">
                    <label class="mb-1 block text-xs font-black uppercase text-[color:var(--gh-muted)]">Ulangi password baru</label>
                    <input type="password" name="new_password_confirmation" required autocomplete="new-password" minlength="6"
                           style="width:100%;padding:12px 14px;border:1px solid var(--gh-line);border-radius:14px;font-size:14px;font-weight:600;margin-bottom:14px;background:#fff">
                    <button type="submit" class="gh-btn-green w-full py-3 text-sm">Simpan password baru</button>
                </form>
                <p class="mt-3 text-xs leading-5 text-[color:var(--gh-muted)]">Minimal 6 karakter. Setelah ganti, pakai password baru untuk login berikutnya.</p>
            </div>
        </div>

        {{-- Info hubungi instruktur (untuk data lain) --}}
        <div class="mt-4 rounded-[16px] bg-[var(--gh-cream)] px-4 py-3">
            <p class="text-xs leading-5 text-[color:var(--gh-muted)]">
                💬 Ingin ganti <strong class="text-[color:var(--gh-body)]">nama panggilan</strong> atau informasi lainnya?
                Hubungi instrukturmu untuk melakukan perubahan.
            </p>
        </div>

        <script>
        function ghTogglePw(){
            var b=document.getElementById('gh-pw-body'), c=document.getElementById('gh-pw-caret');
            var open=(b.style.display==='none');
            b.style.display=open?'block':'none';
            if(c) c.textContent=open?'▴':'▾';
        }
        @if ($errors->any())
        document.addEventListener('DOMContentLoaded', ghTogglePw);
        @endif
        </script>

        {{-- Logout --}}
        <form id="gh-logout-form" method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="button" onclick="ghShowLogoutConfirm()" class="w-full rounded-full border border-[var(--gh-line)] py-3 text-sm font-black text-[color:var(--gh-body)] hover:bg-[var(--gh-cream)]">
                Log out
            </button>
        </form>

        {{-- Popup konfirmasi log out --}}
        <div id="gh-logout-modal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.5)">
            <div class="w-full max-w-sm rounded-[24px] bg-white p-6 shadow-2xl">
                <p class="text-lg font-black text-[color:var(--gh-ink)]">Keluar dari akun?</p>
                <p class="mt-1 text-sm text-[color:var(--gh-body)]">Yakin mau log out? Kamu perlu login lagi untuk masuk ke portal.</p>
                <div class="mt-5 flex gap-3">
                    <button type="button" onclick="ghCloseLogoutConfirm()" class="flex-1 rounded-full border border-[var(--gh-line)] py-3 text-sm font-black text-[color:var(--gh-body)]">Batal</button>
                    <button type="button" onclick="ghDoLogout()" class="flex-1 rounded-full bg-red-500 py-3 text-sm font-black text-white">Ya, log out</button>
                </div>
            </div>
        </div>

        <script>
            function ghShowLogoutConfirm() {
                const modal = document.getElementById('gh-logout-modal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
            function ghCloseLogoutConfirm() {
                const modal = document.getElementById('gh-logout-modal');
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            function ghDoLogout() {
                document.getElementById('gh-logout-form').submit();
            }
        </script>

    </section>
</x-layouts.app>
