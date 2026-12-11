<div class="visualizer-guide">
{{--
    Concept Visualizer guide — SQL, authored directly as a Blade view.

    Unlike the first four this one has no counterpart in project-overview/;
    it was written here, so this file is the original rather than a port.

    Guides are hand-authored and self-contained. Only <style> and <script>
    sit inside verbatim — the markup is plain Blade so the masthead reads
    its labels from App\Tools\Visualizer\GuideLibrary.

    Rendered full-bleed by layouts/canvas.blade.php.
--}}

@verbatim
<style>
:root{
  --inset:var(--color-bg-secondary);
  --bg:var(--color-bg);             /* platform page colour */
  --panel:var(--color-card-bg);          /* raised */
  --panel-lift:#27272C;
  --panel-2:#1c1c20;
  --line:rgba(255,255,255,.08);
  --line-soft:rgba(255,255,255,.05);
  --ink:#ffffff;
  --ink-dim:rgba(255,255,255,.45);
  --ink-faint:rgba(255,255,255,.28);
  --sql:#3FCF8E;            /* emerald — this guide's accent */
  --sql-hot:#5ce3a6;
  --sql-soft:rgba(63,207,142,.14);
  --amber:#c98a2e;
  --red:#ff5d5d;
  --radius:16px;
}
/* Scoped: an unlayered `*` reset would out-rank Tailwind's utility
   layer and strip the platform header's spacing. */
.visualizer-guide *{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{
  background:
    radial-gradient(1100px 560px at 84% -10%, rgba(63,207,142,.10), transparent 60%),
    radial-gradient(900px 500px at -10% 110%, rgba(195,7,63,.06), transparent 55%),
    url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='28'%3E%3Ccircle cx='14' cy='14' r='1' fill='white' fill-opacity='0.1'/%3E%3C/svg%3E"),
    var(--bg);
  background-size:auto,auto,28px 28px,auto;
  background-attachment:fixed;
  color:var(--ink);
  font-family:'Roboto',ui-sans-serif,system-ui,sans-serif;
  line-height:1.5;
  min-height:100vh;
}
/* Padding lives here, not on body, so the platform header stays flush. */
.visualizer-guide{padding:clamp(16px,3vw,40px)}
.wrap{max-width:1180px;margin:0 auto}

/* ---------- header ---------- */
.eyebrow{display:flex;justify-content:space-between;align-items:center;
  font-family:'JetBrains Mono',monospace;font-size:12px;letter-spacing:.18em;
  color:var(--sql);text-transform:uppercase;margin-bottom:18px}
.eyebrow .right{color:var(--ink-faint)}
.masthead{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
/* The mark carries its own colour, so no tile behind it — the glow is a
   drop-shadow that follows the logo shape rather than a square. */
.glyph{width:58px;height:58px;flex:none;display:grid;place-items:center;
  filter:drop-shadow(0 6px 20px rgba(63,207,142,.38))}
.glyph img{width:100%;height:100%;object-fit:contain}
h1{font-family:'League Spartan','JetBrains Mono',sans-serif;font-weight:700;
  font-size:clamp(28px,5.5vw,48px);line-height:1;letter-spacing:-.01em}
h1 .accent{color:var(--sql)}
.sub{font-family:'JetBrains Mono',monospace;letter-spacing:.26em;text-transform:uppercase;
  color:var(--ink-dim);font-size:clamp(11px,2vw,14px);margin-top:8px}
.rule{height:2px;background:linear-gradient(90deg,var(--sql),transparent);margin:22px 0 24px;border-radius:2px}

/* ---------- the statement, full width ---------- */
/* The query is the hero here, so it gets the top of the page rather than a
   column — the other guides put a terminal or a spine in this slot. */
.stmt-card{border:1px solid var(--line);border-radius:var(--radius);background:var(--panel);
  overflow:hidden;margin-bottom:22px}
.stmt-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
  padding:9px 14px;border-bottom:1px solid var(--line);background:var(--panel-2)}
.stmt-head .s-label{font-family:'JetBrains Mono',monospace;font-size:10px;letter-spacing:.16em;
  text-transform:uppercase;color:var(--ink-faint)}
.stmt-head .s-dot{width:9px;height:9px;border-radius:50%;background:var(--sql);display:inline-block;
  margin-right:8px;vertical-align:middle}
.stmt-body{padding:14px 16px;font-family:'JetBrains Mono',monospace;font-size:14.5px;overflow-x:auto}

.q-line{display:flex;gap:14px;align-items:baseline;padding:3px 10px;border-radius:7px;
  border-left:2px solid transparent;white-space:nowrap}
.q-kw{color:var(--sql);font-weight:700;min-width:86px;flex:none}
.q-body{color:var(--ink);display:inline-block}
/* The clause this step adds is wiped in from the left, so the statement
   reads as being written rather than swapped out. */
.q-line.current .q-body{clip-path:inset(0 0 0 0);transition:clip-path .45s ease}
.q-line.current.typing .q-body{clip-path:inset(0 101% 0 0)}
.q-line.current.tip .q-body::after{content:"";display:inline-block;width:7px;height:.95em;
  background:var(--sql);margin-left:7px;vertical-align:-1px;animation:caret 1.05s steps(1) infinite}
@keyframes caret{0%,49%{opacity:1}50%,100%{opacity:0}}
.q-body .lit{color:var(--sql-hot)}
.q-body .fn{color:var(--ink)}
.q-body .cmt{color:var(--ink-faint)}
/* a clause already applied by an earlier step */
.q-line.done .q-kw{color:var(--ink-dim)}
.q-line.done .q-body{color:var(--ink-dim)}
/* the clause this step introduces */
.q-line.current{background:var(--sql-soft);border-left-color:var(--sql)}
/* clauses still to come — the shape of the statement, before it exists */
.q-line.ghost{opacity:.26}
.q-line.ghost .q-kw,.q-line.ghost .q-body{color:var(--ink-faint)}

/* ---------- execution order ---------- */
/* The point of this strip: you write SELECT first, the engine runs it fifth. */
.exec{display:flex;align-items:center;gap:8px;flex-wrap:wrap;
  padding:11px 16px;border-top:1px solid var(--line-soft);background:var(--inset)}
.exec .e-label{font-family:'JetBrains Mono',monospace;font-size:9px;letter-spacing:.16em;
  text-transform:uppercase;color:var(--ink-faint);margin-right:2px}
.e-pill{font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;
  border:1px solid var(--line);border-radius:7px;padding:4px 9px;color:var(--ink-faint);
  background:var(--panel-2);transition:color .2s,border-color .2s,background .2s}
.e-pill.done{color:var(--ink-dim)}
.e-pill.on{color:#0d2b1e;background:var(--sql);border-color:var(--sql);
  box-shadow:0 0 14px rgba(63,207,142,.35)}
.e-arrow{color:var(--ink-faint);font-size:11px}
.exec.na{opacity:.3}
.exec .e-note{font-family:'JetBrains Mono',monospace;font-size:10.5px;color:var(--ink-faint)}

/* ---------- layout ---------- */
.grid{display:grid;grid-template-columns:minmax(260px,.8fr) minmax(340px,1.2fr);gap:24px;align-items:start}
@media(max-width:900px){.grid{grid-template-columns:1fr}}

/* ---------- step list ---------- */
.list{display:flex;flex-direction:column;gap:7px}
.cmd{position:relative;text-align:left;width:100%;cursor:pointer;
  background:var(--panel);border:1px solid var(--line-soft);border-radius:11px;
  padding:12px 14px 12px 16px;color:var(--ink);transition:border-color .2s,background .2s;
  display:grid;grid-template-columns:auto 1fr;gap:13px;align-items:center;font-family:inherit}
.cmd:hover{border-color:var(--line);background:var(--panel-2)}
.cmd:focus-visible{outline:2px solid var(--sql);outline-offset:2px}
.cmd.active{border-color:var(--sql);background:linear-gradient(90deg,var(--sql-soft),transparent 70%)}
.cmd.active::before{content:"";position:absolute;left:0;top:8px;bottom:8px;width:3px;border-radius:3px;
  background:var(--sql);box-shadow:0 0 12px var(--sql-hot)}
.badge{font-family:'JetBrains Mono',monospace;font-weight:700;font-size:11px;color:var(--sql);
  border:1px solid var(--line);border-radius:6px;padding:3px 6px;min-width:26px;text-align:center;
  background:var(--inset)}
.cmd.active .badge{border-color:var(--sql);color:#0d2b1e;background:var(--sql-hot)}
/* the three statements that change data, marked apart from the seven that read */
.cmd.write .badge{color:var(--amber)}
.cmd.write.active .badge{border-color:var(--amber);background:var(--amber);color:#1A1A1D}
.cmd.write.active{border-color:var(--amber);background:linear-gradient(90deg,rgba(201,138,46,.14),transparent 70%)}
.cmd.write.active::before{background:var(--amber);box-shadow:0 0 12px var(--amber)}
.cmd-main{display:flex;flex-direction:column;gap:3px;min-width:0}
.cmd-code{font-family:'JetBrains Mono',monospace;font-weight:700;font-size:15px}
.cmd.active .cmd-code .kw{color:var(--sql)}
.cmd.write.active .cmd-code .kw{color:var(--amber)}
.cmd-code .arg{color:var(--ink-faint);font-weight:500;font-size:13px}
.cmd-desc{font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:var(--ink-faint)}

/* ---------- stage ---------- */
.stage{position:sticky;top:24px;background:var(--panel);border:1px solid var(--line);
  border-radius:var(--radius);overflow:hidden}
.stage-inner{padding:16px;display:flex;flex-direction:column;gap:14px}

/* a table, source or result — the signature element */
.tbl-zone{border:1px solid var(--line);border-radius:10px;background:var(--inset);overflow:hidden}
.tbl-h{display:flex;align-items:center;justify-content:space-between;gap:10px;
  padding:8px 12px;border-bottom:1px solid var(--line-soft);
  font-family:'JetBrains Mono',monospace;font-size:9px;letter-spacing:.16em;
  text-transform:uppercase;color:var(--ink-faint)}
.tbl-h .t-name{color:var(--ink-dim);font-weight:700}
.tbl-scroll{overflow-x:auto}
table.tbl{border-collapse:collapse;width:100%;font-family:'JetBrains Mono',monospace;font-size:13px}
table.tbl th{text-align:left;font-weight:700;font-size:10px;letter-spacing:.12em;text-transform:uppercase;
  color:var(--ink-faint);padding:8px 12px;border-bottom:1px solid var(--line);white-space:nowrap}
table.tbl td{padding:7px 12px;color:var(--ink);white-space:nowrap;
  border-bottom:1px solid var(--line-soft)}
table.tbl tr:last-child td{border-bottom:none}
table.tbl .num{text-align:right}
/* a column the statement did not ask for */
table.tbl th.dim,table.tbl td.dim{color:var(--ink-faint);opacity:.45}

/* ---------- row states — the whole point of the visual ---------- */
/* A leaving row is positioned absolutely so it can fade where it stands. Its
   offsets are measured from the tbody, so the tbody has to be what they
   resolve against — without this they would resolve against the sticky stage
   and the row would jump before it faded. */
table.tbl tbody{position:relative}
/* Rows arrive neutral and only then take their state, so a filter is seen
   running down the table rather than having already run. */
table.tbl tbody tr{opacity:0}
table.tbl tbody tr.in{opacity:1}
/* Entrance is an animation, not a transition, so that it cannot fight the
   inline transform a FLIP move needs. It is removed once it has played. */
table.tbl tbody tr.enter{animation:rowIn .32s ease both}
@keyframes rowIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
/* INSERT gets a more deliberate arrival than a generic row entrance: it drops
   in from above and settles, so a new row reads as being appended to the table
   rather than simply appearing already-there. */
table.tbl tbody tr.inserting{animation:rowInsert .5s cubic-bezier(.34,1.56,.64,1) both}
@keyframes rowInsert{
  0%{opacity:0;transform:translateY(-22px)}
  60%{opacity:1;transform:translateY(3px)}
  100%{opacity:1;transform:none}}
/* a row gliding to a new position after the rows above it left */
table.tbl tbody tr.moving{transition:transform .45s cubic-bezier(.5,0,.2,1)}
/* A row on its way out. It is lifted out of layout flow before this applies,
   so it fades in place while the survivors glide over it — one motion, not a
   fade followed by a sort. */
table.tbl tbody tr.leaving{opacity:0;z-index:0;
  transition:opacity .3s ease}
table.tbl td{position:relative;
  transition:box-shadow .3s ease,background .3s ease,opacity .3s ease}

/* The strike is a drawn line rather than text-decoration, which cannot be
   animated — this one sweeps across the row, column by column. */
table.tbl td::after{content:"";position:absolute;left:0;right:0;top:50%;height:1px;
  background:var(--ink-faint);transform:scaleX(0);transform-origin:left;
  transition:transform .3s ease}
table.tbl td:nth-child(2)::after{transition-delay:.07s}
table.tbl td:nth-child(3)::after{transition-delay:.14s}
table.tbl td:nth-child(4)::after{transition-delay:.21s}

tr.kept td{box-shadow:inset 2px 0 0 var(--sql)}
tr.dropped td{opacity:.3}
tr.dropped td::after{transform:scaleX(1)}
tr.added td{box-shadow:inset 2px 0 0 var(--sql);background:var(--sql-soft)}
tr.changed td{box-shadow:inset 2px 0 0 var(--amber);background:rgba(201,138,46,.12)}
/* UPDATE plays in two beats. First the rows the WHERE matched light up neutral —
   "these were selected" — with no value change yet. Then they shift to amber and
   the new value slides in. This is that first, pre-change beat. */
tr.selected td{box-shadow:inset 2px 0 0 var(--ink-dim);background:rgba(255,255,255,.05)}
tr.selected td,tr.changed td{transition:box-shadow .35s ease,background .35s ease,opacity .3s ease}
tr.removed td{opacity:.34;box-shadow:inset 2px 0 0 var(--red)}
tr.removed td::after{background:var(--red);transform:scaleX(1)}

td .was{color:var(--ink-faint);text-decoration:line-through;margin-right:7px}
td .now{color:var(--amber);font-weight:700;display:inline-block}
/* the replacement value lands after the row has flagged itself amber */
tr.changed .now{animation:valueIn .38s ease both .34s}
@keyframes valueIn{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:none}}

/* a rule drawn across the table — the LIMIT cut, and the GROUP BY blocks */
tr.cut td{padding:0;border:none;background:transparent}
.cut-bar{display:flex;align-items:center;gap:9px;padding:4px 12px;
  font-family:'JetBrains Mono',monospace;font-size:9px;letter-spacing:.16em;
  text-transform:uppercase;color:var(--sql);
  transform:scaleX(0);transform-origin:left;transition:transform .35s ease .1s}
.cut-bar::before,.cut-bar::after{content:"";height:1px;background:var(--sql);flex:1;opacity:.45}
tr.cut.in .cut-bar{transform:scaleX(1)}

/* the six rows folding away as GROUP BY collapses them into three */
table.tbl.folding tbody tr,
table.tbl.folding tbody tr.in{opacity:.18;transform:translateY(7px);
  transition:opacity .22s ease,transform .22s ease}

/* the column ORDER BY sorted on */
table.tbl th.sorted{color:var(--sql)}

.caption{font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--ink-dim);
  padding:8px 12px;border-top:1px solid var(--line-soft);background:var(--panel-2)}
.caption b{color:var(--sql)}
.caption.warn b{color:var(--amber)}
.caption.danger b{color:var(--red)}

/* legend for the row states */
.legend{display:flex;gap:14px;flex-wrap:wrap;font-family:'JetBrains Mono',monospace;
  font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:var(--ink-faint)}
.legend span{display:flex;align-items:center;gap:6px}
.legend i{width:9px;height:9px;border-radius:3px;display:inline-block;font-style:normal}
.legend i.k{background:var(--sql)}
.legend i.d{background:var(--ink-faint)}
.legend i.c{background:var(--amber)}
.legend i.r{background:var(--red)}

/* explanation */
.explain{border-top:1px solid var(--line);padding:16px;background:var(--panel-lift)}
.explain h3{font-family:'JetBrains Mono',monospace;font-size:13px;letter-spacing:.08em;
  color:var(--sql);text-transform:uppercase;margin-bottom:6px}
.explain.write h3{color:var(--amber)}
.explain p{font-size:14px;color:var(--ink)}

/* ---------- footer ---------- */
footer{margin-top:26px;border-top:1px solid var(--line);padding-top:16px;display:flex;
  justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.foot-flow{font-family:'JetBrains Mono',monospace;font-size:12px;letter-spacing:.1em;color:var(--ink-dim)}
.foot-flow b{color:var(--sql)}
.counter{font-family:'JetBrains Mono',monospace;font-size:13px;color:var(--sql);
  border:1px solid var(--line);border-radius:8px;padding:6px 12px}
.tagline{font-family:'JetBrains Mono',monospace;font-weight:700;color:var(--ink);
  font-size:clamp(14px,3vw,18px);margin-top:14px}

</style>
@endverbatim

<div class="wrap">

  <div class="eyebrow"><span>&gt;_ coding chops</span><span class="right">{{ $guide['eyebrow'] }}</span></div>

  <div class="masthead">
    <div class="glyph">
      <img src="{{ asset($guide['logo']) }}" alt="" />
    </div>
    <div>
      <h1>10 <span class="accent">SQL</span> Statements</h1>
      <div class="sub">{{ $guide['subtitle'] }}</div>
    </div>
  </div>

  <div class="rule"></div>

  <div class="stmt-card">
    <div class="stmt-head">
      <span class="s-label"><span class="s-dot"></span><span id="stmtLabel">statement</span></span>
      <span class="s-label" id="stmtHint"></span>
    </div>
    <div class="stmt-body" id="stmtBody"></div>
    <div class="exec" id="exec">
      <span class="e-label">runs in this order</span>
      <span id="execPills"></span>
    </div>
  </div>

  <div class="grid">
    <div class="list" id="list" role="tablist" aria-label="SQL statements"></div>

    <div class="stage">
      <div class="stage-inner">
        <div id="sourceWrap"></div>
        <div class="tbl-zone">
          <div class="tbl-h">
            <span class="t-name" id="resultName">result</span>
            <span id="resultShape"></span>
          </div>
          <div class="tbl-scroll"><table class="tbl" id="resultTable"></table></div>
          <div class="caption" id="resultCaption"></div>
        </div>
        <div class="legend">
          <span><i class="k"></i>kept</span>
          <span><i class="d"></i>filtered out</span>
          <span><i class="c"></i>changed</span>
          <span><i class="r"></i>removed</span>
        </div>
      </div>
      <div class="explain" id="explain">
        <h3 id="exTitle"></h3>
        <p id="exBody"></p>
      </div>
    </div>
  </div>

  <footer>
    <div class="foot-flow">select <b>&rsaquo;</b> filter <b>&rsaquo;</b> sort <b>&rsaquo;</b> join <b>&rsaquo;</b> group <b>&rsaquo;</b> write</div>
    <div class="counter" id="counter">01 / 10</div>
  </footer>
  <div class="tagline">ONE DATASET. TEN STATEMENTS. EVERY ANSWER.</div>

</div>

@verbatim
<script>
/* ============================================================
   SQL, taught against one small dataset.

   Every step renders three things: the statement as it stands, where the
   engine runs the new clause, and the rows that survive it. Nothing here
   executes SQL — each step declares the result it is teaching, which keeps
   the guide honest about what it is (a diagram, not a database).
   ============================================================ */
(function(){

/* ---------- the dataset ---------- */
const CUSTOMERS=[
  {id:1,name:"Ada",    city:"Manila", spend:420},
  {id:2,name:"Linus",  city:"Cebu",   spend:180},
  {id:3,name:"Grace",  city:"Manila", spend:960},
  {id:4,name:"Alan",   city:"Davao",  spend:75},
  {id:5,name:"Edsger", city:"Cebu",   spend:610},
  {id:6,name:"Barbara",city:"Manila", spend:240}
];

const ORDERS=[
  {id:101,customer_id:1,item:"Keyboard",total:120},
  {id:102,customer_id:3,item:"Monitor", total:340},
  {id:103,customer_id:1,item:"Mouse",   total:45},
  {id:104,customer_id:5,item:"Desk",    total:260},
  {id:105,customer_id:3,item:"Lamp",    total:60}
];

const CUST_COLS=[
  {k:"id",label:"id",num:true},
  {k:"name",label:"name"},
  {k:"city",label:"city"},
  {k:"spend",label:"spend",num:true}
];

/* rows(list, stateFn) — wraps plain records as renderable rows. */
function rows(list, stateFn){
  return list.map(r=>({c:r, state: stateFn ? stateFn(r) : ""}));
}

/* ---------- timing ---------- */
/* Steps are sequences, and a step can be abandoned halfway through — every
   delayed piece of work carries the token of the step that scheduled it and
   drops out if the reader has moved on. */
let seq = 0;

function after(ms, fn, tok){
  window.setTimeout(()=>{ if(tok===seq) fn(); }, ms);
}

/* ---------- execution order ---------- */
/* Written order and run order are different, which is the single most useful
   thing to know about SELECT. The strip below is the run order. */
const EXEC=["FROM","WHERE","GROUP BY","HAVING","SELECT","ORDER BY","LIMIT"];

/* ---------- steps ---------- */
const STEPS=[
{ n:"01", kw:"SELECT", arg:"… FROM", desc:"Read a table", scene:"a",
  label:"statement a", hint:"pick the columns",
  sql:[["SELECT","name, city, spend","current"],["FROM","customers","current"],
       ["WHERE","…","ghost"],["ORDER BY","…","ghost"],["LIMIT","…","ghost"]],
  exec:"SELECT",
  title:"SELECT chooses columns, FROM chooses the table",
  body:"SELECT is a vertical cut: it decides which columns come back, never which rows. Every row is still here — id is simply not on the list, so it is greyed out rather than gone.",
  view:()=>({
    name:"customers",
    keyBy:"id",
    cols:CUST_COLS.map(c=>c.k==="id"?{...c,dim:true}:c),
    rows:rows(CUSTOMERS),
    shape:"6 rows × 3 columns",
    caption:"<b>6 rows</b> returned — id was not selected"
  })},

{ n:"02", kw:"WHERE", arg:"city = 'Manila'", desc:"Filter rows", scene:"a",
  label:"statement a", hint:"cut rows, not columns",
  sql:[["SELECT","name, city, spend","done"],["FROM","customers","done"],
       ["WHERE","city = <span class='lit'>'Manila'</span>","current"],
       ["ORDER BY","…","ghost"],["LIMIT","…","ghost"]],
  exec:"WHERE",
  title:"WHERE is the horizontal cut",
  body:"Each row is tested on its own. Pass and it stays, fail and it never reaches SELECT — which is why WHERE runs before SELECT even though you write it after.",
  view:()=>({
    name:"customers",
    keyBy:"id",
    cols:CUST_COLS.map(c=>c.k==="id"?{...c,dim:true}:c),
    rows:rows(CUSTOMERS, r=>r.city==="Manila"?"kept":"dropped"),
    shape:"3 of 6 rows",
    caption:"<b>3 rows</b> passed the test, 3 were filtered out"
  })},

{ n:"03", kw:"ORDER BY", arg:"spend DESC", desc:"Sort the result", scene:"a",
  label:"statement a", hint:"arrange what survived",
  sql:[["SELECT","name, city, spend","done"],["FROM","customers","done"],
       ["WHERE","city = <span class='lit'>'Manila'</span>","done"],
       ["ORDER BY","spend <span class='lit'>DESC</span>","current"],["LIMIT","…","ghost"]],
  exec:"ORDER BY",
  title:"Sorting happens last, on the rows that survived",
  body:"Without ORDER BY a database is free to hand rows back in any order it likes — including a different order next time. If the sequence matters, say so.",
  view:()=>({
    name:"result",
    keyBy:"id",
    cols:[{...CUST_COLS[0],dim:true},CUST_COLS[1],CUST_COLS[2],{...CUST_COLS[3],sorted:"desc"}],
    rows:rows([CUSTOMERS[2],CUSTOMERS[0],CUSTOMERS[5]], ()=>"kept"),
    shape:"3 rows, sorted",
    caption:"<b>3 rows</b> — highest spend first"
  })},

{ n:"04", kw:"LIMIT", arg:"2", desc:"Take the top N", scene:"a",
  label:"statement a", hint:"the last thing to run",
  sql:[["SELECT","name, city, spend","done"],["FROM","customers","done"],
       ["WHERE","city = <span class='lit'>'Manila'</span>","done"],
       ["ORDER BY","spend <span class='lit'>DESC</span>","done"],
       ["LIMIT","<span class='lit'>2</span>","current"]],
  exec:"LIMIT",
  title:"LIMIT slices the sorted list",
  body:"LIMIT without ORDER BY gives you two arbitrary rows, not the top two. The pair only means “biggest spenders” because the sort ran first.",
  view:()=>({
    name:"result",
    keyBy:"id",
    cols:[{...CUST_COLS[0],dim:true},CUST_COLS[1],CUST_COLS[2],{...CUST_COLS[3],sorted:"desc"}],
    rows:[{c:CUSTOMERS[2],state:"kept"},{c:CUSTOMERS[0],state:"kept"},
          {divider:"limit 2"},
          {c:CUSTOMERS[5],state:"dropped"}],
    shape:"2 rows",
    caption:"<b>2 rows</b> returned — the third was cut by the limit"
  })},

{ n:"05", kw:"JOIN", arg:"orders ON …", desc:"Bring in a second table", scene:"b",
  label:"statement b", hint:"a new statement",
  sql:[["SELECT","c.name, o.item, o.total","done"],["FROM","customers c","current"],
       ["JOIN","orders o <span class='cmt'>ON o.customer_id = c.id</span>","current"]],
  exec:"FROM",
  title:"A join happens at FROM, before anything is filtered",
  body:"The engine builds the combined table first, then WHERE and SELECT work on that. An INNER JOIN keeps only rows that matched — Linus, Alan and Barbara have no orders, so they disappear entirely.",
  view:()=>({
    name:"customers ⋈ orders",
    cols:[{k:"name",label:"c.name"},{k:"item",label:"o.item"},{k:"total",label:"o.total",num:true}],
    rows:[
      ...rows([
        {name:"Ada",   item:"Keyboard",total:120},
        {name:"Ada",   item:"Mouse",   total:45},
        {name:"Grace", item:"Monitor", total:340},
        {name:"Grace", item:"Lamp",    total:60},
        {name:"Edsger",item:"Desk",    total:260}
      ], ()=>"kept"),
      // shown falling out, because rows vanishing is the surprising part of
      // an inner join and a result set alone never shows you what left
      ...rows([
        {name:"Linus",  item:"—",total:"—"},
        {name:"Alan",   item:"—",total:"—"},
        {name:"Barbara",item:"—",total:"—"}
      ], ()=>"dropped")
    ],
    shape:"5 rows",
    caption:"<b>5 rows</b> — one per matching order; 3 customers matched nothing and dropped out",
    source:{
      name:"orders",
      cols:[{k:"id",label:"id",num:true},{k:"customer_id",label:"customer_id",num:true},
            {k:"item",label:"item"},{k:"total",label:"total",num:true}],
      rows:rows(ORDERS),
      shape:"5 rows"
    }
  })},

{ n:"06", kw:"GROUP BY", arg:"city", desc:"Collapse into buckets", scene:"c",
  label:"statement c", hint:"many rows become one",
  sql:[["SELECT","city, <span class='fn'>COUNT(*)</span>, <span class='fn'>SUM(spend)</span>","done"],
       ["FROM","customers","done"],["GROUP BY","city","current"],
       ["HAVING","…","ghost"]],
  exec:"GROUP BY",
  title:"GROUP BY turns rows into groups",
  body:"Six customers become three cities. Once you group, every column in SELECT must either be the thing you grouped by or an aggregate over the group — there is no single “name” for a bucket of three people.",
  /* Shown before the result: the same six rows, sorted into their buckets.
     Grouping is the hardest idea in this guide and a finished three-row
     table hides the step that matters. */
  pre:()=>({
    name:"customers",
    keyBy:"id",
    cols:[CUST_COLS[1],CUST_COLS[2],CUST_COLS[3]],
    rows:[
      {divider:"manila"},
      {c:CUSTOMERS[0],state:"kept"},{c:CUSTOMERS[2],state:"kept"},{c:CUSTOMERS[5],state:"kept"},
      {divider:"cebu"},
      {c:CUSTOMERS[1],state:"kept"},{c:CUSTOMERS[4],state:"kept"},
      {divider:"davao"},
      {c:CUSTOMERS[3],state:"kept"}
    ],
    shape:"6 rows in 3 buckets",
    caption:"rows sorted into buckets — each bucket is about to become one row"
  }),
  view:()=>({
    name:"result",
    keyBy:"city",
    cols:[{k:"city",label:"city"},{k:"customers",label:"count(*)",num:true},
          {k:"total",label:"sum(spend)",num:true}],
    rows:rows([
      {city:"Manila",customers:3,total:1620},
      {city:"Cebu",  customers:2,total:790},
      {city:"Davao", customers:1,total:75}
    ], ()=>"kept"),
    shape:"3 groups",
    caption:"<b>6 rows</b> collapsed into <b>3 groups</b>"
  })},

{ n:"07", kw:"HAVING", arg:"SUM(spend) > 500", desc:"Filter the buckets", scene:"c",
  label:"statement c", hint:"where, but for groups",
  sql:[["SELECT","city, <span class='fn'>COUNT(*)</span>, <span class='fn'>SUM(spend)</span>","done"],
       ["FROM","customers","done"],["GROUP BY","city","done"],
       ["HAVING","<span class='fn'>SUM(spend)</span> &gt; <span class='lit'>500</span>","current"]],
  exec:"HAVING",
  title:"WHERE filters rows, HAVING filters groups",
  body:"This is the distinction people trip on. WHERE runs before grouping, so it cannot see a SUM — the total does not exist yet. HAVING runs after, which is the only place a condition on an aggregate can live.",
  view:()=>({
    name:"result",
    keyBy:"city",
    cols:[{k:"city",label:"city"},{k:"customers",label:"count(*)",num:true},
          {k:"total",label:"sum(spend)",num:true}],
    rows:[
      {c:{city:"Manila",customers:3,total:1620},state:"kept"},
      {c:{city:"Cebu",  customers:2,total:790}, state:"kept"},
      {c:{city:"Davao", customers:1,total:75},  state:"dropped"}
    ],
    shape:"2 of 3 groups",
    caption:"<b>2 groups</b> cleared the threshold"
  })},

{ n:"08", kw:"INSERT", arg:"INTO customers", desc:"Add a row", write:true, scene:"d",
  label:"statement d", hint:"changes the table",
  sql:[["INSERT INTO","customers <span class='cmt'>(name, city, spend)</span>","current"],
       ["VALUES","(<span class='lit'>'Tim'</span>, <span class='lit'>'Davao'</span>, <span class='lit'>0</span>)","current"]],
  exec:null,
  title:"INSERT adds rows and returns none",
  body:"A write statement answers with a count, not a result set. Columns you leave out take their default — id is generated, so it is not in the list.",
  view:()=>({
    name:"customers",
    keyBy:"id",
    cols:CUST_COLS,
    rows:[...rows(CUSTOMERS), {c:{id:7,name:"Tim",city:"Davao",spend:0},state:"added"}],
    shape:"7 rows",
    caption:"<b>1 row</b> added — the table now holds 7",
    captionTone:"warn"
  })},

{ n:"09", kw:"UPDATE", arg:"SET … WHERE", desc:"Change rows in place", write:true, scene:"d",
  label:"statement e", hint:"the WHERE is the whole safety net",
  sql:[["UPDATE","customers","current"],
       ["SET","spend = spend + <span class='lit'>100</span>","current"],
       ["WHERE","city = <span class='lit'>'Davao'</span>","current"]],
  exec:null,
  title:"UPDATE rewrites the rows WHERE matches",
  body:"Same WHERE, same meaning — but now it decides what gets overwritten rather than what gets returned. Run this without the WHERE and every customer in the table gets the raise.",
  view:()=>({
    name:"customers",
    keyBy:"id",
    cols:CUST_COLS,
    rows:[
      {c:CUSTOMERS[0],state:""},{c:CUSTOMERS[1],state:""},{c:CUSTOMERS[2],state:""},
      {c:{id:4,name:"Alan",city:"Davao",spend:175,_was:{spend:75}},state:"changed"},
      {c:CUSTOMERS[4],state:""},{c:CUSTOMERS[5],state:""},
      {c:{id:7,name:"Tim",city:"Davao",spend:100,_was:{spend:0}},state:"changed"}
    ],
    shape:"7 rows",
    caption:"<b>2 rows</b> changed — both of the Davao customers",
    captionTone:"warn"
  })},

{ n:"10", kw:"DELETE", arg:"FROM … WHERE", desc:"Remove rows", write:true, scene:"d",
  label:"statement f", hint:"no undo",
  sql:[["DELETE FROM","customers","current"],
       ["WHERE","spend &lt; <span class='lit'>200</span>","current"]],
  exec:null,
  title:"DELETE takes rows out for good",
  body:"The rows below are struck through, not hidden — after this runs they are gone, and no ORDER BY or LIMIT will bring them back. DELETE with no WHERE empties the table, which is the most expensive typo in SQL.",
  view:()=>({
    name:"customers",
    keyBy:"id",
    cols:CUST_COLS,
    rows:[
      {c:CUSTOMERS[0],state:""},
      {c:CUSTOMERS[1],state:"removed"},
      {c:CUSTOMERS[2],state:""},
      {c:{id:4,name:"Alan",city:"Davao",spend:175},state:"removed"},
      {c:CUSTOMERS[4],state:""},{c:CUSTOMERS[5],state:""},
      {c:{id:7,name:"Tim",city:"Davao",spend:100},state:"removed"}
    ],
    shape:"4 rows remain",
    caption:"<b>3 rows</b> removed — 4 left in the table",
    captionTone:"danger"
  })}
];

/* ---------- rendering ---------- */
const $=id=>document.getElementById(id);

/* The clause this step introduces wipes in; the ones already applied are
   simply there, because they were written on an earlier step. */
function renderStatement(step){
  $("stmtLabel").textContent=step.label;
  $("stmtHint").textContent=step.hint||"";

  const lastCurrent=step.sql.map(l=>l[2]).lastIndexOf("current");
  let ci=0;

  $("stmtBody").innerHTML=step.sql.map(([kw,body,state],i)=>{
    let cls=state, style="";
    if(state==="current"){
      cls+=" typing"+(i===lastCurrent?" tip":"");
      style=` style="transition-delay:${ci*230}ms"`;
      ci++;
    }
    return `<div class="q-line ${cls}">`
      +`<span class="q-kw">${kw}</span><span class="q-body"${style}>${body}</span></div>`;
  }).join("");

  // Two frames: one for the browser to accept the clipped starting state,
  // one for it to notice the change and transition rather than jump.
  requestAnimationFrame(()=>requestAnimationFrame(()=>{
    $("stmtBody").querySelectorAll(".q-line.typing")
      .forEach(el=>el.classList.remove("typing"));
  }));
}

/* The strip lights left to right, which is the engine walking the clauses. */
function renderExec(step, tok){
  const exec=$("exec");
  if(!step.exec){
    exec.classList.add("na");
    $("execPills").innerHTML=`<span class="e-note">not a query — this statement writes to the table</span>`;
    return;
  }
  exec.classList.remove("na");

  const at=EXEC.indexOf(step.exec);
  $("execPills").innerHTML=EXEC.map(name=>`<span class="e-pill">${name}</span>`)
    .join(`<span class="e-arrow">›</span>`);

  $("execPills").querySelectorAll(".e-pill").forEach((pill,i)=>{
    if(i<at)  after(80+i*70, ()=>pill.classList.add("done"), tok);
    if(i===at) after(140+at*70, ()=>pill.classList.add("on"), tok);
  });
}

/* A cell is built as its parts so a chained step can compare and replace the
   contents of one <td> without rebuilding the row around it. */
function cellParts(row,col){
  const was=row._was&&row._was[col.k]!==undefined;
  const v=row[col.k]===undefined?"":row[col.k];
  return {
    cls:`${col.num?"num":""} ${col.dim?"dim":""}`.trim(),
    inner: was
      ? `<span class="was">${row._was[col.k]}</span><span class="now">${v}</span>`
      : String(v)
  };
}
const cellHtml=(row,col)=>{ const p=cellParts(row,col);
  return `<td class="${p.cls}">${p.inner}</td>`; };

/* Rows are identified by a value, not a position, so the same customer stays
   the same element as the statement grows around it. */
function rowKey(spec,r,i){
  if(r.divider) return "div:"+r.divider;
  const kb=spec.keyBy;
  return (kb && r.c[kb]!==undefined) ? kb+":"+r.c[kb] : "i:"+i;
}

function headHtml(spec){
  return `<tr>${spec.cols.map(c=>
    `<th class="${c.num?"num":""} ${c.dim?"dim":""} ${c.sorted?"sorted":""}">`
    +`${c.label}${c.sorted?" ▼":""}</th>`).join("")}</tr>`;
}

function rowHtml(spec,r,i){
  const key=rowKey(spec,r,i);
  return r.divider
    ? `<tr class="cut" data-key="${key}" data-state=""><td colspan="${spec.cols.length}">`
      +`<div class="cut-bar"><span>${r.divider}</span></div></td></tr>`
    : `<tr data-key="${key}" data-state="${r.state||""}">`
      +`${spec.cols.map(c=>cellHtml(r.c,c)).join("")}</tr>`;
}

function renderTable(spec){
  return `<thead>${headHtml(spec)}</thead>`
    +`<tbody>${spec.rows.map((r,i)=>rowHtml(spec,r,i)).join("")}</tbody>`;
}

const STATES=["kept","dropped","added","changed","removed","selected"];

/* Reconciles towards a state rather than replaying a script, which is what
   makes the backward move work: stepping back to 01 simply targets "no
   state", and the highlight and strike transition away on their own. */
function setRowState(tr,state){
  STATES.forEach(s=>{ if(s!==state) tr.classList.remove(s); });
  if(state) tr.classList.add(state);
  tr.setAttribute("data-state",state||"");
}

function enterRow(tr, delay, tok, insert){
  after(delay, ()=>{
    if(insert){
      tr.classList.add("in","inserting");
      after(520, ()=>tr.classList.remove("inserting"), tok);
    }else{
      tr.classList.add("in","enter");
      after(340, ()=>tr.classList.remove("enter"), tok);
    }
  }, tok);
}

/* ============================================================
   Progressive display.

   Consecutive steps that show the same table share a scene. Moving inside a
   scene animates only the delta — a highlight arriving, rows leaving, the
   sort closing ranks — instead of rebuilding. Crossing scenes falls back to
   a full render (the normal reset). Works forward and backward.

   rowReg holds the live <tr> for each row currently on screen, so a later
   step can mutate just what changed.
   ============================================================ */
const rowReg=new Map();     // row key → <tr>, valid while one scene is shown
let sceneOn=null;

function tableParts(){
  const table=$("resultTable");
  return {table, head:table.querySelector("thead"), body:table.querySelector("tbody")};
}

function fullRender(spec, tok){
  const table=$("resultTable");
  table.className="tbl";
  table.innerHTML=renderTable(spec);

  rowReg.clear();
  const trs=[...table.querySelectorAll("tbody tr")];
  // The existing rows enter first; a freshly INSERTed row is held back and
  // slides in afterwards, so the eye sees the table settle, then the new row
  // arrive — the point of an INSERT.
  const existingCount=trs.filter(tr=>tr.getAttribute("data-state")!=="added").length;
  trs.forEach((tr,i)=>{
    rowReg.set(tr.getAttribute("data-key"), tr);
    const state=tr.getAttribute("data-state");
    if(state==="added"){
      const d=existingCount*55 + 260;         // after the others have settled
      enterRow(tr, d, tok, true);             // pronounced insert entrance
      after(d+120, ()=>tr.classList.add(state), tok);
    }else if(state==="changed"){
      // Replay the UPDATE two-beat even on a full render (e.g. re-clicking 09):
      // enter showing the OLD value in neutral grey (selected), then swap in the
      // was→now markup and flip to amber. Without this, a rebuild bakes the final
      // amber state in immediately and the animation never plays again.
      tr.querySelectorAll("td").forEach(td=>{
        const now=td.querySelector(".now"), was=td.querySelector(".was");
        if(now && was){ td.dataset.finalHtml=td.innerHTML; td.innerHTML=was.textContent; }
      });
      enterRow(tr, i*55, tok);
      const base=230+i*70;
      after(base, ()=>tr.classList.add("selected"), tok);
      after(base+520, ()=>{
        tr.classList.remove("selected");
        tr.querySelectorAll("td").forEach(td=>{
          if(td.dataset.finalHtml!==undefined){ td.innerHTML=td.dataset.finalHtml; delete td.dataset.finalHtml; }
        });
        tr.classList.add("changed");
        tr.setAttribute("data-state","changed");
      }, tok);
    }else{
      enterRow(tr, i*55, tok);
      if(state) after(230+i*70, ()=>tr.classList.add(state), tok);
    }
  });
}

function chainRender(spec, tok){
  const {head, body}=tableParts();
  head.innerHTML=headHtml(spec);

  const targets=spec.rows.map((r,i)=>({key:rowKey(spec,r,i), r, i}));
  const wanted=new Set(targets.map(t=>t.key));

  // FIRST — snapshot every survivor's current position BEFORE anything moves,
  // so the reorder measures from where the rows actually are on screen.
  const first=new Map();
  rowReg.forEach((tr,key)=>{ if(wanted.has(key)) first.set(key, tr.getBoundingClientRect()); });

  // Rows the new result no longer contains. We freeze each at its current
  // geometry and pull it out of layout flow, so it can fade in place WHILE the
  // survivors glide over it — the fade and the sort are one motion, not two
  // steps separated by a wait.
  const leaving=[];
  rowReg.forEach((tr,key)=>{
    if(!wanted.has(key)){
      const r=tr.getBoundingClientRect(), pr=body.getBoundingClientRect();
      tr.style.position="absolute";
      tr.style.top=(r.top-pr.top)+"px";
      tr.style.left="0"; tr.style.right="0"; tr.style.width="100%";
      tr.classList.add("leaving");
      leaving.push([key,tr]);
      rowReg.delete(key);                 // no longer a tracked survivor
      after(320, ()=>tr.remove(), tok);   // reclaim the node once faded
    }
  });

  // Update cell contents + state class on the rows that stay. State changes are
  // staggered top-to-bottom so a filter is SEEN running down the table (row by
  // row: keep, drop, keep…) rather than every row flipping in the same frame.
  // Rows whose state is unchanged are left alone — no needless lag or re-trigger.
  let si=0;
  targets.forEach(t=>{
    const tr=rowReg.get(t.key);
    if(!tr || t.r.divider) return;
    const next=t.r.state||"";
    const prev=tr.getAttribute("data-state")||"";

    // UPDATE plays in two beats. Beat one: the matched row is SELECTED (neutral
    // grey) and still shows its OLD value — the WHERE has found it, nothing is
    // rewritten yet. Beat two: it turns amber and the new value slides in. This
    // makes "matched, then modified" two visible moments instead of one flash.
    if(next==="changed"){
      const base = si*90; si++;
      // beat one — old value, grey selected (skip cell rewrite so the was→now
      // markup doesn't appear yet; the old number is already in the cell)
      after(base, ()=>setRowState(tr,"selected"), tok);
      // beat two — swap in was→now markup and flip to amber changed
      after(base + 520, ()=>{
        spec.cols.forEach((c,ci)=>{
          const td=tr.children[ci], p=cellParts(t.r.c,c);
          if(td && td.innerHTML!==p.inner) td.innerHTML=p.inner;
        });
        setRowState(tr,"changed");
      }, tok);
      return;
    }

    // Every other state: write cells now, apply state on the walk-down stagger.
    spec.cols.forEach((c,ci)=>{
      const td=tr.children[ci], p=cellParts(t.r.c,c);
      if(td && td.innerHTML!==p.inner) td.innerHTML=p.inner;
    });
    if(next===prev){ return; }              // nothing to animate for this row
    const delay = si*90;      // walk down the table
    si++;
    after(delay, ()=>setRowState(tr, next), tok);
  });

  // LAST — re-append survivors (and build any genuinely new rows) in the new
  // order. Appending a node already in the DOM moves it; because the leavers
  // are position:absolute they no longer occupy space, so survivors land at
  // their true final positions immediately.
  const fresh=[];
  targets.forEach(t=>{
    let tr=rowReg.get(t.key);
    if(!tr){
      const holder=document.createElement("tbody");
      holder.innerHTML=rowHtml(spec, t.r, t.i);
      tr=holder.children[0];
      rowReg.set(t.key, tr);
      fresh.push(tr);
    }
    body.appendChild(tr);
  });

  // INVERT + PLAY — offset each survivor back to where it was, then release
  // next frame so it eases to its sorted spot. Runs in the same frame as the
  // leavers' fade, so the sort reads as a single continuous motion.
  rowReg.forEach((tr,key)=>{
    const was=first.get(key);
    if(!was) return;
    const dy=was.top-tr.getBoundingClientRect().top;
    if(!dy) return;
    tr.classList.remove("moving");
    tr.style.transform=`translateY(${dy}px)`;
    requestAnimationFrame(()=>requestAnimationFrame(()=>{
      tr.classList.add("moving");
      tr.style.transform="";
    }));
  });

  fresh.forEach((tr,k)=>{
    const isAdded = tr.getAttribute("data-state")==="added";
    enterRow(tr, k*60, tok, isAdded);
    const state=tr.getAttribute("data-state");
    if(state) after((isAdded?320:200)+k*60, ()=>tr.classList.add(state), tok);
  });
}

function resultChrome(spec){
  $("resultName").textContent=spec.name;
  $("resultShape").textContent=spec.shape||"";
  const cap=$("resultCaption");
  cap.className="caption"+(spec.captionTone?" "+spec.captionTone:"");
  cap.innerHTML=spec.caption||"";
}

function paintResult(spec, tok, chained){
  resultChrome(spec);
  if(chained) chainRender(spec, tok); else fullRender(spec, tok);
}

function renderSource(spec, tok){
  const wrap=$("sourceWrap");
  if(!spec.source){ wrap.innerHTML=""; return; }
  const s=spec.source;
  wrap.innerHTML=
    `<div class="tbl-zone">
       <div class="tbl-h"><span class="t-name">${s.name}</span><span>${s.shape||""}</span></div>
       <div class="tbl-scroll"><table class="tbl">${renderTable(s)}</table></div>
     </div>`;
  wrap.querySelectorAll("tbody tr").forEach((tr,i)=>{
    enterRow(tr, i*55, tok);
    const state=tr.getAttribute("data-state");
    if(state) after(230+i*70, ()=>tr.classList.add(state), tok);
  });
}

function select(i){
  const tok=++seq;          // abandons anything the previous step scheduled
  const step=STEPS[i];
  const spec=step.view();
  // A chain render (animate only the delta) is right when MOVING to a different
  // step in the same scene. Re-clicking the step you're already on isn't a delta
  // — there's nothing to diff against — so it must be a full replay: the source
  // table re-enters too, and a scene's intro (the GROUP BY fold) plays again.
  const revisiting = i===current;
  const chained=!revisiting && !!step.scene && step.scene===sceneOn;

  document.querySelectorAll(".cmd").forEach((el,j)=>
    el.classList.toggle("active", j===i));

  // Leaving GROUP BY between the fold starting and finishing would otherwise
  // strand the table at the dimmed opacity the fold sets.
  $("resultTable").classList.remove("folding");

  renderStatement(step);
  renderExec(step, tok);
  renderSource(spec, tok);

  // The fold is how you arrive at a grouped table, so it plays on the way in.
  // Coming back from HAVING the table is already grouped and replaying it
  // would be the reset this whole mechanism exists to avoid.
  if(step.pre && !chained){
    paintResult(step.pre(), tok, false);
    after(1250, ()=>$("resultTable").classList.add("folding"), tok);
    after(1500, ()=>{ $("resultTable").classList.remove("folding");
                      paintResult(spec, tok, false); }, tok);
  } else {
    paintResult(spec, tok, chained);
  }

  sceneOn=step.scene||null;

  $("explain").classList.toggle("write", !!step.write);
  $("exTitle").textContent=step.title;
  $("exBody").textContent=step.body;
  $("counter").textContent=`${step.n} / ${String(STEPS.length).padStart(2,"0")}`;

  current=i;
}

let current=0;

STEPS.forEach((s,i)=>{
  const b=document.createElement("button");
  b.className="cmd"+(s.write?" write":"");
  b.type="button";
  b.setAttribute("role","tab");
  b.innerHTML=
    `<span class="badge">${s.n}</span>
     <span class="cmd-main">
       <span class="cmd-code"><span class="kw">${s.kw}</span> <span class="arg">${s.arg}</span></span>
       <span class="cmd-desc">${s.desc}</span>
     </span>`;
  b.addEventListener("click",()=>select(i));
  $("list").appendChild(b);
});

document.addEventListener("keydown",e=>{
  if(e.key==="ArrowDown"||e.key==="ArrowRight"){select((current+1)%STEPS.length);e.preventDefault();}
  if(e.key==="ArrowUp"||e.key==="ArrowLeft"){select((current-1+STEPS.length)%STEPS.length);e.preventDefault();}
});

select(0);

})();
</script>
@endverbatim
</div>
