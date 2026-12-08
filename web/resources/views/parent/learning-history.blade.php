@if(!empty($learningHistory))
@php
 $historyFirst = $learningHistory[0];
 $historyLatest = $learningHistory[count($learningHistory)-1];
 $historySimulated = collect($learningHistory)->contains('simulated',true);
@endphp
<style>
.gh-history{margin-top:24px;min-width:0}
.gh-history-heading{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:8px;margin-bottom:14px}
.gh-history-heading h2{margin:0;font-size:22px}.gh-history-period{font-size:12px;color:var(--gh-muted)}
.gh-history-panel{padding:20px;min-width:0}
.gh-history-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
.gh-history-tabs button{padding:8px 12px;border:1px solid var(--gh-line);border-radius:999px;background:transparent;color:var(--gh-body);font:800 12px Nunito,sans-serif;cursor:pointer;min-height:36px}
.gh-history-tabs button[aria-pressed=true]{background:var(--gh-mint);border-color:#87ae93;color:#28593d}
.gh-history-tabs button:focus-visible,.gh-history-chart [role=button]:focus-visible{outline:2px solid var(--gh-green-dark);outline-offset:3px}
.gh-history-caption{font-size:12px;line-height:1.6;color:var(--gh-muted);margin:0 0 10px}
.gh-history-chart{display:block;width:100%;height:240px;overflow:visible}
.gh-history-chart text{font-family:Nunito,sans-serif;fill:var(--gh-muted);font-size:10px}
.gh-history-chart [role=button]{cursor:pointer}
.gh-history-slider{width:100%;accent-color:#387c51;margin:8px 0 16px;cursor:pointer}
.gh-history-selection{border-top:1px solid var(--gh-line);padding-top:16px}
.gh-history-selected-heading{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;margin-bottom:8px}
.gh-history-selected-heading h3{font-size:17px;margin:0}
.gh-history-source{font-size:10px;font-weight:800;color:var(--gh-muted)}
.gh-history-focus{font-size:12px;line-height:1.6;color:var(--gh-body);margin:0 0 14px}
.gh-history-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.gh-history-metrics strong{display:block;font:600 24px Fredoka,sans-serif;color:var(--gh-ink);overflow-wrap:anywhere}
.gh-history-metrics span{display:block;font-size:11px;line-height:1.5;color:var(--gh-muted);margin-top:4px}
.gh-history-extra{margin:14px 0 0;font-size:12px;line-height:1.7;color:var(--gh-body)}
.gh-history-disclosure{margin-top:18px;border-top:1px solid var(--gh-line);padding-top:14px}
.gh-history-disclosure summary{font-size:13px;font-weight:800;color:var(--gh-ink);cursor:pointer}
.gh-history-table-scroll{overflow-x:auto;margin-top:12px;max-width:100%;overscroll-behavior-x:contain}
.gh-history-table{border-collapse:collapse;min-width:780px;width:100%;font-size:12px;text-align:left}
.gh-history-table th,.gh-history-table td{padding:10px;border-bottom:1px solid var(--gh-line);white-space:nowrap}
.gh-history-table thead th{font-size:10px;color:var(--gh-muted);background:var(--gh-cream)}
.gh-history-table td:not(:first-child),.gh-history-table thead th:not(:first-child){text-align:right}
.gh-history-table th[scope=row]{font-weight:800}
.gh-history-table a{color:var(--gh-green-dark);text-decoration:underline;text-underline-offset:3px}
.gh-history-data-note{margin:14px 0 0;font-size:11px;line-height:1.7;color:var(--gh-muted)}
@media(max-width:600px){.gh-history-panel{padding:16px}.gh-history-heading h2{font-size:20px}.gh-history-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.gh-history-chart{height:230px}}
</style>
<section class="gh-history" id="perkembangan" aria-labelledby="gh-history-title">
 <div class="gh-history-heading"><h2 id="gh-history-title">Perkembangan dari awal belajar</h2><span class="gh-history-period">{{ $historyFirst['label'] }} – {{ $historyLatest['label'] }}</span></div>
 <div class="gh-card gh-history-panel" data-learning-history>
  <div class="gh-history-tabs" aria-label="Pilih grafik perkembangan">
   <button type="button" data-history-mode="vocabulary" aria-pressed="true">Kosakata</button>
   <button type="button" data-history-mode="cefr" aria-pressed="false">CEFR</button>
   <button type="button" data-history-mode="cumulative_achieved" aria-pressed="false">Skill</button>
   <button type="button" data-history-mode="rating" aria-pressed="false">Rating</button>
  </div>
  <p class="gh-history-caption" data-history-caption>Pilih titik atau geser penanda bulan untuk melihat rinciannya.</p>
  <svg class="gh-history-chart" data-history-chart role="img" aria-label="Grafik perkembangan kosakata"></svg>
  <label class="sr-only" for="gh-history-month">Pilih bulan perkembangan</label>
  <input class="gh-history-slider" id="gh-history-month" data-history-month type="range" min="0" max="{{ count($learningHistory)-1 }}" value="{{ count($learningHistory)-1 }}" aria-valuetext="{{ $historyLatest['label'] }}">
  <div class="gh-history-selection" aria-live="polite" aria-atomic="true">
   <div class="gh-history-selected-heading"><h3 data-history-label>{{ $historyLatest['label'] }}</h3><span class="gh-history-source" data-history-source>{{ $historyLatest['simulated'] ? 'Memuat data simulasi' : 'Catatan bulanan' }}</span></div>
   <p class="gh-history-focus" data-history-focus>{{ $historyLatest['theme'] }}</p>
   <div class="gh-history-metrics">
    <div><strong data-history-cefr>{{ $historyLatest['cefr'] ?? '—' }}</strong><span>Level CEFR</span></div>
    <div><strong data-history-vocabulary>{{ isset($historyLatest['vocabulary']) ? number_format($historyLatest['vocabulary'],0,',','.') : '—' }}</strong><span>Perkiraan kosakata</span></div>
    <div><strong data-history-monthly>{{ $historyLatest['monthly_achieved'] ?? '—' }}</strong><span>Skill tercapai bulan ini</span></div>
    <div><strong data-history-rating>{{ isset($historyLatest['rating']) ? number_format($historyLatest['rating'],2,',','.').' / 5' : '—' }}</strong><span>Rating materi bulan ini</span></div>
   </div>
   <p class="gh-history-extra" data-history-extra>{{ $historyLatest['cumulative_achieved'] ?? '—' }} skill berbeda pernah tercapai sepanjang riwayat.</p>
  </div>
  <details class="gh-history-disclosure">
   <summary>Riwayat lengkap · {{ count($learningHistory) }} bulan</summary>
   <div class="gh-history-table-scroll" tabindex="0" aria-label="Tabel riwayat bulanan, geser horizontal">
    <table class="gh-history-table">
     <thead><tr><th scope="col">Bulan</th><th scope="col">CEFR</th><th scope="col">Kosakata</th><th scope="col">Bertambah</th><th scope="col">Skill bulan ini</th><th scope="col">Total skill berbeda</th><th scope="col">Pertama tercapai</th><th scope="col">Nilai naik</th><th scope="col">Rating</th></tr></thead>
     <tbody>
      @foreach($learningHistory as $entry)
       <tr><th scope="row"><a href="{{ route('parent.dashboard',['month'=>$entry['period']]) }}">{{ $entry['label'] }}</a>@if($entry['baseline']) <small>· awal</small>@endif</th><td>{{ $entry['cefr'] ?? '—' }}</td><td>{{ isset($entry['vocabulary']) ? number_format($entry['vocabulary'],0,',','.') : '—' }}</td><td>{{ isset($entry['vocabulary_gain']) ? ($entry['vocabulary_gain']>0?'+':'').number_format($entry['vocabulary_gain'],0,',','.') : '—' }}</td><td>{{ $entry['monthly_achieved'] ?? '—' }}</td><td>{{ $entry['cumulative_achieved'] ?? '—' }}</td><td>{{ $entry['first_achieved'] ?? '—' }}</td><td>{{ $entry['improved_count'] ?? '—' }}</td><td>{{ isset($entry['rating']) ? number_format($entry['rating'],2,',','.').' / 5' : '—' }}</td></tr>
      @endforeach
     </tbody>
    </table>
   </div>
   <p class="gh-history-data-note">Total skill dihitung dari rekap sesi; setiap kemampuan dihitung sekali setelah mencapai nilai 80% atau lebih. “Pertama tercapai” berarti pertama kali tercatat tercapai dalam seluruh riwayat; “nilai naik” membandingkan skill yang sama dengan bulan sebelumnya. Rating bulanan memakai skill yang dinilai pada materi bulan itu, sehingga kumpulan skill antarbulan dapat berbeda.</p>
  </details>
  @if($historySimulated)<p class="gh-history-data-note">Riwayat memuat data simulasi untuk penyesuaian perkembangan. Angka kosakata adalah perkiraan; tahapan CEFR historis bukan hasil tes atau sertifikasi resmi. Titik awal menunjukkan kondisi saat mulai belajar.</p>@endif
  <script type="application/json" data-history-data>@json($learningHistory)</script>
 </div>
</section>
<script>
(() => {
 const root=document.querySelector('[data-learning-history]');
 if(!root)return;
 const data=JSON.parse(root.querySelector('[data-history-data]').textContent);
 if(!data.length)return;
 const svg=root.querySelector('[data-history-chart]'),slider=root.querySelector('[data-history-month]');
 const levels=['PRE-A1','A1','A2','B1','B2','C1','C2'];
 const descriptions={vocabulary:'Perkiraan kosakata yang dipelajari.',cefr:'Tahapan CEFR yang tercatat pada tiap bulan.',cumulative_achieved:'Total skill berbeda dari rekap sesi yang pernah tercapai; setiap skill dihitung sekali.',rating:'Rata-rata rating skill pada materi tiap bulan. Kumpulan skill antarbulan dapat berbeda.'};
 let mode='vocabulary',selected=data.length-1;
 const ns='http://www.w3.org/2000/svg';
 const number=value=>value===null||value===undefined?'—':new Intl.NumberFormat('id-ID').format(value);
 const valueOf=row=>mode==='cefr'?(row.cefr===null?null:levels.indexOf(row.cefr)):row[mode];
 const el=(name,attrs,text)=>{
  const node=document.createElementNS(ns,name);
  Object.entries(attrs).forEach(([key,value])=>node.setAttribute(key,String(value)));
  if(text!==undefined)node.textContent=text;
  svg.append(node);return node;
 };
 const draw=()=>{
  const width=Math.max(230,Math.round(svg.clientWidth)),height=230,left=42,right=16,top=20,bottom=40;
  svg.setAttribute('viewBox','0 0 '+width+' '+height);svg.replaceChildren();
  const values=data.map(valueOf).filter(v=>v!==null&&v!==undefined&&v>=0);
  let min=0,max=1,ticks=[];
  if(mode==='cefr'){
   min=Math.min(...values,1);max=Math.max(...values,2);
   for(let n=min;n<=max;n++)ticks.push(n);
  }else if(mode==='rating'){max=5;ticks=[0,1,2,3,4,5];}
  else{
   const highest=Math.max(0,...values);
   const base=mode==='vocabulary'?(highest>=1000?500:100):(highest>=40?10:5);
   const step=Math.max(base,Math.ceil(highest/(5*base))*base);
   max=Math.max(step,Math.ceil(highest/step)*step);
   for(let n=0;n<=max;n+=step)ticks.push(n);
  }
  const x=i=>left+(width-left-right)*i/Math.max(1,data.length-1);
  const y=value=>height-bottom-(height-top-bottom)*(value-min)/Math.max(1,max-min);
  ticks.forEach(t=>{
   el('line',{x1:left,x2:width-right,y1:y(t),y2:y(t),stroke:'#d9e4dc','stroke-width':1});
   const label=mode==='cefr'?levels[t]:mode==='vocabulary'&&t>=1000?(t/1000).toLocaleString('id-ID')+'k':number(Number(t.toFixed(1)));
   el('text',{x:left-8,y:y(t)+3,'text-anchor':'end'},label);
  });
  const tickIndices=[...new Set([0,Math.round((data.length-1)/3),Math.round((data.length-1)*2/3),data.length-1])];
  tickIndices.forEach(i=>el('text',{x:x(i),y:height-14,'text-anchor':i===0?'start':i===data.length-1?'end':'middle'},data[i].short_label));
  let segment=[];
  const plot=()=>{
   if(segment.length>1)el('polyline',{points:segment.join(' '),fill:'none',stroke:'#387c51','stroke-width':2.5,'stroke-linejoin':'round','stroke-linecap':'round'});
   segment=[];
  };
  let prior=null;
  data.forEach((row,i)=>{
   const value=valueOf(row);
   if(value===null||value===undefined||value<0){plot();prior=null;return;}
   if(mode==='cefr'&&prior!==null)segment.push(x(i)+','+y(prior));
   segment.push(x(i)+','+y(value));prior=value;
  });plot();
  const selectedValue=valueOf(data[selected]);
  if(selectedValue!==null&&selectedValue!==undefined)el('line',{x1:x(selected),x2:x(selected),y1:top,y2:height-bottom,stroke:'#8eab98','stroke-width':1,'stroke-dasharray':'3 4'});
  data.forEach((row,i)=>{
   const value=valueOf(row);
   if(value===null||value===undefined||value<0)return;
   const group=el('g',{role:'button',tabindex:'0','aria-label':row.label+': '+(mode==='cefr'?row.cefr:number(value)), 'data-history-point':i});
   const hit=document.createElementNS(ns,'circle');hit.setAttribute('cx',x(i));hit.setAttribute('cy',y(value));hit.setAttribute('r',12);hit.setAttribute('fill','transparent');group.append(hit);
   const dot=document.createElementNS(ns,'circle');Object.entries({cx:x(i),cy:y(value),r:i===selected?5:3.5,fill:i===selected?'#387c51':'#fff',stroke:'#387c51','stroke-width':2}).forEach(([k,v])=>dot.setAttribute(k,String(v)));group.append(dot);
   group.addEventListener('click',()=>choose(i));
   group.addEventListener('keydown',event=>{
    if(['Enter',' '].includes(event.key)){event.preventDefault();choose(i);svg.querySelector('[data-history-point="'+selected+'"]')?.focus();}
    if(['ArrowLeft','ArrowRight'].includes(event.key)){
     event.preventDefault();choose(Math.max(0,Math.min(data.length-1,i+(event.key==='ArrowRight'?1:-1))));
     svg.querySelector('[data-history-point="'+selected+'"]')?.focus();
    }
   });
  });
  svg.setAttribute('aria-label',descriptions[mode]+' '+data[0].label+' sampai '+data[data.length-1].label);
 };
 const choose=index=>{
  selected=index;const row=data[index];
  slider.value=index;slider.setAttribute('aria-valuetext',row.label);
  root.querySelector('[data-history-label]').textContent=row.baseline?'Awal belajar · '+row.label:row.label;
  root.querySelector('[data-history-source]').textContent=row.simulated?'Memuat data simulasi':'Catatan bulanan';
  root.querySelector('[data-history-focus]').textContent=row.theme||'Materi dan hasil yang tercatat pada bulan ini.';
  root.querySelector('[data-history-cefr]').textContent=row.cefr||'—';
  root.querySelector('[data-history-vocabulary]').textContent=number(row.vocabulary);
  root.querySelector('[data-history-monthly]').textContent=number(row.monthly_achieved);
  root.querySelector('[data-history-rating]').textContent=row.rating===null?'—':row.rating.toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2})+' / 5';
  const extras=[];
  if(row.vocabulary_gain!==null)extras.push((row.vocabulary_gain>0?'+':'')+number(row.vocabulary_gain)+' kosakata dibanding bulan sebelumnya');
  if(row.cumulative_achieved!==null)extras.push(number(row.cumulative_achieved)+' skill berbeda pernah tercapai');
  if(row.first_achieved!==null&&!row.baseline)extras.push(number(row.first_achieved)+' pertama kali tercapai dalam riwayat');
  if(row.improved_count!==null)extras.push(number(row.improved_count)+' nilai naik dari bulan sebelumnya');
  root.querySelector('[data-history-extra]').textContent=extras.join(' · ')+(extras.length?'.':'');
  draw();
 };
 slider.addEventListener('input',()=>choose(Number(slider.value)));
 root.querySelectorAll('[data-history-mode]').forEach(button=>button.addEventListener('click',()=>{
  mode=button.dataset.historyMode;
  root.querySelectorAll('[data-history-mode]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
  root.querySelector('[data-history-caption]').textContent=descriptions[mode]+' Pilih titik atau geser penanda bulan.';
  draw();
 }));
 new ResizeObserver(draw).observe(svg);
 root.querySelector('[data-history-caption]').textContent=descriptions[mode]+' Pilih titik atau geser penanda bulan.';
 choose(selected);
})();
</script>
@endif
