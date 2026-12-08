<x-layouts.app title="Notifikasi - Grovehill LMS">
    @php
        $toneClasses = [
            'blue' => [
                'badge' => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
                'border' => 'border-l-[var(--gh-blue)]',
                'dot' => 'bg-[var(--gh-blue)]',
                'button' => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
            ],
            'green' => [
                'badge' => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
                'border' => 'border-l-[var(--gh-green)]',
                'dot' => 'bg-[var(--gh-green)]',
                'button' => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
            ],
            'yellow' => [
                'badge' => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
                'border' => 'border-l-[var(--gh-yellow)]',
                'dot' => 'bg-[var(--gh-yellow)]',
                'button' => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
            ],
        ];
        $notificationKeys = $items->pluck('key')->values();
    @endphp

    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <div class="flex items-start justify-between gap-3">
            <div>
            </div>
            <button id="gh-mark-all-read" type="button"
                    class="shrink-0 rounded-full border border-[var(--gh-line)] bg-white px-3 py-2 text-xs font-black text-[color:var(--gh-body)]">
                Tandai dibaca
            </button>
        </div>

        <div class="mt-5 grid grid-cols-3 gap-2">
            <div class="rounded-[8px] border border-[var(--gh-line)] bg-white p-3 text-center">
                <p class="text-xl font-black text-[color:var(--gh-ink)]">{{ $items->count() }}</p>
                <p class="mt-1 text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Total</p>
            </div>
            <div class="rounded-[8px] border border-[var(--gh-line)] bg-white p-3 text-center">
                <p id="gh-unread-count" class="text-xl font-black text-[color:var(--gh-yellow-dark)]">{{ $items->count() }}</p>
                <p class="mt-1 text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Belum baca</p>
            </div>
            <div class="rounded-[8px] border border-[var(--gh-line)] bg-white p-3 text-center">
                <p class="text-xl font-black text-[color:var(--gh-green-dark)]">{{ $priorityCount }}</p>
                <p class="mt-1 text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Prioritas</p>
            </div>
        </div>

        @if ($latestItem)
            <p class="mt-3 text-center text-xs font-bold text-[color:var(--gh-muted)]">
                Terbaru: {{ $latestItem['at']->locale('id')->diffForHumans() }}
            </p>
        @endif

        <div class="mt-5 space-y-3">
            @forelse ($items as $item)
                @php
                    $tone = $toneClasses[$item['tone']] ?? $toneClasses['blue'];
                    $isPriority = $item['priority'] >= 80;
                @endphp

                <article data-gh-notification-item data-key="{{ $item['key'] }}"
                         class="gh-card border-l-4 {{ $tone['border'] }} p-4 transition">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span data-gh-read-dot class="h-2.5 w-2.5 rounded-full {{ $tone['dot'] }}"></span>
                                <span class="gh-pill {{ $tone['badge'] }} px-2.5 py-1 text-[10px] font-black">{{ $item['category'] }}</span>
                                @if ($isPriority)
                                    <span class="gh-pill bg-red-50 px-2.5 py-1 text-[10px] font-black text-red-600">Prioritas</span>
                                @endif
                            </div>
                            <h2 class="mt-2 text-base font-black leading-tight text-[color:var(--gh-ink)]">{{ $item['title'] }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[color:var(--gh-body)]">{{ $item['body'] }}</p>
                            <p class="mt-2 text-xs font-bold leading-5 text-[color:var(--gh-muted)]">
                                {{ $item['meta'] ?? 'Update portal' }} - {{ $item['at']->locale('id')->diffForHumans() }}
                            </p>
                        </div>
                        <a href="{{ $item['url'] }}"
                           data-gh-notification-link
                           data-key="{{ $item['key'] }}"
                           @if ($item['external']) target="_blank" rel="noopener noreferrer" @endif
                           class="{{ $tone['button'] }} shrink-0 rounded-full px-3 py-2 text-xs font-black">
                            {{ $item['action'] }}
                        </a>
                    </div>
                </article>
            @empty
                <div class="gh-card p-6 text-center">
                    <p class="text-lg font-black text-[color:var(--gh-ink)]">Belum ada notifikasi</p>
                    <p class="mt-1 text-sm leading-6 text-[color:var(--gh-body)]">Nanti tugas, jadwal, report, invoice, dan materi baru akan muncul di sini.</p>
                </div>
            @endforelse
        </div>
    </section>

    <script>
    (() => {
        const storageKey = 'gh_notification_center_read_{{ $student->id }}';
        const allKeys = @json($notificationKeys);
        const items = Array.from(document.querySelectorAll('[data-gh-notification-item]'));
        const countEl = document.getElementById('gh-unread-count');
        const markAllBtn = document.getElementById('gh-mark-all-read');

        function readSet() {
            try {
                return new Set(JSON.parse(localStorage.getItem(storageKey) || '[]'));
            } catch (e) {
                return new Set();
            }
        }

        function writeSet(set) {
            try {
                localStorage.setItem(storageKey, JSON.stringify(Array.from(set).slice(-120)));
            } catch (e) {}
        }

        function paint() {
            const read = readSet();
            let unread = 0;

            items.forEach((item) => {
                const key = item.dataset.key;
                const isRead = read.has(key);
                const dot = item.querySelector('[data-gh-read-dot]');
                item.classList.toggle('opacity-70', isRead);
                if (dot) dot.classList.toggle('hidden', isRead);
                if (!isRead) unread += 1;
            });

            if (countEl) countEl.textContent = String(unread);
        }

        document.querySelectorAll('[data-gh-notification-link]').forEach((link) => {
            link.addEventListener('click', () => {
                const read = readSet();
                read.add(link.dataset.key);
                writeSet(read);
                paint();
            });
        });

        if (markAllBtn) {
            markAllBtn.addEventListener('click', () => {
                writeSet(new Set(allKeys));
                paint();
            });
        }

        paint();
    })();
    </script>
</x-layouts.app>
