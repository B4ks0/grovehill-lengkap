(async function(){
 const preview=document.querySelector('[data-print-preview]'),button=document.querySelector('[data-print-button]');
 button.addEventListener('click',()=>{if(document.body.classList.contains('siap'))window.print();});
 const images=async(root)=>Promise.all(Array.from(root.querySelectorAll('img')).map(img=>img.complete?Promise.resolve():new Promise(resolve=>{img.addEventListener('load',resolve,{once:true});img.addEventListener('error',resolve,{once:true});setTimeout(resolve,6000);})));
 function fits(column){const last=column.lastElementChild;return !last||last.getBoundingClientRect().bottom<=column.getBoundingClientRect().bottom+0.5;}
 function splitAt(node,n){
  const walker=document.createTreeWalker(node,NodeFilter.SHOW_TEXT);let t,used=0,point;
  while(t=walker.nextNode()){if(used+t.length>=n){point=[t,n-used];break;}used+=t.length;}
  if(!point)return null;
  const range=document.createRange();range.selectNodeContents(node);range.setEnd(...point);const first=node.cloneNode(false);first.append(range.cloneContents());
  range.selectNodeContents(node);range.setStart(...point);const rest=node.cloneNode(false);rest.append(range.cloneContents());return [first,rest];
 }
 function fittingSplit(node,column){
  const text=node.textContent;let lo=1,hi=text.length-1,best=0;
  while(lo<=hi){const mid=Math.floor((lo+hi)/2),pair=splitAt(node,mid);if(!pair)break;column.append(pair[0]);const ok=fits(column);pair[0].remove();if(ok){best=mid;lo=mid+1;}else hi=mid-1;}
  if(best<1)return null;
  // Keep whole words where possible; a long unbroken token may still wrap.
  if(text.length-best<90)best=Math.max(1,text.length-90);
  const space=text.slice(0,best).search(/\s+\S*$/);if(space>0)best=space+1;
  if(best<60)return null;
  const pair=splitAt(node,best);return pair&&pair[0].textContent.trim()&&pair[1].textContent.trim()?pair:null;
 }
 try{
  await document.fonts.ready;
  for(const template of document.querySelectorAll('template[data-article]')){
   const source=template.content;let paper,column,columns,index=0;
   async function newPage(first){
    paper=document.createElement('section');paper.className='paper';paper.append(source.querySelector(first?'[data-first-header]':'[data-next-header]').cloneNode(true));
    const grid=document.createElement('div');grid.className='column-grid';columns=[0,1].map(()=>{const c=document.createElement('div');c.className='column';grid.append(c);return c;});paper.append(grid);paper.append(source.querySelector('[data-footer]').cloneNode(true));preview.append(paper);
    await images(paper);index=0;column=columns[0];
   }
   async function advance(){if(index===0){index=1;column=columns[1];}else await newPage(false);}
   const queue=[];
   for(const block of source.querySelector('[data-blocks]').children){
    // Individual list items can cross columns without splitting a complete list unpredictably.
    if(block.tagName==='UL'){for(const li of block.children){const ul=block.cloneNode(false);ul.append(li.cloneNode(true));queue.push(ul);}}
    else queue.push(block.cloneNode(true));
   }
   await newPage(true);let iterations=0;
   while(queue.length){
    if(++iterations>10000)throw new Error('Isi terlalu panjang untuk dipaginasi.');
    const node=queue.shift();column.append(node);await images(node);
    let ok=fits(column);
    if(ok&&/^H[23]$/.test(node.tagName)&&queue.length){
     const probe=document.createElement('p');probe.textContent=queue[0].textContent.slice(0,90);column.append(probe);ok=fits(column);probe.remove();
    }
    if(ok)continue;
    node.remove();
    const available=column.getBoundingClientRect().bottom-(column.lastElementChild?.getBoundingClientRect().bottom??column.getBoundingClientRect().top);
    if(/^H[23]$/.test(node.tagName)&&column.children.length){queue.unshift(node);await advance();continue;}
    if(node.hasAttribute('data-print-keep')){if(!column.children.length)throw new Error('Blok latihan tidak muat di kolom.');queue.unshift(node);await advance();continue;}
    if(node.tagName==='FIGURE'){
     if(column.children.length){queue.unshift(node);await advance();continue;}
     const img=node.querySelector('img');if(img)img.style.maxHeight=Math.max(30,column.clientHeight-40)+'px';column.append(node);if(!fits(column))throw new Error('Gambar tidak muat di halaman.');continue;
    }
    if(available>90||!column.children.length){
     const pair=fittingSplit(node,column);
     if(pair){column.append(pair[0]);queue.unshift(pair[1]);await advance();continue;}
    }
    if(!column.children.length)throw new Error('Blok materi tidak dapat dipaginasi.');
    queue.unshift(node);await advance();
   }

  }
  // One full-width information section at the end of the entire document.
  const endingTemplate=document.querySelector('template[data-document-ending]');
  if(endingTemplate){
   const last=preview.lastElementChild,ending=endingTemplate.content.firstElementChild.cloneNode(true);
   last.insertBefore(ending,last.querySelector('.paper-footer'));
   if(!Array.from(last.querySelectorAll('.column')).every(fits)){
    ending.remove();
    const closing=document.createElement('section');closing.className='paper ending-only';
    closing.append(last.querySelector('.paper-header').cloneNode(true));closing.append(ending);closing.append(last.querySelector('.paper-footer').cloneNode(true));preview.append(closing);
   }
  }
  const pages=Array.from(preview.querySelectorAll('.paper'));
  pages.forEach((page,i)=>{page.querySelector('.footer-page').textContent='Halaman '+(i+1)+' dari '+pages.length;});
  await images(preview);
  if(pages.some(page=>Array.from(page.querySelectorAll('.column')).some(c=>!fits(c))))throw new Error('Isi melewati batas kertas.');
  document.body.classList.add('siap');button.disabled=false;
  if(new URLSearchParams(location.search).get('auto')==='1')setTimeout(()=>window.print(),300);
 }catch(error){document.querySelector('.loading').textContent='Cetakan belum dapat disiapkan. Muat ulang halaman untuk mencoba lagi.';console.error(error);}
})();
