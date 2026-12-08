{{--
    Tag SEO terpusat. Disisipkan dari layout, jadi setiap halaman yang memakai
    <x-layouts.app> otomatis kebagian tanpa disunting satu per satu.

    Dua hal yang sengaja dibuat begini:
    - canonical SELALU ke apex tanpa query string, supaya varian www dan
      tautan ber-utm tidak dihitung Google sebagai halaman yang berbeda.
    - hanya halaman publik yang boleh diindeks; sisanya (portal, login)
      diberi noindex agar tidak mengotori hasil pencarian.
--}}
@php
    $seoDescription = $seoDescription ?? null;   // halaman boleh menimpa lewat variabel ini
    $ghPath = rtrim(request()->getPathInfo(), '/');

    // Halaman publik ada dalam dua bahasa. Yang Indonesia di akar (kanonik,
    // sudah diindeks), yang Inggris di /en/... . $ghDasar adalah jalur tanpa
    // awalan bahasa, dipakai untuk mencocokkan pasangan hreflang.
    $ghEn    = $ghPath === '/en' || str_starts_with($ghPath, '/en/');
    $ghDasar = $ghEn ? gh_slug_id(substr($ghPath, 3)) : $ghPath;

    $ghUrlId = 'https://grovehill.co.id' . ($ghDasar === '' ? '/' : $ghDasar);
    $ghUrlEn = 'https://grovehill.co.id/en' . gh_slug_en($ghDasar);

    // Kanonik selalu menunjuk versi bahasa halaman ini sendiri, tanpa query
    // string, supaya varian ber-utm tidak dihitung sebagai halaman terpisah.
    $ghCanonical = $ghEn ? $ghUrlEn : $ghUrlId;
    if (request()->routeIs('blog.index', 'en.blog.index') && request()->integer('page') > 1) $ghCanonical .= '?page=' . request()->integer('page');

    $ghPublik    = $ghDasar === ''
                     || $ghDasar === '/faq'
                     || $ghDasar === '/tentang'
                     || $ghDasar === '/kebijakan-privasi'
                     || $ghDasar === '/daftar'
                     || str_starts_with($ghDasar, '/paket')
                     || $ghDasar === '/blog' || str_starts_with($ghDasar, '/blog/');
    $ghJudul     = trim($title ?? __('seo_title_home'));
    $ghDesk      = $seoDescription
                     ?? match (true) {
                         $ghDasar === '/daftar'           => __('seo_desc_consultation'),
                         $ghDasar === '/faq'               => __('seo_desc_faq'),
                         $ghDasar === '/tentang'           => __('seo_desc_tentang'),
                         $ghDasar === '/kebijakan-privasi' => __('privacy_meta_description'),
                         $ghDasar === '/paket'             => __('seo_desc_paket'),
                         default                          => __('seo_desc_home'),
                     };
    $ghGambar    = 'https://grovehill.co.id/og-image.png?v=1';

    // Remah roti dihitung di gh_remah() (routes/web.php) supaya markup di sini
    // dan daftar yang terlihat di layout selalu berasal dari sumber yang sama.
    $ghRemah   = gh_remah();
    $ghRemahLd = null;
    if (count($ghRemah) >= 2) {
        $ghRemahLd = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => []];
        foreach ($ghRemah as $ghIdx => $ghR) {
            $ghRemahLd['itemListElement'][] = [
                '@type'    => 'ListItem',
                'position' => $ghIdx + 1,
                'name'     => $ghR['nama'],
                'item'     => $ghR['url'],
            ];
        }
    }
@endphp
    <link rel="canonical" href="{{ $ghCanonical }}">
@if ($ghPublik && (! request()->routeIs('blog.*') || ($blogEnglishAvailable ?? true)))
    {{-- Pasangan bahasa. Tiap halaman menunjuk dirinya DAN pasangannya —
         Google mengabaikan hreflang yang tidak saling menunjuk balik. --}}
    <link rel="alternate" hreflang="id" href="{{ $ghUrlId }}">
    <link rel="alternate" hreflang="en" href="{{ $ghUrlEn }}">
    <link rel="alternate" hreflang="x-default" href="{{ $ghUrlId }}">
@endif
    <meta name="description" content="{{ $ghDesk }}">
@if ($ghPublik)
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
@else
    <meta name="robots" content="noindex, follow">
@endif
    <meta property="og:type" content="{{ request()->routeIs('blog.show', 'en.blog.show') ? 'article' : 'website' }}">
    <meta property="og:site_name" content="Grovehill &amp; Co">
    <meta property="og:locale" content="{{ app()->getLocale() === 'id' ? 'id_ID' : 'en_US' }}">
    <meta property="og:title" content="{{ $ghJudul }}">
    <meta property="og:description" content="{{ $ghDesk }}">
    <meta property="og:url" content="{{ $ghCanonical }}">
    <meta property="og:image" content="{{ $ghGambar }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Grovehill &amp; Co — les bahasa Inggris privat anak dan remaja">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ghJudul }}">
    <meta name="twitter:description" content="{{ $ghDesk }}">
    <meta name="twitter:image" content="{{ $ghGambar }}">
@if ($ghRemahLd)
    <script type="application/ld+json">{!! json_encode($ghRemahLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT) !!}</script>
@endif
@if ($ghDasar === '' && ! $ghEn)
@verbatim
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "EducationalOrganization",
          "@id": "https://grovehill.co.id/#organisasi",
          "name": "Grovehill & Co",
          "alternateName": "Grovehill and Co",
          "url": "https://grovehill.co.id/",
          "logo": "https://grovehill.co.id/grovehill/grovehill-logo.png",
          "image": "https://grovehill.co.id/og-image.png",
          "telephone": "6280000000000",
          "email": "info@example.com",
          "priceRange": "Rp150.000 - Rp1.200.000",
          "address": {
            "@type": "PostalAddress",
            "streetAddress": "[Alamat disensor], [Kelurahan], Kec. [Kecamatan]",
            "addressLocality": "Kota [Kota]",
            "addressRegion": "Sulawesi Utara",
            "addressCountry": "ID"
          },
          "geo": {
            "@type": "GeoCoordinates",
            "latitude": "0.000000",
            "longitude": "0.000000"
          },
          "hasMap": "https://maps.google.com/",
          "areaServed": { "@type": "City", "name": "Kota [Kota]" }
        },
        {
          "@type": "WebSite",
          "@id": "https://grovehill.co.id/#situs",
          "url": "https://grovehill.co.id/",
          "name": "Grovehill & Co",
          "inLanguage": "id-ID",
          "publisher": { "@id": "https://grovehill.co.id/#organisasi" },
          "hasPart": [
            { "@id": "https://grovehill.co.id/#nav-paket" },
            { "@id": "https://grovehill.co.id/#nav-faq" },
            { "@id": "https://grovehill.co.id/#nav-tentang" },
            { "@id": "https://grovehill.co.id/#nav-daftar" },
            { "@id": "https://grovehill.co.id/#nav-masuk" }
          ]
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-paket",
          "name": "Paket & biaya",
          "url": "https://grovehill.co.id/paket",
          "description": "Rincian paket Starter, Reguler, dan Intensif beserta biaya bulanannya."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-faq",
          "name": "Pertanyaan umum",
          "url": "https://grovehill.co.id/faq",
          "description": "Jawaban atas pertanyaan yang paling sering diajukan orang tua dan calon murid."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-tentang",
          "name": "Tentang kami",
          "url": "https://grovehill.co.id/tentang",
          "description": "Profil Grovehill & Co, cara mengajar, dan lokasi di Kota [Kota]."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-daftar",
          "name": "Daftar les",
          "url": "https://grovehill.co.id/daftar",
          "description": "Formulir pendaftaran les bahasa Inggris privat, termasuk dua sesi coba gratis."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-masuk",
          "name": "Masuk",
          "url": "https://grovehill.co.id/login",
          "description": "Masuk ke portal siswa untuk membuka materi, tugas, rapor, dan tagihan."
        },
        {
          "@type": "Course",
          "name": "Starter — Bahasa Inggris Pemula (A1–A2)",
          "description": "Kosakata dasar, percakapan sehari-hari, dan phonics untuk pemula.",
          "provider": { "@id": "https://grovehill.co.id/#organisasi" },
          "offers": {
            "@type": "Offer", "price": "500000", "priceCurrency": "IDR",
            "category": "Paket bulanan", "url": "https://grovehill.co.id/"
          }
        },
        {
          "@type": "Course",
          "name": "Reguler — Bahasa Inggris Menengah (B1–B2)",
          "description": "Latihan tata bahasa, membaca dan menulis, serta kelancaran berbicara.",
          "provider": { "@id": "https://grovehill.co.id/#organisasi" },
          "offers": {
            "@type": "Offer", "price": "800000", "priceCurrency": "IDR",
            "category": "Paket bulanan", "url": "https://grovehill.co.id/"
          }
        },
        {
          "@type": "Course",
          "name": "Intensif — Bahasa Inggris Lanjutan (B2–C1)",
          "description": "Bahasa Inggris akademik, presentasi, dan persiapan ujian.",
          "provider": { "@id": "https://grovehill.co.id/#organisasi" },
          "offers": {
            "@type": "Offer", "price": "1200000", "priceCurrency": "IDR",
            "category": "Paket bulanan", "url": "https://grovehill.co.id/"
          }
        }
      ]
    }
    </script>
@endverbatim
@endif
@if ($ghDasar === '' && $ghEn)
{{-- Padanan Inggris dari graf di atas. Organisasi memakai id yang sama
     supaya Google membacanya sebagai satu entitas, bukan dua. --}}
@verbatim
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "EducationalOrganization",
          "@id": "https://grovehill.co.id/#organisasi",
          "name": "Grovehill & Co",
          "alternateName": "Grovehill and Co",
          "url": "https://grovehill.co.id/",
          "logo": "https://grovehill.co.id/grovehill/grovehill-logo.png",
          "image": "https://grovehill.co.id/og-image.png",
          "telephone": "6280000000000",
          "email": "info@example.com",
          "priceRange": "Rp150.000 - Rp1.200.000",
          "address": {
            "@type": "PostalAddress",
            "streetAddress": "[Alamat disensor], [Kelurahan], Kec. [Kecamatan]",
            "addressLocality": "Kota [Kota]",
            "addressRegion": "Sulawesi Utara",
            "addressCountry": "ID"
          },
          "geo": {
            "@type": "GeoCoordinates",
            "latitude": "0.000000",
            "longitude": "0.000000"
          },
          "hasMap": "https://maps.google.com/",
          "areaServed": { "@type": "City", "name": "Kota [Kota]" }
        },
        {
          "@type": "WebSite",
          "@id": "https://grovehill.co.id/#situs-en",
          "url": "https://grovehill.co.id/en",
          "name": "Grovehill & Co",
          "inLanguage": "en",
          "publisher": { "@id": "https://grovehill.co.id/#organisasi" },
          "hasPart": [
            { "@id": "https://grovehill.co.id/#nav-en-paket" },
            { "@id": "https://grovehill.co.id/#nav-en-faq" },
            { "@id": "https://grovehill.co.id/#nav-en-tentang" },
            { "@id": "https://grovehill.co.id/#nav-en-daftar" },
            { "@id": "https://grovehill.co.id/#nav-en-masuk" }
          ]
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-en-paket",
          "name": "Packages & fees",
          "url": "https://grovehill.co.id/en/paket",
          "description": "Starter, Regular, and Intensive packages with their monthly fees."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-en-faq",
          "name": "FAQ",
          "url": "https://grovehill.co.id/en/faq",
          "description": "Answers to the questions parents and prospective students ask most."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-en-tentang",
          "name": "About us",
          "url": "https://grovehill.co.id/en/tentang",
          "description": "Who Grovehill & Co are, how we teach, and where we are in [Kota]."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-en-daftar",
          "name": "Register",
          "url": "https://grovehill.co.id/en/register",
          "description": "Registration form for private English tutoring, including two free trial sessions."
        },
        {
          "@type": "SiteNavigationElement",
          "@id": "https://grovehill.co.id/#nav-en-masuk",
          "name": "Log in",
          "url": "https://grovehill.co.id/login",
          "description": "Log in to the student portal for lessons, assignments, reports, and invoices."
        },
        {
          "@type": "Course",
          "name": "Starter — Beginner English (A1–A2)",
          "description": "Basic vocabulary, daily conversation, and phonics for beginners.",
          "provider": { "@id": "https://grovehill.co.id/#organisasi" },
          "offers": {
            "@type": "Offer", "price": "500000", "priceCurrency": "IDR",
            "category": "Monthly package", "url": "https://grovehill.co.id/en"
          }
        },
        {
          "@type": "Course",
          "name": "Regular — Intermediate English (B1–B2)",
          "description": "Grammar practice, reading and writing, and speaking fluency.",
          "provider": { "@id": "https://grovehill.co.id/#organisasi" },
          "offers": {
            "@type": "Offer", "price": "800000", "priceCurrency": "IDR",
            "category": "Monthly package", "url": "https://grovehill.co.id/en"
          }
        },
        {
          "@type": "Course",
          "name": "Intensive — Advanced English (B2–C1)",
          "description": "Academic English, presentation, and exam preparation.",
          "provider": { "@id": "https://grovehill.co.id/#organisasi" },
          "offers": {
            "@type": "Offer", "price": "1200000", "priceCurrency": "IDR",
            "category": "Monthly package", "url": "https://grovehill.co.id/en"
          }
        }
      ]
    }
    </script>
@endverbatim
@endif
