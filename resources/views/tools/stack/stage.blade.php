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

<header class="sv-head {{ $number % 2 ? 'is-left' : 'is-right' }}">
  <div class="sv-art">@include('tools.stack.art.'.$layer->icon)</div>
  <div class="sv-copy">
    <div class="sv-no">{{ sprintf('%02d', $number) }}</div>
    <h1>{{ $layer->name }}</h1>
    <p>{{ $layer->about() }}</p>
    @include('tools.stack.badges', ['badges' => $layer->technologies()])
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
    <p class="sv-hint">You can also drop .md files anywhere in this area.</p>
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
    <label><span class="sv-label">Technologies</span><input class="sv-in" name="tech" maxlength="120" placeholder="Blade, Livewire 4, Alpine" value="{{ $layer->tech }}"><span class="sv-hint">Separate with commas. Each one becomes a badge.</span></label>
    <div class="sv-err" role="alert"></div>
    <div class="sv-acts"><button type="button" class="sv-btn">Cancel</button><button type="submit" class="sv-btn primary">Save</button></div>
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
const lines=f=>f.content?f.content.split('\n').length:0;
const day={month:'short',day:'numeric',year:'numeric'};
const updated=(f,time)=>'Updated '+new Date(f.updated).toLocaleString('en-US',time?{...day,hour:'numeric',minute:'2-digit'}:day);

/** Leaving the editor throws typing away, so every way out asks first. */
const dirty=()=>{
  if(mode!=='edit'&&mode!=='new')return false;
  const f=mode==='edit'?files[cur]:{filename:'',content:''};
  return $('svName').value!==f.filename||$('svText').value!==f.content;
};
const mayLeave=()=>!dirty()||confirm('Discard your unsaved changes?');

/* ---------- drawing ---------- */
// The newline after <textarea> and <pre> is the one HTML swallows.
const editor=f=>`<div class="card sv-doc"><div class="sv-bar"><span>${f?'Edit playbook':'New playbook'}</span><button type="button" class="sv-btn" data-act="cancel">Cancel</button><button type="button" class="sv-btn primary" data-act="save">Save</button></div>
  <div class="sv-edit"><label class="sv-label" for="svName">File name</label><input class="sv-in" id="svName" maxlength="120" placeholder="file-name.md" value="${esc(f?.filename??'')}"><label class="sv-label" for="svText">Content</label><textarea class="sv-in" id="svText" spellcheck="false" placeholder="Write in Markdown…">\n${esc(f?.content??'')}</textarea></div></div>`;
const reader=f=>`<div class="card sv-doc"><div class="sv-bar"><span>${esc(f.filename)}<small>${lines(f)} line${lines(f)===1?'':'s'} · ${updated(f,true)}</small></span><div class="sv-seg"><button type="button" data-mode="preview" aria-pressed="${mode==='preview'}">Preview</button><button type="button" data-mode="raw" aria-pressed="${mode==='raw'}">Raw</button></div><button type="button" class="sv-btn" data-act="copy">Copy</button><button type="button" class="sv-btn" data-act="edit">Edit</button><button type="button" class="sv-btn danger" data-act="delete">Delete</button></div>
  ${!f.content.trim()?'<div class="sv-none">This file is empty.</div>':mode==='raw'?`<pre class="sv-raw">\n${esc(f.content)}</pre>`:`<div class="sv-md">${f.html}</div>`}</div>`;
const empty='<label class="sv-up sv-drop"><b>No playbooks yet</b><span>Drop .md files here, click to browse, or use “+ New” to write one.</span><input type="file" accept=".md,.markdown,text/markdown" multiple></label>';

const render=()=>{
  const f=files[cur];
  root.dataset.stage=JSON.stringify(stage);
  list.innerHTML=files.map((x,i)=>`<li><button type="button" data-f="${i}" aria-current="${i===cur&&mode!=='new'}">${esc(x.filename)}<small>${updated(x)}</small></button></li>`).join('');
  view.innerHTML=mode==='new'?editor():!f?empty:mode==='edit'?editor(f):reader(f);
  // Keeps the open file in the address, so it can be bookmarked or reloaded.
  history.replaceState(history.state,'',location.pathname+(f?'?file='+f.id:''));
};
const show=(i,m='preview')=>{cur=i;mode=m;render()};

/* ---------- actions ---------- */
list.addEventListener('click',e=>{const t=e.target.closest('[data-f]');if(t&&mayLeave())show(+t.dataset.f)});
$('svNew').onclick=()=>{if(mayLeave()){show(cur,'new');$('svName').focus()}};
view.addEventListener('click',async e=>{
  const t=e.target.closest('button');
  if(!t)return;
  const f=files[cur];
  if(t.dataset.mode){show(cur,t.dataset.mode);return}
  switch(t.dataset.act){
    case 'edit': show(cur,'edit');$('svText').focus({preventScroll:true}); break;
    case 'cancel': if(mayLeave())show(cur); break;
    case 'copy': copy(f.content,t); break;
    case 'save': save(t); break;
    case 'delete':
      if(!confirm(`Delete "${f.filename}"? This can't be undone.`))return;
      try{await api('DELETE','/playbooks/'+f.id);files.splice(cur,1);show(Math.max(0,cur-1));toast('Playbook deleted.')}
      catch(err){alert('Could not delete: '+err.message)}
  }
});
async function copy(text,btn){
  let ok=true;
  // navigator.clipboard only exists on https or localhost.
  try{await navigator.clipboard.writeText(text)}
  catch(e){const a=document.createElement('textarea');a.value=text;a.style.cssText='position:fixed;opacity:0';document.body.append(a);a.select();ok=document.execCommand('copy');a.remove()}
  btn.textContent=ok?'Copied':'Blocked';
  setTimeout(()=>btn.textContent='Copy',1500);
}
async function save(btn){
  const isNew=mode==='new',body={filename:$('svName').value,content:$('svText').value};
  btn.disabled=true;
  try{
    const saved=await api(isNew?'POST':'PATCH',isNew?`/layers/${stage.id}/playbooks`:'/playbooks/'+files[cur].id,body);
    if(isNew)files.push(saved);else files[cur]=saved;
    show(isNew?files.length-1:cur);toast('✓ Playbook saved');
  }catch(err){btn.disabled=false;alert('Could not save: '+err.message)}
}
async function add(picked){
  if(!picked.length||!mayLeave())return;
  const failed=[];
  let added=0;
  for(const file of picked){
    if(!/\.(md|markdown)$/i.test(file.name)){failed.push(`${file.name}: only .md files can be added.`);continue}
    try{files.push(await api('POST',`/layers/${stage.id}/playbooks`,{filename:file.name,content:await file.text()}));added++}
    catch(err){failed.push(`${file.name}: ${err.message}`)}
  }
  if(added){show(files.length-1);toast(`✓ Added ${added} playbook${added===1?'':'s'}`)}
  if(failed.length)alert('Could not add:\n'+failed.join('\n'));
}
desk.addEventListener('change',e=>{if(e.target.type==='file'){const picked=[...e.target.files];e.target.value='';add(picked)}});
desk.addEventListener('dragover',e=>{if(e.dataTransfer.types.includes('Files')){e.preventDefault();desk.classList.add('over')}});
desk.addEventListener('dragleave',e=>{if(!desk.contains(e.relatedTarget))desk.classList.remove('over')});
desk.addEventListener('drop',e=>{desk.classList.remove('over');if(e.dataTransfer.files.length){e.preventDefault();add([...e.dataTransfer.files])}});

/* ---------- technologies ---------- */
const form=dialog.querySelector('form');
$('svTech').onclick=()=>{if(mayLeave()){show(cur);form.reset();dialog.showModal()}};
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
// Links here swap the page without unloading it, so they need their own guard.
document.addEventListener('livewire:navigate',live(e=>{if(!mayLeave())e.preventDefault()}),on);

render();
})();
</script>
@endverbatim
</div>
