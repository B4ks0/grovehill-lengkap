"""Organised sidebar navigation. Labels and icons do not depend on model names."""
from django.urls import reverse

def sidebar(request):
    # label, route, icon, optional route arguments
    definitions = [
        ('Utama', [('Dashboard','panel:dashboard','grid')]),
        ('Pelajar & kelas', [
            ('Pendaftaran','panel:registration','user-plus'),
            ('Data pelajar','panel:list','users',('students',)),
            ('Kelompok kelas','panel:classgroup','users'),
            ('Instruktur','panel:list','user',('instructors',)),
            ('Akses LMS','panel:access','lock'),
        ]),
        ('Pembelajaran & materi', [
            ('Sesi belajar','panel:board','calendar'),
            ('Pustaka','panel:library_board','book'),
            ('Susunan Pustaka','panel:library_topics','folder'),
            ('Paket latihan','panel:paket_board','layers'),
            ('Template latihan & materi','panel:template_library','file'),
            ('Latihan live','panel:live_board','play'),
            ('Latihan mandiri LMS','panel:latihan_board','layers'),
        ]),
        ('Penilaian & perkembangan', [
            ('Kotak koreksi','panel:grading_inbox','check'),
            ('Hasil live quiz','panel:quiz_results','chart'),
            ('Peta Bloom & CEFR','panel:bloom_board','chart'),
            ('Penilaian Bloom','panel:bloom_deck','check'),
            ('Skill & rating bulanan','panel:bloom_monthly','calendar'),
        ]),
        ('Administrasi', [('Keuangan','panel:keuangan','chart'),('Paket belajar','panel:package_board','layers'),('Gratis paket','panel:package_grants','credit'),('Mitra','panel:mitra','users'),('Pengeluaran','panel:pengeluaran','file'),('Pembayaran','panel:list','credit',('payments',))]),
        ('Website', [('Galeri website','panel:gallery_board','image'),('Poster beranda','panel:poster_board','image'),('Carousel beranda LMS','panel:carousel_board','image'),('Blog publik','panel:blog_board','globe')]),
        ('Data pendukung', [
            ('Data sesi','panel:list','calendar',('publications',)),
            ('Data tugas','panel:list','file',('assignments',)),
            ('Jawaban pelajar','panel:list','file',('submissions',)),
            ('Laporan lama','panel:list','file',('reports',)),
            ('Rencana lama Django','panel:list','calendar',('lesson-plans',)),
            ('Materi lama','panel:list','book',('materials',)),
            ('Akun website','panel:list','users',('web-users',)),
            ('Keikutsertaan program','panel:list','check',('enrollments',)),
            ('Program belajar','panel:list','layers',('programs',)),
            ('Paket kursus','panel:list','layers',('courses',)),
            ('Rencana lama LMS','panel:list','calendar',('learning-plans',)),
        ]),
    ]
    if getattr(request.user,'is_staff',False):
        definitions[3][1].extend([
            ('Profil perkembangan','admin:panel_studentlearningprofile_changelist','user'),
            ('CEFR & kosakata bulanan','admin:panel_studentmonthlyrecap_changelist','chart'),
        ])
    if getattr(request.user,'is_staff',False):
        definitions[2][1].insert(2,('Panduan praktik','admin:panel_libraryguide_changelist','book'))
        definitions[3][1].append(('Jawaban panduan','admin:panel_libraryguideprogress_changelist','file'))
    sections=[]
    for title, items in definitions:
        entries=[]
        for label,route,icon,*arguments in items:
            url=reverse(route,args=arguments[0] if arguments else None)
            entries.append({'label':label,'href':url,'icon':icon,'registration':route=='panel:registration','active':False})
        sections.append({'title':title,'entries':entries,'collapsed':title=='Data pendukung','active':False})
    # Longest match prevents /bloom/ and /perpustakaan/ from selecting two links.
    matches=[entry for section in sections for entry in section['entries']
             if request.path==entry['href'] or (entry['href']!='/' and request.path.startswith(entry['href']))]
    if matches:
        max(matches,key=lambda entry:len(entry['href']))['active']=True
    for section in sections:section['active']=any(entry['active'] for entry in section['entries'])
    return {'sidebar_sections':sections}
