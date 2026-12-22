<div class="stack-vault" id="stackStage" data-csrf="{{ csrf_token() }}" data-stage="{{ json_encode($layer->payload()) }}" wire:ignore>
{{--
    One stage and its playbooks. The file list and viewer draw themselves from
    data-stage, which the script keeps current so a page restored by
    wire:navigate's Back isn't out of date.

    wire:navigate can bring this page in without a full load, so the script is
    a closure that re-runs on each visit, and its window-level listeners retire
    themselves once this element is gone.
--}}
@include('tools.stack.styles')

<a href="{{ route('stack.index') }}" wire:navigate class="sv-back">← Back to the stack</a>

<header class="sv-head">
  <div class="sv-art">@include('tools.stack.art.'.$layer->icon)</div>
  <div class="sv-copy">
    <div class="sv-no">{{ sprintf('%02d', $number) }}</div>
    <h1>{{ $layer->name }}</h1>
    <p>{{ $layer->about() }}</p>
    @include('tools.stack.badges', ['badges' => $layer->technologies(), 'named' => true])
    <button type="button" class="sv-btn" id="svTech">Edit technologies</button>
  </div>
</header>

<div class="sv-desk" id="svDesk">
  <aside class="sv-side">
    <div class="sv-label">Playbooks</div>
    <div class="sv-tools">
      <button type="button" class="sv-btn" id="svNew">+ New</button>
      <label class="sv-btn sv-up">Upload<input type="file" accept=".md,.markdown,text/markdown" multiple></label>
    </div>
    <ul class="sv-files" id="svFiles"></ul>
    <p class="sv-hint">Drag a file up or down to rearrange (on a phone, hold it first). You can also drop .md files anywhere in this area.</p>
  </aside>
  <section id="svView" aria-label="Open playbook"></section>
</div>

<nav class="sv-steps" aria-label="Stages">
  @if ($previous)
    <a href="{{ route('stack.show', $previous) }}" wire:navigate><small>← Previous</small>{{ $previous->name }}</a>
  @endif
  @if ($next)
    <a href="{{ route('stack.show', $next) }}" wire:navigate class="nx"><small>Next →</small>{{ $next->name }}</a>
  @endif
</nav>

<dialog class="sv-dialog" id="svDialog" aria-labelledby="svDialogTitle">
  <form>
    <h2 id="svDialogTitle">{{ $layer->name }} technologies</h2>
    <label><span class="sv-label">Technologies</span><input class="sv-in" name="tech" maxlength="120" placeholder="Blade, Livewire 4, Alpine" value="{{ $layer->tech }}"><span class="sv-hint">Separate with commas. Well-known ones get their logo.</span></label>
    <div class="sv-err" role="alert"></div>
    <div class="sv-acts"><button type="button" class="sv-btn">Cancel</button><button type="submit" class="sv-btn primary">Save</button></div>
  </form>
</dialog>

<dialog class="sv-dialog" id="svMove" aria-labelledby="svMoveTitle">
  <form>
    <h2 id="svMoveTitle">Move playbook to…</h2>
    <label><span class="sv-label">Stage</span>
      <select class="sv-in" name="layer">
        <option value="">Choose a stage</option>
        @foreach ($stages as $stage)
          @unless ($stage->is($layer))
            <option value="{{ $stage->id }}">{{ sprintf('%02d', $loop->index) }} · {{ $stage->name }}</option>
          @endunless
        @endforeach
      </select>
      <span class="sv-hint">It goes to the bottom of that stage's list.</span>
    </label>
    <div class="sv-err" role="alert"></div>
    <div class="sv-acts"><button type="button" class="sv-btn">Cancel</button><button type="submit" class="sv-btn primary">Move</button></div>
  </form>
</dialog>

@verbatim
<script>
(()=>{
const $=id=>document.getElementById(id),root=$('stackStage'),desk=$('svDesk'),list=$('svFiles'),view=$('svView'),dialog=$('svDialog');
const stage=JSON.parse(root.dataset.stage),files=stage.playbooks;
const wanted=+new URLSearchParams(location.search).get('file');
let cur=Math.max(0,files.findIndex(f=>f.id===wanted));
let mode='preview';   // preview | raw | edit | new

async function api(method,path,body){
  const res=await fetch('/stack'+path,{method,headers:{'X-CSRF-TOKEN':root.dataset.csrf,'Accept':'application/json','Content-Type':'application/json'},body:body===undefined?undefined:JSON.stringify(body)});
  if(res.status===204)return null;
  const data=await res.json().catch(()=>null);
  if(!res.ok)throw new Error(res.status===419||res.status===401?'Your session expired. Reload the page and log in again.':(data?.message||'Request failed ('+res.status+')'));
  return data;
}
const toast=message=>window.dispatchEvent(new CustomEvent('toast',{detail:{message}}));
const esc=t=>String(t).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const day={month:'short',day:'numeric',year:'numeric'};
const updated=(f,time)=>'Updated '+new Date(f.updated).toLocaleString('en-US',time?{...day,hour:'numeric',minute:'2-digit'}:day);

/* ---------- what changed ---------- */
// Line endings and space around the whole file don't count as a change; the server ignores them too.
const norm=t=>String(t).replace(/\r\n?/g,'\n').trim();
const linesOf=t=>{const a=String(t).replace(/\r\n?/g,'\n').split('\n');while(a.length&&!a[a.length-1].trim())a.pop();return a};

/** Which lines of `now` are new, which of `was` are gone, and where in `now` they were. */
function compare(was,now){
  const a=linesOf(was),b=linesOf(now),added=new Set(),cut=new Set(),removed=[];
  let s=0,ea=a.length,eb=b.length;
  while(s<ea&&s<eb&&a[s]===b[s])s++;
  while(ea>s&&eb>s&&a[ea-1]===b[eb-1]){ea--;eb--}
  const n=ea-s,m=eb-s,drop=(i,j)=>{removed.push(a[s+i]);cut.add(s+j)},take=j=>added.add(s+j);
  // Longest common subsequence of the part that differs. A huge rewrite is simply all old out, all new in.
  if(n*m>4e6){for(let i=0;i<n;i++)drop(i,0);for(let j=0;j<m;j++)take(j)}
  else{
    const t=Array.from({length:n+1},()=>new Uint32Array(m+1));
    for(let i=n-1;i>=0;i--)for(let j=m-1;j>=0;j--)t[i][j]=a[s+i]===b[s+j]?t[i+1][j+1]+1:Math.max(t[i+1][j],t[i][j+1]);
    let i=0,j=0;
    while(i<n||j<m){
      if(i<n&&j<m&&a[s+i]===b[s+j]){i++;j++}
      else if(i<n&&(j===m||t[i+1][j]>=t[i][j+1])){drop(i,j);i++}
      else{take(j);j++}
    }
  }
  return {added,cut,removed,length:b.length};
}
const count=(n,word)=>`${n} line${n===1?'':'s'} ${word}`;

/** Paints the highlights behind the textarea and says what saving would do. */
function mark(){
  const f=files[cur],text=$('svText').value,save=view.querySelector('[data-act=save]');
  if(mode!=='edit')return;
  const same=norm(text)===norm(f.content),renamed=$('svName').value.trim()!==f.filename;
  const d=same?{added:new Set(),cut:new Set(),removed:[],length:0}:compare(f.content,text);
  $('svMarks').innerHTML=text.split('\n').map((line,i)=>{
    const c=(d.added.has(i)?' add':'')+(d.cut.has(i)?' cut':'')+(i===d.length-1&&d.cut.has(d.length)?' cut-end':'');
    return `<div class="sv-line${c}">${esc(line)||'\u200b'}</div>`;
  }).join('');
  $('svMarks').scrollTop=$('svText').scrollTop;
  const parts=[];
  if(d.added.size)parts.push(count(d.added.size,'added'));
  if(d.removed.length)parts.push(count(d.removed.length,'removed'));
  if(renamed)parts.push('renamed');
  $('svSum').textContent=parts.join(' · ')||'No changes';
  $('svGone').innerHTML=d.removed.length?`<span class="sv-label">Removed</span><pre>${d.removed.map(l=>esc(l)||'\u200b').join('\n')}</pre>`:'';
  save.disabled=same&&!renamed;
}

/** Leaving the editor throws typing away, so every way out asks first. */
const dirty=()=>{
  if(mode!=='edit'&&mode!=='new')return false;
  const f=mode==='edit'?files[cur]:{filename:'',content:''};
  return $('svName').value!==f.filename||norm($('svText').value)!==norm(f.content);
};
const mayLeave=async()=>!dirty()||await vault.confirm({title:'Discard your unsaved changes?',ok:'Discard',cancel:'Keep editing',danger:true});

/* ---------- drawing ---------- */
// The newline after <textarea> and <pre> is the one HTML swallows.
const editor=f=>`<div class="card sv-doc"><div class="sv-bar"><span>${f?'Edit playbook<small id="svSum" role="status">No changes</small>':'New playbook'}</span><button type="button" class="sv-btn" data-act="cancel">Cancel</button><button type="button" class="sv-btn primary" data-act="save">Save</button></div>
  <div class="sv-edit"><label class="sv-label" for="svName">File name</label><input class="sv-in" id="svName" maxlength="120" placeholder="file-name.md" value="${esc(f?.filename??'')}"><label class="sv-label" for="svText">Content</label><div class="sv-code"><div class="sv-marks" id="svMarks" aria-hidden="true"></div><textarea class="sv-in" id="svText" spellcheck="false" placeholder="Write in Markdown…">\n${esc(f?.content??'')}</textarea></div><div class="sv-gone" id="svGone"></div></div></div>`;
const icons={
  copy:'<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/>',
  download:'<path d="M12 4v11"/><path d="m7 11 5 5 5-5"/><path d="M5 20h14"/>',
  move:'<path d="M4 12h15"/><path d="m14 7 5 5-5 5"/>',
  edit:'<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
  delete:'<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
  check:'<path d="m5 12 5 5 9-10"/>'};
const svg=n=>`<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[n]}</svg>`;
const ibtn=(act,label,cls='')=>`<button type="button" class="sv-btn sv-ico ${cls}" data-act="${act}" title="${label}" aria-label="${label}">${svg(act)}</button>`;
const reader=f=>`<div class="card sv-doc"><div class="sv-bar"><span>${esc(f.filename)}<small>${updated(f,true)}</small></span><div class="sv-seg"><button type="button" data-mode="preview" aria-pressed="${mode==='preview'}">Preview</button><button type="button" data-mode="raw" aria-pressed="${mode==='raw'}">Raw</button></div><div class="sv-icons">${ibtn('copy','Copy')}${ibtn('download','Download as .md')}${ibtn('move','Move to another stage')}${ibtn('edit','Edit')}${ibtn('delete','Delete','danger')}</div></div>
  ${!f.content.trim()?'<div class="sv-none">This file is empty.</div>':mode==='raw'?`<pre class="sv-raw">\n${esc(f.content)}</pre>`:`<div class="sv-md">${f.html}</div>`}</div>`;
const empty='<label class="sv-up sv-drop"><b>No playbooks yet</b><span>Drop .md files here, click to browse, or use “+ New” to write one.</span><input type="file" accept=".md,.markdown,text/markdown" multiple></label>';

// Drawn apart from the viewer, so rearranging never disturbs an open editor.
const renderList=()=>{
  root.dataset.stage=JSON.stringify(stage);
  list.classList.toggle('can-move',files.length>1);
  list.innerHTML=files.map((x,i)=>`<li data-id="${x.id}"><button type="button" data-f="${i}" aria-current="${i===cur&&mode!=='new'}">${esc(x.filename)}<small>${updated(x)}</small></button></li>`).join('');
};
const render=()=>{
  const f=files[cur];
  renderList();
  view.innerHTML=mode==='new'?editor():!f?empty:mode==='edit'?editor(f):reader(f);
  if(mode==='edit'&&f)mark();
  // Keeps the open file in the address, so it can be bookmarked or reloaded.
  history.replaceState(history.state,'',location.pathname+(f?'?file='+f.id:''));
};
const show=(i,m='preview')=>{cur=i;mode=m;render()};

/* ---------- rearranging ---------- */
// Drag a file up or down. A mouse drags straight away; a finger holds for a moment
// first, so a swipe still scrolls the list. Alt + ↑/↓ does the same from the keyboard.
let saving=Promise.resolve();
/** Makes a change to the list, then slides each file from where it was to where it is now. */
function glide(change){
  const was=new Map([...list.children].map(li=>[li.dataset.id,li.getBoundingClientRect().top]));
  change();
  for(const li of list.children){
    li.getAnimations().forEach(a=>a.cancel());
    const by=was.get(li.dataset.id)-li.getBoundingClientRect().top;
    if(by)li.animate([{transform:`translateY(${by}px)`},{transform:'none'}],{duration:180,easing:'ease-out'});
  }
}
function arrange(ids){
  const open=files[cur],before=files.map(f=>f.id);
  if(ids.join()===before.join()){glide(renderList);return}
  const put=order=>{const keep=files[cur];files.sort((a,b)=>order.indexOf(a.id)-order.indexOf(b.id));cur=Math.max(0,files.indexOf(keep));glide(renderList)};
  put(ids);
  // One save at a time, so quick moves reach the server in the order they were made.
  saving=saving.then(()=>api('PATCH',`/layers/${stage.id}/playbooks/order`,{ids}))
    .then(()=>toast('✓ Order saved'))
    .catch(err=>{put(before);vault.alert(err.message,'Could not rearrange')});
}
const orderShown=()=>[...list.children].map(li=>+li.dataset.id);
let dragged=false,held=false;
// Once a finger has picked a file up, moving it must not scroll the page.
list.addEventListener('touchmove',e=>{if(held)e.preventDefault()},{passive:false});
list.addEventListener('contextmenu',e=>{if(files.length>1)e.preventDefault()});
list.addEventListener('pointerdown',e=>{
  const li=e.target.closest('li');
  dragged=false;
  if(!li||e.button!==0||files.length<2)return;
  const touch=e.pointerType!=='mouse',from=e.clientY,drag=new AbortController(),on={signal:drag.signal};
  let y=from,frame=0,hold=0;
  const place=()=>{
    const at=y-list.getBoundingClientRect().top+list.scrollTop;
    const next=[...list.children].find(o=>o!==li&&at<o.offsetTop+o.offsetHeight/2)??null;
    if(next!==li.nextElementSibling)glide(()=>list.insertBefore(li,next));
  };
  // Holding a file at the top or bottom edge scrolls a long list.
  const scroll=()=>{
    const r=list.getBoundingClientRect(),step=y<r.top+28?-6:y>r.bottom-28?6:0;
    if(step){list.scrollTop+=step;place()}
    frame=requestAnimationFrame(scroll);
  };
  const lift=()=>{dragged=true;li.classList.add('moving');list.classList.add('sorting');scroll()};
  const end=keep=>{
    drag.abort();cancelAnimationFrame(frame);clearTimeout(hold);held=false;
    if(!dragged)return;
    li.classList.remove('moving');list.classList.remove('sorting');
    if(keep)arrange(orderShown());else glide(renderList);
  };
  if(touch)hold=setTimeout(()=>{held=true;lift()},300);
  window.addEventListener('pointermove',m=>{
    y=m.clientY;
    if(!dragged){
      if(Math.abs(y-from)<(touch?10:5))return;
      // A finger that moves before the hold is up is scrolling.
      if(touch){end(false);return}
      lift();
    }
    place();
  },on);
  window.addEventListener('pointerup',()=>end(true),on);
  window.addEventListener('pointercancel',()=>end(false),on);
  window.addEventListener('keydown',k=>{if(k.key==='Escape')end(false)},on);
});
list.addEventListener('keydown',e=>{
  const li=e.target.closest('li'),step={ArrowUp:-1,ArrowDown:1}[e.key];
  if(!li||!step||!e.altKey)return;
  e.preventDefault();
  const ids=orderShown(),at=ids.indexOf(+li.dataset.id),to=at+step;
  if(to<0||to>=ids.length)return;
  [ids[at],ids[to]]=[ids[to],ids[at]];
  arrange(ids);
  list.querySelector(`[data-id="${li.dataset.id}"] button`).focus();
});

/* ---------- actions ---------- */
list.addEventListener('click',async e=>{
  const t=e.target.closest('[data-f]');
  if(dragged){dragged=false;return}
  if(t&&!e.target.closest('.sv-grip')&&await mayLeave())show(+t.dataset.f);
});
$('svNew').onclick=async()=>{if(await mayLeave()){show(cur,'new');$('svName').focus()}};
view.addEventListener('input',e=>{if(e.target.id==='svText'||e.target.id==='svName')mark()});
view.addEventListener('scroll',e=>{if(e.target.id==='svText')$('svMarks').scrollTop=e.target.scrollTop},true);
view.addEventListener('click',async e=>{
  const t=e.target.closest('button');
  if(!t)return;
  const f=files[cur];
  if(t.dataset.mode){show(cur,t.dataset.mode);return}
  switch(t.dataset.act){
    case 'edit': show(cur,'edit');$('svText').focus({preventScroll:true}); break;
    case 'cancel': if(await mayLeave())show(cur); break;
    case 'copy': copy(f.content,t); break;
    case 'download': download(f); break;
    case 'move': if(await mayLeave()){moveForm.reset();moveForm.querySelector('.sv-err').textContent='';moveDialog.showModal()} break;
    case 'save': save(t); break;
    case 'delete':
      if(!await vault.confirm({title:`Delete "${f.filename}"?`,message:"This can't be undone.",ok:'Delete',danger:true}))return;
      try{await api('DELETE','/playbooks/'+f.id);files.splice(cur,1);show(Math.max(0,cur-1));toast('Playbook deleted.')}
      catch(err){vault.alert(err.message,'Could not delete')}
  }
});
async function copy(text,btn){
  let ok=true;
  // navigator.clipboard only exists on https or localhost.
  try{await navigator.clipboard.writeText(text)}
  catch(e){const a=document.createElement('textarea');a.value=text;a.style.cssText='position:fixed;opacity:0';document.body.append(a);a.select();ok=document.execCommand('copy');a.remove()}
  const was=btn.innerHTML;
  btn.innerHTML=ok?svg('check'):'Blocked';
  setTimeout(()=>btn.innerHTML=was,1500);
}
function download(f){
  const url=URL.createObjectURL(new Blob([f.content],{type:'text/markdown;charset=utf-8'})),a=document.createElement('a');
  a.href=url;a.download=/\.(md|markdown)$/i.test(f.filename)?f.filename:f.filename+'.md';
  document.body.append(a);a.click();a.remove();
  setTimeout(()=>URL.revokeObjectURL(url),1000);
}

/* ---------- moving to another stage ---------- */
const moveDialog=$('svMove'),moveForm=moveDialog.querySelector('form');
moveForm.querySelector('[type=button]').onclick=()=>moveDialog.close();
moveForm.onsubmit=async e=>{
  e.preventDefault();
  const f=files[cur],to=moveForm.elements.layer.value;
  if(!to){moveForm.querySelector('.sv-err').textContent='Choose a stage.';return}
  try{
    await api('PATCH',`/playbooks/${f.id}/move`,{layer:+to});
    moveDialog.close();
    files.splice(cur,1);show(Math.max(0,cur-1));
    toast('Moved to '+moveForm.elements.layer.selectedOptions[0].textContent.trim()+'.');
  }catch(err){moveForm.querySelector('.sv-err').textContent=err.message}
};

async function save(btn){
  const isNew=mode==='new',body={filename:$('svName').value,content:$('svText').value};
  btn.disabled=true;
  try{
    const saved=await api(isNew?'POST':'PATCH',isNew?`/layers/${stage.id}/playbooks`:'/playbooks/'+files[cur].id,body);
    if(isNew)files.push(saved);else files[cur]=saved;
    show(isNew?files.length-1:cur);toast('✓ Playbook saved');
  }catch(err){btn.disabled=false;vault.alert(err.message,'Could not save')}
}
async function add(picked){
  if(!picked.length||!await mayLeave())return;
  const failed=[],same=[],changed=[];
  let added=0;
  for(const file of picked){
    if(!/\.(md|markdown)$/i.test(file.name)){failed.push(`${file.name}: only .md files can be added.`);continue}
    try{
      const content=await file.text(),at=files.findIndex(f=>f.filename.toLowerCase()===file.name.toLowerCase());
      if(at<0){files.push(await api('POST',`/layers/${stage.id}/playbooks`,{filename:file.name,content}));added++}
      else if(norm(content)===norm(files[at].content))same.push({at,name:file.name});
      else changed.push({at,content,name:file.name});
    }
    catch(err){failed.push(`${file.name}: ${err.message}`)}
  }
  if(changed.length){
    // Nothing is saved yet: the editor shows what differs, and Save or Cancel decides.
    show(changed[0].at,'edit');
    $('svText').value=changed[0].content;
    mark();
    toast('Not saved yet. Check the changes, then Save.');
  }
  else if(added){show(files.length-1);toast(`✓ Added ${added} playbook${added===1?'':'s'}`)}
  else if(same.length){show(same[0].at);toast(same.length===1?`No changes: ${same[0].name} is the same`:`No changes in ${same.length} files`)}
  if(changed.length>1)failed.push(...changed.slice(1).map(c=>`${c.name}: has changes too. Upload it again after this one.`));
  if(failed.length)vault.alert(failed.join('\n'),'Not added yet');
}
desk.addEventListener('change',e=>{if(e.target.type==='file'){const picked=[...e.target.files];e.target.value='';add(picked)}});
desk.addEventListener('dragover',e=>{if(e.dataTransfer.types.includes('Files')){e.preventDefault();desk.classList.add('over')}});
desk.addEventListener('dragleave',e=>{if(!desk.contains(e.relatedTarget))desk.classList.remove('over')});
desk.addEventListener('drop',e=>{desk.classList.remove('over');if(e.dataTransfer.files.length){e.preventDefault();add([...e.dataTransfer.files])}});

/* ---------- technologies ---------- */
const form=dialog.querySelector('form');
$('svTech').onclick=async()=>{if(await mayLeave()){show(cur);form.reset();dialog.showModal()}};
form.querySelector('[type=button]').onclick=()=>dialog.close();
form.onsubmit=async e=>{
  e.preventDefault();
  // The badges are drawn by the server, so reload to show them.
  try{await api('PATCH','/layers/'+stage.id,{tech:form.elements.tech.value.trim()});location.reload()}
  catch(err){form.querySelector('.sv-err').textContent=err.message}
};

/* ---------- leaving with unsaved typing ---------- */
const gone=new AbortController(),on={signal:gone.signal};
const live=fn=>e=>root.isConnected?fn(e):gone.abort();
window.addEventListener('beforeunload',live(e=>{if(dirty())e.preventDefault()}),on);
// Links here swap the page without unloading it, so they need their own guard. The
// answer comes later, so the visit is stopped first and made again if they agree.
let leaving=false;
document.addEventListener('livewire:navigate',live(e=>{
  if(leaving||!dirty())return;
  e.preventDefault();
  const {url,history:back}=e.detail;
  mayLeave().then(yes=>{
    if(yes){leaving=true;Livewire.navigate(url.href??url)}
    // Back or Forward has already changed the address, so put this page's back.
    else if(back)history.replaceState(history.state,'','/stack/'+stage.id+(files[cur]?'?file='+files[cur].id:''));
  });
}),on);

render();
})();
</script>
@endverbatim
</div>
