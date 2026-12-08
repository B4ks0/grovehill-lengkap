from django.core.paginator import Paginator

PAGE_SIZE = 12
LABELS = {'items':'Daftar','cards':'Daftar','slots':'Sesi belajar','pakets':'Paket latihan','rows':'Kelompok kelas',
          'links':'Skill tertaut','history':'Riwayat penilaian','tugas':'Template latihan','materi':'Template materi',
          'live':'Latihan live','lain':'Latihan lainnya','members':'Anggota kelas','attendance_rows':'Kehadiran',
          'assignments':'Tugas kelas','materials':'Pembelajaran kelas','topic_rows':'Topik Pustaka','liar':'Topik belum terdaftar','baris':'Peserta'}

def paginate_context(request, names, context):
    context.setdefault('pagination_sections',[])
    for name, parameter in names.items():
        page = Paginator(context[name], PAGE_SIZE).get_page(request.GET.get(parameter))
        context[name] = page
        if name == 'items' and 'shown' in context:
            context['shown'] = len(page)
        def url(number):
            query=request.GET.copy();query[parameter]=number
            return request.path+'?'+query.urlencode()
        context['pagination_sections'].append({'label':LABELS.get(name,name),'page':page,
            'previous':url(page.previous_page_number()) if page.has_previous() else None,
            'next':url(page.next_page_number()) if page.has_next() else None,
            'numbers':[{'number':n,'url':url(n),'active':n==page.number} for n in page.paginator.get_elided_page_range(page.number,on_each_side=1,on_ends=1) if isinstance(n,int)]})
    return context
