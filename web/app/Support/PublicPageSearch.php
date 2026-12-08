<?php

namespace App\Support;

use Illuminate\Support\Collection;

class PublicPageSearch
{
    public static function search(string $search): Collection
    {
        $terms = preg_split('/\s+/u', mb_strtolower(trim($search)), -1, PREG_SPLIT_NO_EMPTY);
        if (!$terms) return collect();
        $en = app()->getLocale() === 'en';
        $pages = [
            ['/', 'home', 'seo_title_home', 'site_tagline', 'home beranda landing'],
            ['/faq', 'faq', 'pg_faq_h1', 'pg_faq_intro', 'faq questions pertanyaan umum bantuan'],
            ['/tentang', 'tentang', 'pg_tentang_h1', 'about_p2', 'about about us tentang profil instruktur'],
            ['/paket', 'paket-index', 'seo_title_paket', 'seo_desc_paket', 'packages plans pricing price harga biaya paket'],
            ['/daftar', 'consultation', 'seo_title_consultation', 'seo_desc_consultation', 'registration register daftar pendaftaran konsultasi trial'],
            ['/kebijakan-privasi', 'privacy', null, null, 'privacy privasi cookie cookies kebijakan data'],
        ];
        $results = collect();
        foreach ($pages as [$path, $view, $titleKey, $summaryKey, $aliases]) {
            $title = $titleKey ? __($titleKey) : ($en ? 'Privacy & cookies' : 'Privasi & cookie');
            $summary = $summaryKey ? __($summaryKey) : ($en ? 'How Grovehill protects your data and uses cookies.' : 'Cara Grovehill melindungi data dan menggunakan cookie.');
            $source = file_get_contents(resource_path('views/'.$view.'.blade.php'));
            preg_match_all('/__\([\'"]([^\'"]+)[\'"]\)/', $source, $keys);
            $content = implode(' ', array_map(fn ($key) => __($key), $keys[1]));
            if ($view === 'faq') {
                foreach (range(1, 11) as $i) $content .= ' '.__('faq_q'.$i).' '.__('faq_a'.$i);
            }
            $results->push(['title' => strip_tags($title), 'summary' => strip_tags($summary), 'url' => gh_url($path), 'searchable' => $aliases.' '.$content]);
        }
        $results->push(['title'=>$en?'Gallery':'Galeri','summary'=>$en?'Classroom moments and learning activities at Grovehill & Co.':'Suasana kelas dan kegiatan belajar di Grovehill & Co.','url'=>gh_url('/galeri'),'searchable'=>'gallery galeri foto photos kelas classroom kegiatan belajar']);
        foreach (config('grovehill_paket', []) as $slug => $package) {
            $content = [];
            array_walk_recursive($package, function ($text) use (&$content) {if (is_scalar($text)) $content[] = (string) $text;});
            $results->push([
                'title' => $package['judul_h1'][$en ? 'en' : 'id'],
                'summary' => $package['desk_seo'][$en ? 'en' : 'id'],
                'url' => gh_url('/paket/'.$slug),
                'searchable' => implode(' ', $content),
            ]);
        }
        return $results->filter(function ($page) use ($terms) {
            $haystack = mb_strtolower(html_entity_decode(strip_tags($page['title'].' '.$page['summary'].' '.$page['searchable']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            foreach ($terms as $term) if (!str_contains($haystack, $term)) return false;
            return true;
        })->sortByDesc(fn ($page) => str_contains(mb_strtolower($page['title']), mb_strtolower(trim($search))))->values();
    }
}
