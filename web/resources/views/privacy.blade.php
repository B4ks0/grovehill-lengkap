<x-layouts.app :title="__('privacy_page_title')" :seo-description="__('privacy_meta_description')">
    <section class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="gh-band-mint rounded-[28px] p-7 sm:p-9">
            <p class="gh-kicker">{{ __('privacy_kicker') }}</p>
            <h1 class="mt-3 text-3xl md:text-4xl">{{ __('privacy_title') }}</h1>
            <p class="mt-3 max-w-2xl leading-7 text-[color:var(--gh-body)]">{{ __('privacy_intro') }}</p>
            <p class="mt-3 text-xs font-bold text-[color:var(--gh-muted)]">{{ __('privacy_updated') }}</p>
        </div>

        @if (app()->getLocale() === 'en')
            <div class="mt-8 space-y-6">
                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Essential cookies we use</h2>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left text-sm leading-6">
                            <thead><tr class="border-b border-[var(--gh-line)]"><th class="py-3 pr-4">Cookie</th><th class="py-3 pr-4">Purpose</th><th class="py-3">Typical duration</th></tr></thead>
                            <tbody class="text-[color:var(--gh-body)]">
                                <tr class="border-b border-[var(--gh-line)]"><td class="py-3 pr-4 font-bold">grovehill-lms-session</td><td class="py-3 pr-4">Keeps the account signed in and preserves a secure session between pages.</td><td class="py-3">About 2 hours of inactivity; longer when “Remember this device” is selected.</td></tr>
                                <tr class="border-b border-[var(--gh-line)]"><td class="py-3 pr-4 font-bold">XSRF-TOKEN</td><td class="py-3 pr-4">Protects forms and account actions against forged requests.</td><td class="py-3">About 2 hours.</td></tr>
                                <tr><td class="py-3 pr-4 font-bold">_GRECAPTCHA</td><td class="py-3 pr-4">Helps Google reCAPTCHA assess automated or abusive activity.</td><td class="py-3">Determined by Google.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-4 text-sm leading-6 text-[color:var(--gh-muted)]">These cookies support login and security. Blocking them may prevent the LMS, forms, or reCAPTCHA verification from working correctly.</p>
                </article>

                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Data processed by Grovehill</h2>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">Grovehill processes registration and account details, learning plans, attendance, assignments and answers, progress reports, billing records, and technical security information needed to provide tutoring and operate the LMS.</p>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">The website currently uses Google reCAPTCHA to prevent spam and account abuse. Google may process device, network, and interaction signals under its own privacy terms. Grovehill does not use advertising cookies or Meta Pixel on the LMS at the time of this update.</p>
                </article>

                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Storage, security, and your choices</h2>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">Account and learning records are retained while needed to provide tutoring, maintain academic and billing records, resolve disputes, or meet legal obligations. Access is limited to authorised Grovehill personnel and service providers required to operate the website.</p>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">You may delete cookies through your browser settings. Signing out ends the active login session. Clearing essential cookies may require you to sign in again and can interrupt forms that are already open.</p>
                </article>

                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Questions and requests</h2>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">For questions, correction requests, or requests concerning personal data, contact Grovehill &amp; Co at <a class="font-bold underline" href="mailto:info@example.com">info@example.com</a>.</p>
                </article>
            </div>
        @else
            <div class="mt-8 space-y-6">
                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Cookie penting yang digunakan</h2>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left text-sm leading-6">
                            <thead><tr class="border-b border-[var(--gh-line)]"><th class="py-3 pr-4">Cookie</th><th class="py-3 pr-4">Kegunaan</th><th class="py-3">Durasi umum</th></tr></thead>
                            <tbody class="text-[color:var(--gh-body)]">
                                <tr class="border-b border-[var(--gh-line)]"><td class="py-3 pr-4 font-bold">grovehill-lms-session</td><td class="py-3 pr-4">Menjaga akun tetap masuk dan mempertahankan sesi yang aman selama berpindah halaman.</td><td class="py-3">Sekitar 2 jam tanpa aktivitas; dapat lebih lama saat “Remember this device” dipilih.</td></tr>
                                <tr class="border-b border-[var(--gh-line)]"><td class="py-3 pr-4 font-bold">XSRF-TOKEN</td><td class="py-3 pr-4">Melindungi formulir dan tindakan akun dari permintaan palsu.</td><td class="py-3">Sekitar 2 jam.</td></tr>
                                <tr><td class="py-3 pr-4 font-bold">_GRECAPTCHA</td><td class="py-3 pr-4">Membantu Google reCAPTCHA menilai aktivitas otomatis atau penyalahgunaan.</td><td class="py-3">Ditentukan oleh Google.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-4 text-sm leading-6 text-[color:var(--gh-muted)]">Cookie tersebut mendukung login dan keamanan. Memblokirnya dapat membuat LMS, formulir, atau verifikasi reCAPTCHA tidak bekerja dengan benar.</p>
                </article>

                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Data yang diproses Grovehill</h2>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">Grovehill memproses data pendaftaran dan akun, rencana belajar, kehadiran, tugas dan jawaban, laporan perkembangan, catatan tagihan, serta informasi teknis keamanan yang diperlukan untuk menyediakan layanan les dan menjalankan LMS.</p>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">Situs menggunakan Google reCAPTCHA untuk mencegah spam dan penyalahgunaan akun. Google dapat memproses sinyal perangkat, jaringan, dan interaksi sesuai kebijakan privasinya. Saat pembaruan ini dibuat, LMS Grovehill tidak menggunakan cookie iklan atau Meta Pixel.</p>
                </article>

                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Penyimpanan, keamanan, dan pilihan pengguna</h2>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">Data akun dan pembelajaran disimpan selama diperlukan untuk menjalankan layanan les, mempertahankan catatan akademik dan pembayaran, menyelesaikan perselisihan, atau memenuhi kewajiban hukum. Akses dibatasi kepada personel Grovehill dan penyedia layanan yang diperlukan untuk menjalankan situs.</p>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">Kamu dapat menghapus cookie melalui pengaturan browser. Keluar dari akun akan mengakhiri sesi login yang aktif. Menghapus cookie penting dapat membuatmu harus masuk kembali dan dapat menghentikan formulir yang sedang dibuka.</p>
                </article>

                <article class="gh-card p-6 sm:p-8">
                    <h2 class="text-2xl">Pertanyaan dan permintaan</h2>
                    <p class="mt-3 leading-7 text-[color:var(--gh-body)]">Untuk pertanyaan, koreksi data, atau permintaan terkait data pribadi, hubungi Grovehill &amp; Co melalui <a class="font-bold underline" href="mailto:info@example.com">info@example.com</a>.</p>
                </article>
            </div>
        @endif
    </section>
</x-layouts.app>
