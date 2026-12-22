{{-- Shared by the journey and the stage page. Scoped to .stack-vault because both share the app shell with the sidebar. --}}
@verbatim
<style>
.stack-vault{--art-line:#fff;--art-fill:#131217;--line:var(--color-border);--line-2:rgba(255,255,255,.2);--field:rgba(255,255,255,.03);--mute:var(--color-text-muted);
  --text:rgba(255,255,255,.8);--pink:#ec5c86;--grad:linear-gradient(90deg,var(--color-red-dim),var(--color-red));
  --mono:var(--font-mono);--disp:var(--font-display);font-size:12.5px}
.stack-vault *{min-width:0}
.stack-vault :focus-visible{outline:2px solid var(--color-red);outline-offset:2px}
.stack-vault button{cursor:pointer}

/* journey: each stage is a drawing with its text on the inner side */
.sv-trail{display:block;width:100%;overflow:visible;pointer-events:none;fill:none;stroke:rgba(255,255,255,.28);stroke-width:3;stroke-dasharray:2 12;stroke-linecap:round}
.sv-stage{display:flex;align-items:center;gap:44px}
.sv-stage.is-right{flex-direction:row-reverse;text-align:right}
.sv-art{flex:none;width:24%}
.sv-art svg{display:block;width:100%;height:auto;transition:transform .2s}
a.sv-art:hover svg{transform:translateY(-5px)}
/* journey drawings: one short move each, then a rest. the right-hand stages start half a loop later, so neighbours take turns.
   Only on the journey: the stage page is for working in. */
.sv-stage.is-right{--late:4s}
a.sv-art [class^=sv-m-]{animation:8s ease-in-out calc(var(--late,0s) + var(--i,0)*.2s) infinite}
a.sv-art .sv-m-pointer{animation-name:sv-pointer}
a.sv-art .sv-m-press{animation-name:sv-press}
a.sv-art .sv-m-card{animation-name:sv-card}
a.sv-art .sv-m-curve{animation-name:sv-curve}
a.sv-art .sv-m-brush{animation-name:sv-brush}
a.sv-art .sv-m-signal{animation-name:sv-signal}
a.sv-art .sv-m-track{animation-name:sv-track}
a.sv-art .sv-m-knob{animation-name:sv-knob}
a.sv-art .sv-m-gear{animation-name:sv-gear}
a.sv-art .sv-m-row{animation-name:sv-row}
a.sv-art .sv-m-look{animation-name:sv-look}
a.sv-art .sv-m-flame{animation-name:sv-flame}
a.sv-art .sv-m-blink{animation-name:sv-blink}
a.sv-art .sv-m-bell{animation-name:sv-bell}
a.sv-art .sv-m-ping{animation-name:sv-ping}
a.sv-art .sv-m-bulb{animation-name:sv-bulb}
a.sv-art .sv-m-task{animation-name:sv-task}
.sv-m-signal{opacity:0;stroke-dasharray:.3 2}
a.sv-art .sv-m-curve{stroke-dasharray:1 1}
@keyframes sv-pointer{0%,6%,38%,to{transform:none}18%,22%{transform:translate(44px,52px)}32%{transform:none}35%{transform:translate(5px,7px)}}
@keyframes sv-press{0%,32%,41%,to{opacity:1}35%{opacity:.55}}
@keyframes sv-card{0%,36%,62%,to{transform:none}46%,50%{transform:translateY(-26px)}}
@keyframes sv-curve{0%,6%{stroke-dashoffset:0;opacity:1}18%{stroke-dashoffset:-1;opacity:0}18.01%,20%{stroke-dashoffset:1;opacity:0}22%{opacity:1}42%,to{stroke-dashoffset:0;opacity:1}}
@keyframes sv-brush{0%,18%,50%,to{transform:none}26%{transform:rotate(-5deg)}35%{transform:rotate(4deg)}43%{transform:rotate(-1.5deg)}}
@keyframes sv-knob{0%,8%,30%,to{transform:none}16%,22%{transform:translateX(-56px)}}
@keyframes sv-track{0%,8%,30%,to{fill:var(--pink)}16%,22%{fill:var(--art-fill)}}
@keyframes sv-signal{0%,30%{stroke-dashoffset:.3;opacity:0}32%{opacity:1}50%{opacity:1}54%,to{stroke-dashoffset:-1;opacity:0}}
@keyframes sv-gear{0%,10%{transform:none}46%,to{transform:rotate(90deg)}}
@keyframes sv-row{0%,6%,50%,to{transform:none}16%,22%{transform:translateY(144px)}32%,36%{transform:translateY(-72px)}}
@keyframes sv-look{0%,10%,54%,to{transform:none}22%,26%{transform:translate(34px,-96px)}38%{transform:translate(56px,-30px)}}
@keyframes sv-flame{0%,34%,62%,to{transform:none}42%,52%{transform:scaleY(1.45)}}
@keyframes sv-blink{0%,12%,24%,36%,to{opacity:1}18%,30%{opacity:.2}}
@keyframes sv-bell{0%,38%,66%,to{transform:none}42%{transform:rotate(9deg)}47%{transform:rotate(-8deg)}52%{transform:rotate(5deg)}57%{transform:rotate(-3deg)}62%{transform:rotate(1.5deg)}}
@keyframes sv-bulb{0%,5%,21%,to{fill:var(--pink)}10%,17%{fill:var(--art-fill)}}
@keyframes sv-task{0%,5%,46%,to{transform:none;opacity:1}10%{transform:none;opacity:0}10.01%,19%{transform:translateX(-146px);opacity:0}24%,30%{transform:translateX(-146px);opacity:1}}
@keyframes sv-ping{0%,38%,54%,to{transform:none}44%{transform:scale(1.3)}}

.sv-no{font-size:11px;font-weight:600;letter-spacing:.25em;color:var(--color-red)}
.sv-copy h1,.sv-copy h2{margin-top:4px;font-family:var(--disp);font-size:26px;font-weight:700;letter-spacing:.01em;line-height:1.2;overflow-wrap:anywhere}
.sv-copy h2 a:hover{color:var(--pink)}
.sv-copy p{margin-top:6px;max-width:340px;font-size:13px;line-height:1.6;text-wrap:balance;color:var(--mute)}
.sv-stage.is-right p{margin-left:auto}
.sv-badges{display:flex;flex-wrap:wrap;align-items:center;gap:8px;max-width:340px;margin-top:14px}
.sv-badges li{padding:4px 11px;border:1px solid var(--line-2);border-radius:999px;background:var(--field);font-size:11.5px;font-weight:500;line-height:1.4;color:var(--text);overflow-wrap:anywhere}
.sv-badges .sv-logo{display:grid;place-items:center;width:40px;height:40px;padding:0;border-color:var(--line);border-radius:11px;transition:transform .15s,border-color .15s}
.sv-badges .sv-logo:hover{transform:translateY(-2px);border-color:var(--line-2)}
.sv-logo svg{width:24px;height:24px}
.sv-badges .sv-named{display:flex;align-items:center;gap:7px}
.sv-named svg{flex:none;width:14px;height:14px}
.sv-stage.is-right .sv-badges{justify-content:flex-end;margin-left:auto}
.sv-open{display:inline-block;margin-top:14px;font-size:12.5px;font-weight:600;color:var(--pink)}
.sv-open:hover{text-decoration:underline;text-underline-offset:3px}

/* Every drawing faces its text: rightwards on the left (and on the stage page), leftwards on the right.
   Flipping would also reverse ticks, code and columns, so .sv-keep turns those back.
   `scale` rather than `transform`, so the hover lift and the animations still apply. */
:is(.sv-head,.sv-stage.is-left) .sv-faces-left,.sv-stage.is-right .sv-art svg:not(.sv-faces-left){scale:-1 1}
:is(.sv-head,.sv-stage.is-left) .sv-faces-left .sv-keep,.sv-stage.is-right .sv-art svg:not(.sv-faces-left) .sv-keep{scale:-1 1;transform-box:fill-box;transform-origin:center}
.sv-back{display:inline-block;margin-bottom:22px;font-size:12px;font-weight:600;color:var(--mute)}
.sv-back:hover{color:#fff}
.sv-head{display:flex;align-items:center;gap:36px;margin-bottom:34px}
.sv-head .sv-art{width:170px}
.sv-head .sv-copy{flex:1}
.sv-head .sv-copy h1{font-size:28px}
.sv-head :is(p,.sv-badges){max-width:520px}
.sv-head .sv-btn{margin-top:16px}

/* playbooks: files on the left, the open one on the right */
.sv-desk{display:grid;grid-template-columns:230px minmax(0,1fr);gap:28px;align-items:start}
.sv-side{position:sticky;top:24px}
.sv-label{font-size:10px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--mute)}
.sv-tools{display:flex;gap:8px;margin:12px 0 14px}
.sv-tools>*{flex:1;text-align:center}
.sv-files{display:grid;gap:2px;max-height:52vh;overflow-y:auto}
.sv-files button{display:block;width:100%;padding:9px 12px;border-left:2px solid var(--line);text-align:left;font-size:12.5px;font-weight:500;color:var(--mute);overflow-wrap:anywhere;transition:color .15s,border-color .15s,background-color .15s}
.sv-files small{display:block;margin-top:2px;font-size:10.5px;font-weight:400;color:var(--mute)}
.sv-files button:hover{color:#fff}
.sv-files button[aria-current=true]{border-color:var(--color-red);background:var(--field);color:#fff;font-weight:600}
.sv-files{position:relative}
.sv-files.can-move button{user-select:none;-webkit-user-select:none;-webkit-touch-callout:none}
.sv-files.sorting,.sv-files.sorting *{cursor:grabbing}
.sv-files .moving button{background:rgba(255,255,255,.1);border-color:var(--color-red);color:#fff}
.sv-hint{margin-top:14px;font-size:11.5px;line-height:1.5;color:var(--mute)}
.sv-files:empty+.sv-hint{display:none}
.sv-up{cursor:pointer}
.sv-up input{position:absolute;opacity:0;width:1px;height:1px}
.sv-up:focus-within{outline:2px solid var(--color-red);outline-offset:2px}
.sv-drop{position:relative;display:block;padding:64px 20px;text-align:center;border:1.5px dashed var(--line-2);border-radius:12px;transition:border-color .15s,background .15s}
.sv-drop:hover,.over .sv-drop{border-color:var(--color-red);background:var(--field)}
.sv-drop b{display:block;font-family:var(--disp);font-size:17px;font-weight:700}
.sv-drop span{display:block;margin-top:5px;color:var(--mute)}
.sv-doc{overflow:hidden;transition:border-color .15s}
.over .sv-doc{border-color:var(--color-red)}
.sv-bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:12px 14px 12px 20px;border-bottom:1px solid var(--line)}
.sv-bar>span{margin-right:auto;font-weight:600;overflow-wrap:anywhere}
.sv-bar>span small{display:block;margin-top:2px;font-size:11px;font-weight:400;color:var(--mute)}
.sv-seg{display:flex;border:1px solid var(--line);border-radius:7px;overflow:hidden}
.sv-seg button{padding:6px 12px;font-size:11.5px;font-weight:600;color:var(--mute)}
.sv-seg button[aria-pressed=true]{background:rgba(255,255,255,.07);color:#fff}
.sv-raw{padding:16px 20px;overflow-x:auto;font:12px/1.7 var(--mono);color:var(--text);white-space:pre}
.sv-none{padding:40px 20px;text-align:center;color:var(--mute)}
.sv-steps{display:flex;justify-content:space-between;gap:16px;margin-top:44px;padding-top:20px;border-top:1px solid var(--line)}
.sv-steps a{font-family:var(--disp);font-size:16px;font-weight:700}
.sv-steps a:hover{color:var(--pink)}
.sv-steps small{display:block;margin-bottom:3px;font-family:var(--font-sans);font-size:11px;font-weight:400;color:var(--mute)}
.sv-steps .nx{margin-left:auto;text-align:right}

/* controls and forms */
.sv-btn{padding:7px 15px;border-radius:7px;border:1px solid var(--line);font-size:11.5px;font-weight:600;color:var(--mute);white-space:nowrap;transition:color .15s,border-color .15s}
.sv-btn:hover{color:#fff;border-color:var(--line-2)}
.sv-btn.danger:hover{color:var(--pink);border-color:rgba(195,7,63,.6)}
.sv-btn.primary{border-color:transparent;background:var(--grad);color:#fff}
.sv-icons{display:flex;gap:6px}
.sv-ico{display:inline-grid;place-items:center;width:32px;height:32px;padding:0}
.sv-btn:disabled{opacity:.5;cursor:default}
.stack-vault .sv-in{width:100%;background:var(--field);border:1px solid var(--line);border-radius:8px;padding:10px 12px;font-size:12.5px;color:#fff;transition:border-color .15s}
.stack-vault .sv-in:focus{outline:none;border-color:var(--color-red)}
/* The open list is drawn by the browser: without this it is white, under white text. */
.stack-vault select.sv-in{color-scheme:dark;cursor:pointer}
.stack-vault select.sv-in option{background:var(--color-card-bg);color:#fff}
.stack-vault .sv-in::placeholder{color:var(--mute)}
.sv-edit{padding:16px 20px 20px;display:grid;gap:6px}
.sv-edit .sv-label:not(:first-child){margin-top:10px}
.stack-vault .sv-edit textarea{min-height:420px;resize:vertical;font:12.5px/1.7 var(--mono);tab-size:2}
/* Changed lines are painted on a copy of the text behind a see-through textarea,
   so the copy has to wrap exactly as the textarea does. */
.sv-code{position:relative;background:var(--field);border-radius:8px}
.stack-vault .sv-code textarea{position:relative;display:block;background:transparent;scrollbar-gutter:stable}
.sv-marks{position:absolute;inset:0;overflow:hidden;scrollbar-gutter:stable;padding:10px 12px;border:1px solid transparent;font:12.5px/1.7 var(--mono);tab-size:2;white-space:pre-wrap;overflow-wrap:break-word;color:transparent;pointer-events:none}
.sv-line.add{background:rgba(46,156,107,.28);box-shadow:-12px 0 0 rgba(46,156,107,.28),-9px 0 0 #4fcf95}
.sv-line.cut{box-shadow:inset 0 2px 0 var(--pink)}
.sv-line.add.cut{box-shadow:inset 0 2px 0 var(--pink),-12px 0 0 rgba(46,156,107,.28),-9px 0 0 #4fcf95}
.sv-line.cut-end{border-bottom:2px solid var(--pink);margin-bottom:-2px}
.sv-gone:not(:empty){margin-top:10px}
.sv-gone pre{margin-top:6px;max-height:180px;overflow:auto;padding:10px 12px;border-radius:8px;background:rgba(195,7,63,.14);color:var(--pink);font:12.5px/1.7 var(--mono);white-space:pre-wrap;overflow-wrap:break-word;text-decoration:line-through}
.sv-dialog{margin:auto;width:min(520px,calc(100vw - 32px));max-height:calc(100vh - 32px);overflow:auto;background:var(--color-card-bg);color:#fff;border:1px solid var(--line);border-radius:16px;padding:22px 24px;box-shadow:0 24px 60px rgba(0,0,0,.5)}
.sv-dialog::backdrop{background:rgba(0,0,0,.6)}
.sv-dialog h2{font-family:var(--disp);font-size:20px;font-weight:700;margin-bottom:16px}
.sv-dialog label{display:grid;gap:6px}
.sv-dialog .sv-hint{margin-top:0}
.sv-err{margin-top:8px;color:var(--pink);font-size:11.5px}
.sv-acts{display:flex;justify-content:flex-end;gap:8px;margin-top:14px;padding-top:14px;border-top:1px solid var(--line)}

/* rendered Markdown: Tailwind's reset strips list and heading styles */
.sv-md{padding:12px 24px 26px;font-size:13.5px;line-height:1.65;color:var(--text);overflow-wrap:anywhere}
.sv-md h1,.sv-md h2,.sv-md h3,.sv-md h4,.sv-md h5,.sv-md h6{font-weight:700;line-height:1.25;color:#fff}
.sv-md h1{font-family:var(--disp);font-size:21px;margin:14px 0 8px}
.sv-md h2{font-family:var(--disp);font-size:17px;margin:22px 0 6px}
.sv-md h3,.sv-md h4,.sv-md h5,.sv-md h6{font-size:14px;margin:16px 0 4px}
.sv-md p,.sv-md ul,.sv-md ol,.sv-md table,.sv-md blockquote,.sv-md pre{margin:10px 0}
.sv-md ul{list-style:disc;padding-left:20px}.sv-md ol{list-style:decimal;padding-left:22px}
.sv-md li::marker{color:var(--pink)}
.sv-md li>input{margin-right:6px}
.sv-md strong{color:#fff}
.sv-md a{color:var(--pink);text-decoration:underline}
.sv-md blockquote{border-left:2px solid var(--color-red);padding-left:14px;color:var(--mute)}
.sv-md hr{border:0;border-top:1px solid var(--line);margin:18px 0}
.sv-md img{max-width:100%}
.sv-md code{font:12px var(--mono);background:rgba(255,255,255,.08);color:var(--pink);padding:2px 6px;border-radius:4px}
.sv-md pre{overflow-x:auto;background:var(--color-bg-secondary);border:1px solid var(--line);border-radius:8px;padding:12px 14px}
.sv-md pre code{background:none;color:var(--text);padding:0;line-height:1.7;white-space:pre;overflow-wrap:normal}
.sv-md table{display:block;overflow-x:auto;border-collapse:collapse}
.sv-md th,.sv-md td{border:1px solid var(--line);padding:6px 10px;text-align:left;vertical-align:top}
.sv-md th{color:#fff;background:var(--field)}

@media(max-width:960px){
  .sv-desk{grid-template-columns:minmax(0,1fr);gap:20px}
  .sv-side{position:static}
  .sv-files{max-height:230px}
}
@media(max-width:700px){
  .sv-trail{display:none}
  .sv-trail+.sv-stage{margin-top:32px}
  .sv-stage,.sv-head{gap:18px}
  .sv-art{width:38%}
  .sv-head .sv-art{width:32%}
  .sv-copy h2,.sv-head .sv-copy h1{font-size:21px}
}
</style>
@endverbatim
