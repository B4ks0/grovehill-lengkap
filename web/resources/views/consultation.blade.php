<x-layouts.app :title="__('seo_title_consultation')">
    <script src="https://www.google.com/recaptcha/api.js?render={{ urlencode((string) config('services.recaptcha.site_key')) }}&hl={{ app()->getLocale() }}" async defer></script>
    <section class="min-h-[calc(100svh-67px)] bg-[var(--gh-blue-bg)] py-10 sm:py-14">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 sm:px-6 lg:grid-cols-[0.78fr_1.22fr] lg:items-start lg:px-8">
            <div class="lg:sticky lg:top-28">
                <a href="{{ gh_url('/') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[color:var(--gh-blue-dark)] hover:text-[color:var(--gh-ink)]">
                    <span aria-hidden="true">&larr;</span>
                    {{ __('consultation_back') }}
                </a>
                <p class="gh-kicker mt-8 text-[color:var(--gh-blue-dark)]">{{ __('trial_kicker') }}</p>
                <h1 class="mt-3 max-w-lg text-4xl leading-tight md:text-5xl">{{ __('trial_heading') }}</h1>
                <p class="mt-5 max-w-lg text-base leading-7 text-[color:var(--gh-body)] md:text-lg">{{ __('consultation_intro') }}</p>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                    <div class="border-l-4 border-[var(--gh-green)] pl-4">
                        <p class="font-black text-[color:var(--gh-ink)]">{{ __('reg_info1_label') }}</p>
                        <p class="mt-1 text-sm leading-6 text-[color:var(--gh-body)]">{{ __('reg_info1_help') }}</p>
                    </div>
                    <div class="border-l-4 border-[var(--gh-yellow)] pl-4">
                        <p class="font-black text-[color:var(--gh-ink)]">{{ __('reg_info2_label') }}</p>
                        <p class="mt-1 text-sm leading-6 text-[color:var(--gh-body)]">{{ __('reg_info2_help') }}</p>
                    </div>
                </div>
            </div>

            <style>
                .gh-prog{display:grid;gap:.6rem}
                .gh-prog .gh-opts{display:grid;gap:.75rem}
                @media(min-width:640px){.gh-prog .gh-opts{grid-template-columns:1fr 1fr}}
                .gh-prog label{position:relative;display:flex;flex-direction:column;align-items:center;gap:.5rem;cursor:pointer;
                    border:2px solid var(--gh-line);background:#fff;border-radius:14px;padding:1rem .9rem .95rem;transition:border-color .15s,background .15s,box-shadow .15s;margin:0;text-align:center}
                .gh-prog label:hover{border-color:var(--gh-blue)}
                .gh-prog input{position:absolute;top:.6rem;left:.6rem;width:1.15rem;height:1.15rem;accent-color:var(--gh-blue);margin:0}
                .gh-prog .gh-progimg{width:100%;max-width:230px;height:auto;object-fit:contain;pointer-events:none}
                .gh-prog .gh-d{font-size:.78rem;line-height:1.2rem;color:var(--gh-body)}
                .gh-prog .gh-check{position:absolute;top:.5rem;right:.6rem;width:1.5rem;height:1.5rem;border-radius:50%;
                    display:none;align-items:center;justify-content:center;background:var(--gh-blue);color:#fff;font-size:.85rem;font-weight:900}
                .gh-prog label:has(input:checked){border-color:var(--gh-blue);background:var(--gh-blue-bg);box-shadow:0 0 0 1px var(--gh-blue) inset}
                .gh-prog label:has(input:checked) .gh-check{display:flex}
                .gh-registration-choice:has(input:checked){border-color:var(--gh-blue);background:var(--gh-blue-bg)}
                .gh-registration-choice input{accent-color:var(--gh-blue)}
            </style>

            <form id="inquiry-form" method="POST" action="{{ route('inquiries.store') }}" class="gh-card-soft grid gap-5 p-5 sm:p-7" autocomplete="off">
                @csrf

                {{-- Honeypot anti-spam: HARUS tetap kosong. Disembunyikan dari manusia,
                     tapi bot pengisi-semua-field biasanya mengisinya → submission diabaikan. --}}
                <div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;overflow:hidden;" tabindex="-1">
                    <label>Jangan isi kolom ini
                        <input type="text" name="website" tabindex="-1" autocomplete="off" value="">
                    </label>
                </div>

                @if ($errors->any())
                    <div class="rounded-[8px] border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-700">
                        {{ $errors->first() ?: __('consultation_error') }}
                    </div>
                @endif

                @php($initialRegistrationType = old('registration_type', 'guardian'))
                <fieldset>
                    <legend class="text-sm font-bold text-[color:var(--gh-ink)]">{{ __('reg_type_label') }}</legend>
                    <p class="mt-1 text-xs leading-5 text-[color:var(--gh-muted)]">{{ __('reg_type_help') }}</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="gh-registration-choice flex cursor-pointer items-start gap-3 rounded-[16px] border-2 border-[var(--gh-line)] bg-white p-4">
                            <input class="mt-1 h-4 w-4 shrink-0" type="radio" name="registration_type" value="self" required @checked($initialRegistrationType === 'self')>
                            <span>
                                <span class="block font-black text-[color:var(--gh-ink)]">{{ __('reg_type_self') }}</span>
                                <span class="mt-1 block text-xs font-normal leading-5 text-[color:var(--gh-body)]">{{ __('reg_type_self_help') }}</span>
                            </span>
                        </label>
                        <label class="gh-registration-choice flex cursor-pointer items-start gap-3 rounded-[16px] border-2 border-[var(--gh-line)] bg-white p-4">
                            <input class="mt-1 h-4 w-4 shrink-0" type="radio" name="registration_type" value="guardian" required @checked($initialRegistrationType === 'guardian')>
                            <span>
                                <span class="block font-black text-[color:var(--gh-ink)]">{{ __('reg_type_guardian') }}</span>
                                <span class="mt-1 block text-xs font-normal leading-5 text-[color:var(--gh-body)]">{{ __('reg_type_guardian_help') }}</span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="gh-prog">
                    <legend class="mb-1 text-sm font-bold text-[color:var(--gh-ink)]">{{ __('consultation_program_label') }}</legend>
                    <div class="gh-opts">
                        <label>
                            <input type="radio" name="program" value="privat" required @checked(old('program', request('program')) === 'privat')>
                            <img class="gh-progimg" src="{{ asset('storage/images/program-privat.webp') }}?v=3" width="690" height="345" decoding="async" alt="{{ __('program_privat_label') }}" loading="lazy">
                            <span class="gh-d">{{ __('program_privat_help') }}</span>
                            <span class="gh-check" aria-hidden="true">&check;</span>
                        </label>
                        <label>
                            <input type="radio" name="program" value="classroom" required @checked(old('program', request('program')) === 'classroom')>
                            <img class="gh-progimg" src="{{ asset('storage/images/program-classroom.webp') }}?v=3" width="690" height="345" decoding="async" alt="{{ __('program_classroom_label') }}" loading="lazy">
                            <span class="gh-d">{{ __('program_classroom_help') }}</span>
                            <span class="gh-check" aria-hidden="true">&check;</span>
                        </label>
                    </div>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label id="guardian-name-wrap" class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]" @if($initialRegistrationType === 'self') hidden @endif>
                        {{ __('trial_parent') }}
                        <input id="guardian-name" class="input" name="parent_name" value="{{ old('parent_name') }}" @required($initialRegistrationType === 'guardian')>
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        {{ __('reg_participant_name') }}
                        <input class="input" name="student_name" value="{{ old('student_name') }}" required>
                    </label>
                    <div class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        <span>{{ __('reg_gender_label') }}</span>
                        <div class="flex gap-4 pt-1" style="font-weight:400;">
                            <label class="inline-flex items-center gap-2"><input type="radio" name="jenis_kelamin" value="L" required @checked(old('jenis_kelamin') === 'L')> {{ __('reg_gender_male') }}</label>
                            <label class="inline-flex items-center gap-2"><input type="radio" name="jenis_kelamin" value="P" @checked(old('jenis_kelamin') === 'P')> {{ __('reg_gender_female') }}</label>
                        </div>
                    </div>
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        <span>{{ __('trial_email') }} <span style="font-weight:400;color:var(--gh-muted);">{{ __('reg_optional') }}</span></span>
                        <input class="input" type="email" name="email" value="{{ old('email') }}">
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        {{ __('reg_wa_number_label') }}
                        <input class="input" type="tel" inputmode="tel" name="wa_number" value="{{ old('wa_number') }}" placeholder="{{ __('reg_wa_number_placeholder') }}" required>
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        {{ __('trial_age') }}
                        <select class="input" name="age_group" id="registration-age-group" required>
                            <option value="">{{ __('reg_age_placeholder') }}</option>
                            <option value="anak" @selected(old('age_group') === 'anak')>{{ __('age_anak') }}</option>
                            <option value="remaja" @selected(old('age_group') === 'remaja')>{{ __('age_remaja') }}</option>
                            <option value="dewasa" @selected(old('age_group') === 'dewasa')>{{ __('age_dewasa') }}</option>
                        </select>
                    </label>
                </div>

                <script>
                (() => {
                    const choices = document.querySelectorAll('input[name="registration_type"]');
                    const guardianWrap = document.getElementById('guardian-name-wrap');
                    const guardianInput = document.getElementById('guardian-name');
                    const ageGroup = document.getElementById('registration-age-group');
                    const nonAdultOptions = Array.from(ageGroup.options).filter((option) => ['anak', 'remaja'].includes(option.value));

                    function syncRegistrationType() {
                        const selected = document.querySelector('input[name="registration_type"]:checked');
                        const selfRegistration = selected?.value === 'self';

                        guardianWrap.hidden = selfRegistration;
                        guardianInput.required = !selfRegistration;
                        guardianInput.disabled = selfRegistration;

                        nonAdultOptions.forEach((option) => { option.disabled = selfRegistration; });
                        if (selfRegistration) ageGroup.value = 'dewasa';
                    }

                    choices.forEach((choice) => choice.addEventListener('change', syncRegistrationType));
                    syncRegistrationType();
                })();
                </script>

                <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                    {{ __('reg_addr_label') }}
                    <input class="input" name="alamat" value="{{ old('alamat') }}" placeholder="{{ __('reg_addr_placeholder') }}" required>
                </label>

                <div class="grid gap-4 sm:grid-cols-2" id="wl-wrap"
                     data-old-prov="{{ old('provinsi') }}" data-old-kota="{{ old('kota') }}" data-old-kec="{{ old('kecamatan') }}" data-old-kel="{{ old('kelurahan') }}">
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        {{ __('reg_provinsi') }}
                        <select class="input" name="provinsi" id="wl-prov" required>
                            <option value="">{{ __('reg_wl_loading') }}</option>
                        </select>
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        {{ __('reg_kota') }}
                        <select class="input" name="kota" id="wl-kota" required disabled>
                            <option value="">{{ __('reg_wl_pick_prov_first') }}</option>
                        </select>
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        {{ __('reg_kecamatan') }}
                        <select class="input" name="kecamatan" id="wl-kec" required disabled>
                            <option value="">{{ __('reg_wl_pick_kota_first') }}</option>
                        </select>
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[color:var(--gh-ink)]">
                        {{ __('reg_kelurahan') }}
                        <select class="input" name="kelurahan" id="wl-kel" required disabled>
                            <option value="">{{ __('reg_wl_pick_kec_first') }}</option>
                        </select>
                    </label>
                </div>

                <script>
                (function () {
                    var wrap = document.getElementById('wl-wrap');
                    var selProv = document.getElementById('wl-prov');
                    var selKota = document.getElementById('wl-kota');
                    var selKec = document.getElementById('wl-kec');
                    var selKel = document.getElementById('wl-kel');
                    var PICK = @json(__('reg_wl_pick'));
                    var PKOTA = @json(__('reg_wl_pick_kota_first'));
                    var PKEC = @json(__('reg_wl_pick_kec_first'));
                    var DEFAULT_PROV = 'Sulawesi Utara';
                    var oldProv = wrap.dataset.oldProv || '', oldKota = wrap.dataset.oldKota || '', oldKec = wrap.dataset.oldKec || '', oldKel = wrap.dataset.oldKel || '';
                    var byProv = {}, kecData = [];

                    function opt(v, t, data) { var o = document.createElement('option'); o.value = v; o.textContent = t; if (data) for (var k in data) o.dataset[k] = data[k]; return o; }
                    function reset(sel, ph) { sel.innerHTML = ''; sel.appendChild(opt('', ph)); sel.disabled = true; }
                    function codeOf(sel) { var o = sel.options[sel.selectedIndex]; return o ? (o.dataset.code || '') : ''; }

                    fetch('/wilayah/kota.json').then(function (r) { return r.json(); }).then(function (groups) {
                        selProv.innerHTML = ''; selProv.appendChild(opt('', PICK));
                        groups.forEach(function (g) { byProv[g.prov] = g.items; selProv.appendChild(opt(g.prov, g.prov)); });
                        var initial = oldProv || DEFAULT_PROV;
                        selProv.value = initial;
                        if (selProv.value === initial) loadKota(initial, oldKota, oldKec, oldKel);
                    }).catch(function () { selProv.innerHTML = ''; selProv.appendChild(opt('', PICK)); });

                    function loadKota(prov, pKota, pKec, pKel) {
                        reset(selKota, PKOTA); reset(selKec, PKOTA); reset(selKel, PKEC);
                        var items = byProv[prov] || [];
                        if (!items.length) return;
                        selKota.innerHTML = ''; selKota.appendChild(opt('', PICK));
                        items.forEach(function (it) { selKota.appendChild(opt(it.n, it.n, { code: it.c })); });
                        selKota.disabled = false;
                        if (pKota) { selKota.value = pKota; var o = selKota.options[selKota.selectedIndex]; if (o && o.value === pKota) loadKec(o.dataset.code, pKec, pKel); }
                    }
                    function loadKec(code, presetKec, presetKel) {
                        reset(selKec, PICK); reset(selKel, PKEC);
                        if (!code) return;
                        fetch('/wilayah/kota/' + code + '.json').then(function (r) { return r.json(); }).then(function (arr) {
                            kecData = arr;
                            selKec.innerHTML = ''; selKec.appendChild(opt('', PICK));
                            arr.forEach(function (k, i) { selKec.appendChild(opt(k.n, k.n, { i: i })); });
                            selKec.disabled = false;
                            if (presetKec) { selKec.value = presetKec; var o = selKec.options[selKec.selectedIndex]; if (o && o.value === presetKec) loadKel(o.dataset.i, presetKel); }
                        });
                    }
                    function loadKel(idx, presetKel) {
                        reset(selKel, PICK);
                        if (idx === undefined || idx === '') return;
                        var kels = (kecData[idx] && kecData[idx].kel) || [];
                        selKel.innerHTML = ''; selKel.appendChild(opt('', PICK));
                        kels.forEach(function (n) { selKel.appendChild(opt(n, n)); });
                        selKel.disabled = false;
                        if (presetKel) selKel.value = presetKel;
                    }

                    selProv.addEventListener('change', function () { loadKota(selProv.value); });
                    selKota.addEventListener('change', function () { loadKec(codeOf(selKota)); });
                    selKec.addEventListener('change', function () { var o = selKec.options[selKec.selectedIndex]; loadKel(o ? o.dataset.i : ''); });
                })();
                </script>

                <div class="grid gap-2">
                    <input type="hidden" name="g-recaptcha-response" id="inquiry-recaptcha-token">
                    <p class="text-xs leading-5 text-[color:var(--gh-muted)]">{{ app()->getLocale() === 'en' ? 'This form is protected by Google reCAPTCHA.' : 'Formulir ini dilindungi oleh Google reCAPTCHA.' }}</p>
                    @error('g-recaptcha-response')
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                    <p id="inquiry-recaptcha-error" class="hidden text-sm font-semibold text-red-700"></p>
                </div>

                <button id="inquiry-submit" class="gh-btn-blue px-5 py-3 text-sm">{{ __('trial_submit') }}</button>
            </form>
            <script>
            (() => {
                const form = document.getElementById('inquiry-form');
                const token = document.getElementById('inquiry-recaptcha-token');
                const button = document.getElementById('inquiry-submit');
                const error = document.getElementById('inquiry-recaptcha-error');
                const siteKey = @json((string) config('services.recaptcha.site_key'));

                form.addEventListener('submit', (event) => {
                    if (form.dataset.captchaVerified === '1') return;
                    event.preventDefault();
                    error.classList.add('hidden');
                    button.disabled = true;

                    if (!window.grecaptcha || typeof window.grecaptcha.execute !== 'function') {
                        error.textContent = @json(app()->getLocale() === 'en' ? 'Security verification could not load. Please try again.' : 'Verifikasi keamanan belum termuat. Silakan coba lagi.');
                        error.classList.remove('hidden');
                        button.disabled = false;
                        return;
                    }

                    window.grecaptcha.ready(() => {
                        window.grecaptcha.execute(siteKey, { action: 'inquiry' }).then((value) => {
                            token.value = value;
                            form.dataset.captchaVerified = '1';
                            form.requestSubmit();
                        }).catch(() => {
                            error.textContent = @json(app()->getLocale() === 'en' ? 'Security verification failed. Please try again.' : 'Verifikasi keamanan gagal. Silakan coba lagi.');
                            error.classList.remove('hidden');
                            button.disabled = false;
                        });
                    });
                });
            })();
            </script>
        </div>
    </section>
</x-layouts.app>
