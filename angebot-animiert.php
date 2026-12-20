<?php
if (!defined('ABSPATH')) exit;
// Animierte Flotten-Angebotsseite (Muster: /flotten-angebot-muster/)
add_action('template_redirect', function () {
  $p = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
  if ($p !== 'flotten-angebot-muster') return;
  global $wp_query; if ($wp_query) $wp_query->is_404 = false;
  status_header(200); nocache_headers(); header('Content-Type: text/html; charset=utf-8');
  echo efv_ani_html(); exit;
}, 1);

function efv_ani_html() {
  $og = esc_url(content_url('uploads/2026/12/og-flotten-angebot.jpg'));
  $fl = esc_url(home_url('/fast-lane-muster/'));
  $up = content_url('uploads/2026/10/');
  ob_start(); ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Ihre Flotte – rundum versichert | ERGO Flottenversicherung</title>
<meta name="robots" content="noindex,nofollow">
<meta name="description" content="Erleben Sie interaktiv, was in der ERGO Flottenversicherung versichert ist – vom Transporter bis zum Lkw, mit Flottenportal und persönlichen Flottenspezialisten.">
<meta property="og:type" content="website"><meta property="og:title" content="Ihre Flotte – rundum versichert"><meta property="og:description" content="Zoomen Sie in Ihre Flotte und sehen Sie, was versichert ist. Interaktiv erklärt.">
<meta property="og:image" content="<?php echo $og; ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--b:#0a6cff;--t:#10b39b;--o:#ff9f1c;--v:#7c5cff;--ink:#14213d;--mu:#5f6b7a;--bg:#f3f7fd;--ln:#e2e8f2}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:Inter,-apple-system,Segoe UI,Arial,sans-serif;color:var(--ink);background:#fff;line-height:1.5;-webkit-font-smoothing:antialiased;overflow-x:hidden}
.w{max-width:1120px;margin:0 auto;padding:0 18px}
.muster{background:#fff6d6;color:#7a5a00;text-align:center;font-size:13px;font-weight:600;padding:7px 12px}
.top{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.9);backdrop-filter:blur(10px);border-bottom:1px solid var(--ln)}
.top .w{display:flex;align-items:center;justify-content:space-between;height:56px}.logo{display:flex;gap:8px;align-items:center;text-decoration:none;color:var(--ink)}.logo b{color:#bf1528;font-weight:800;letter-spacing:.06em}.logo span{font-size:12px;font-weight:600;border-left:1px solid var(--ln);padding-left:8px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:48px;padding:0 22px;border-radius:999px;background:linear-gradient(90deg,var(--b),#3b8cff);color:#fff;font-weight:700;font-size:15.5px;text-decoration:none;border:0;cursor:pointer;font-family:inherit;box-shadow:0 10px 24px -12px rgba(10,108,255,.7)}
.btn.sm{min-height:40px;padding:0 16px;font-size:14px}.btn.ghost{background:#fff;color:var(--ink);border:1px solid var(--ln);box-shadow:none}
/* HERO */
.hero{position:relative;padding:38px 0 0;background:radial-gradient(900px 480px at 80% 0%,#dff8f2 0,transparent 60%),linear-gradient(180deg,#eaf3ff,#fff);overflow:hidden}
.eb{font-size:12px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:var(--b)}
h1{font-size:clamp(34px,9vw,62px);line-height:1.03;letter-spacing:-.03em;margin:10px 0 12px;font-weight:800}
h1 em{font-style:normal;background:linear-gradient(90deg,var(--b),var(--t));-webkit-background-clip:text;background-clip:text;color:transparent}
.lead{font-size:17px;color:var(--mu);max-width:560px;margin:0 0 20px}
.road{position:relative;height:150px;margin-top:26px}
.road:before{content:"";position:absolute;left:0;right:0;bottom:22px;height:44px;background:#dfe7f3;border-radius:6px}
.road:after{content:"";position:absolute;left:0;right:0;bottom:42px;height:4px;background:repeating-linear-gradient(90deg,#fff 0 40px,transparent 40px 80px);animation:lane 1.2s linear infinite}
@keyframes lane{to{background-position:-80px 0}}
.conv{position:absolute;bottom:40px;left:0;display:flex;gap:40px;align-items:flex-end;animation:drive 18s linear infinite;will-change:transform}
@keyframes drive{from{transform:translateX(-60%)}to{transform:translateX(110vw)}}
.conv svg{display:block;filter:drop-shadow(0 8px 8px rgba(20,33,61,.15))}
.wheel{transform-box:fill-box;transform-origin:center;animation:spin .6s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
/* SCENE */
section{padding:56px 0}h2{font-size:clamp(26px,6.5vw,42px);line-height:1.1;letter-spacing:-.02em;margin:8px 0 10px;font-weight:800}.sub{color:var(--mu);font-size:16.5px;margin:0 0 22px;max-width:640px}
.scene{position:relative;background:linear-gradient(180deg,#eef5ff,#f7fbff);border:1px solid var(--ln);border-radius:28px;overflow:hidden;box-shadow:0 40px 80px -50px rgba(10,60,140,.45)}
.scene svg.stage{display:block;width:100%;height:auto;aspect-ratio:16/10}
.hot{cursor:pointer}.hot circle.p{animation:pulse 1.8s ease-out infinite;transform-box:fill-box;transform-origin:center}
@keyframes pulse{0%{transform:scale(1);opacity:.6}100%{transform:scale(2.4);opacity:0}}
.card{position:relative;display:none;margin:12px 0 0;background:rgba(255,255,255,.96);backdrop-filter:blur(8px);border:1px solid var(--ln);border-radius:20px;padding:16px 16px 14px;box-shadow:0 20px 40px -24px rgba(20,33,61,.5);}
.card.on{display:block;animation:fi .35s}@keyframes fi{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}.card .tg{display:inline-flex;gap:6px;align-items:center;font-size:11.5px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;padding:4px 10px;border-radius:999px;color:#fff}
.card h3{margin:8px 0 6px;font-size:19px}.card ul{margin:0;padding:0;list-style:none;display:grid;gap:6px;font-size:14.5px;color:#334}
.card li:before{content:"✓";display:inline-block;width:20px;height:20px;border-radius:50%;background:#e3f8f3;color:#0b8a77;font-weight:800;font-size:12px;text-align:center;line-height:20px;margin-right:8px}
.card .x{position:absolute;top:10px;right:10px;width:34px;height:34px;border-radius:50%;border:1px solid var(--ln);background:#fff;font-size:18px;cursor:pointer}
.chips{display:flex;gap:8px;overflow-x:auto;padding:12px 2px 4px;scrollbar-width:none}.chips::-webkit-scrollbar{display:none}
.chip{flex:0 0 auto;display:inline-flex;align-items:center;gap:8px;border:2px solid var(--ln);background:#fff;border-radius:999px;padding:9px 14px;font:inherit;font-weight:700;font-size:14px;cursor:pointer;color:var(--ink)}
.chip i{width:10px;height:10px;border-radius:50%}.chip.on{border-color:var(--b);background:#f2f7ff}
.tour{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
/* FLEET BUILDER */
.builder{display:grid;gap:22px;align-items:center}
.depot{display:grid;grid-template-columns:repeat(10,1fr);gap:6px;background:#fff;border:1px solid var(--ln);border-radius:22px;padding:16px;min-height:150px}
.depot span{aspect-ratio:1.6;border-radius:6px;background:var(--bg);display:flex;align-items:center;justify-content:center;transform:scale(0);transition:transform .35s cubic-bezier(.2,1.4,.4,1)}
.depot span.in{transform:scale(1)}.depot svg{width:80%;height:auto}
input[type=range]{width:100%;accent-color:var(--b);height:32px}
.big{font-size:56px;font-weight:800;letter-spacing:-.03em;line-height:1;background:linear-gradient(90deg,var(--b),var(--t));-webkit-background-clip:text;background-clip:text;color:transparent}
.pill{display:inline-block;background:#e3f8f3;color:#0b8a77;font-weight:700;font-size:13px;border-radius:999px;padding:5px 12px;margin:4px 4px 0 0}
/* FEATURES */
.grid{display:grid;gap:14px}.f{background:#fff;border:1px solid var(--ln);border-radius:22px;padding:20px;opacity:0;transform:translateY(24px);transition:.6s cubic-bezier(.2,.9,.2,1)}
.f.vis{opacity:1;transform:none}.f .ic{width:44px;height:44px;border-radius:14px;display:flex;align-items:center;justify-content:center;color:#fff;margin-bottom:10px}.f .ic svg{width:22px;height:22px}
.f h3{margin:0 0 6px;font-size:17.5px}.f p{margin:0;color:var(--mu);font-size:14.5px}
.free{font-size:10.5px;font-weight:800;color:#0b8a77;background:#e3f8f3;border-radius:999px;padding:3px 8px;margin-left:6px;vertical-align:middle}
.cta{background:linear-gradient(135deg,#0a6cff,#10b39b);color:#fff;border-radius:28px;padding:30px 22px;text-align:center}
.cta h2{color:#fff}.cta p{color:#e6f2ff;margin:0 0 18px}.cta .btn{background:#fff;color:var(--b)}
.team{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:18px}.team div{display:flex;gap:10px;align-items:center;background:rgba(255,255,255,.15);border-radius:999px;padding:6px 14px 6px 6px}.team img{width:40px;height:40px;border-radius:50%;object-fit:cover}.team a{color:#fff;font-size:13px}
footer{padding:26px 0 90px;color:var(--mu);font-size:13px;text-align:center}
.mbar{position:fixed;left:0;right:0;bottom:0;z-index:40;background:#fff;border-top:1px solid var(--ln);padding:10px 14px;display:flex;gap:10px}.mbar .btn{flex:1}
@media(min-width:760px){.hero{padding-top:64px}.road{height:190px}.builder{grid-template-columns:1fr 1.2fr}.grid{grid-template-columns:repeat(3,1fr)}.card{position:absolute;display:block;left:auto;right:20px;bottom:20px;width:360px;margin:0;transform:translateY(140%);transition:transform .45s cubic-bezier(.2,.9,.2,1);animation:none}.card.on{transform:none}.mbar{display:none}footer{padding-bottom:30px}section{padding:84px 0}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style></head><body>
<div class="muster">MUSTER – nicht öffentlich, nur zur Prüfung</div>
<header class="top"><div class="w"><a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><b>ERGO</b><span>Flottenversicherung</span></a><a class="btn sm" href="#angebot">Angebot anfragen</a></div></header>

<div class="hero"><div class="w">
 <div class="eb">Ihr Flottenangebot</div>
 <h1>Ihre Flotte.<br><em>Rundum versichert.</em></h1>
 <p class="lead">Zoomen Sie in Ihre Flotte und entdecken Sie, was alles abgesichert ist – vom Pkw über den Transporter bis zum Lkw. Alles in einem Vertrag, mit Flottenportal und persönlichen Flottenspezialisten.</p>
 <div class="tour"><a class="btn" href="#entdecken">▶ Flotte entdecken</a><a class="btn ghost" href="#rechner">Flotte zusammenstellen</a></div>
</div>
 <div class="road" aria-hidden="true"><div class="conv">
  <?php echo efv_ani_truck(); echo efv_ani_van('#0a6cff'); echo efv_ani_car('#10b39b'); echo efv_ani_van('#7c5cff'); echo efv_ani_car('#ff9f1c'); ?>
 </div></div>
</div>

<section id="entdecken"><div class="w">
 <div class="eb">Interaktiv</div><h2>Tippen Sie auf die Punkte – wir zoomen hinein.</h2>
 <p class="sub">Jeder Punkt zeigt, was in Ihrer Flottenversicherung abgesichert ist. Oder starten Sie die Tour.</p>
 <div class="scene" id="scene">
  <svg class="stage" id="stage" viewBox="0 0 1600 1000" role="img" aria-label="Flotte mit Versicherungsbausteinen">
   <defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e6f1ff"/><stop offset="1" stop-color="#f7fbff"/></linearGradient></defs>
   <rect width="1600" height="1000" fill="url(#sky)"/>
   <g opacity=".55"><rect x="90" y="300" width="180" height="300" rx="10" fill="#d6e4f7"/><rect x="300" y="240" width="140" height="360" rx="10" fill="#cfdff5"/><rect x="1180" y="270" width="160" height="330" rx="10" fill="#d6e4f7"/><rect x="1370" y="320" width="150" height="280" rx="10" fill="#cfdff5"/></g>
   <circle cx="1380" cy="150" r="60" fill="#ffe9a8"/>
   <rect x="0" y="640" width="1600" height="360" fill="#dfe7f3"/><rect x="0" y="790" width="1600" height="10" fill="#fff" opacity=".9"/>
   <g transform="translate(120 430) scale(2.1)"><?php echo efv_ani_truck(false); ?></g>
   <g transform="translate(760 500) scale(2.1)"><?php echo efv_ani_van('#0a6cff', false); ?></g>
   <g transform="translate(1180 560) scale(2.1)"><?php echo efv_ani_car('#10b39b', false); ?></g>
   <g id="hots"></g>
  </svg>
  <div class="card" id="card" aria-live="polite"><button class="x" id="cx" aria-label="Schließen">×</button><span class="tg" id="ctg"></span><h3 id="ch"></h3><ul id="cl"></ul></div>
 </div>
 <div class="chips" id="chips"></div>
 <div class="tour"><button class="btn" id="tour">▶ Tour starten</button><button class="btn ghost" id="reset">Gesamtansicht</button></div>
</div></section>

<section id="rechner" style="background:var(--bg)"><div class="w builder">
 <div>
  <div class="eb">Flotte zusammenstellen</div><h2>Ein Vertrag. Beliebig viele Fahrzeuge.</h2>
  <p class="sub">Schieben Sie den Regler: Jedes Fahrzeug Ihrer Flotte läuft über einen einzigen Rahmenvertrag – neue Fahrzeuge melden Sie einfach im Flottenportal an.</p>
  <div class="big" id="cnt">25</div><div style="color:var(--mu);font-weight:600;margin:4px 0 10px">Fahrzeuge in einem Vertrag</div>
  <label for="rg" class="sub" style="display:block;margin:0 0 4px;font-size:14px">Anzahl Fahrzeuge</label>
  <input type="range" id="rg" min="3" max="100" value="25">
  <div id="pills"></div>
 </div>
 <div class="depot" id="depot" aria-hidden="true"></div>
</div></section>

<section><div class="w">
 <div class="eb">Inklusive für Kunden <span class="free">KOSTENLOS</span></div><h2>Mehr als eine Versicherung.</h2>
 <p class="sub">Für unsere versicherten Flottenkunden sind alle Services komplett kostenlos.</p>
 <div class="grid">
  <div class="f"><div class="ic" style="background:var(--b)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z M4 9h16 M9 4v16"/></svg></div><h3>Flottenportal</h3><p>Schäden live verfolgen, Fahrzeuge an- und abmelden, Verträge und Post digital – alles an einem Ort.</p></div>
  <div class="f"><div class="ic" style="background:var(--t)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18M7 15l4-4 3 3 6-6"/></svg></div><h3>Statistikseite</h3><p>Schadenquote, teuerste Schadenarten, Fahrzeuge und Fahrer mit den meisten Schäden – monatlich aktuell.</p></div>
  <div class="f"><div class="ic" style="background:var(--v)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h6v6H4zm10 0h6v6h-6zM4 14h6v6H4zm10 3h6m-3-3v6"/></svg></div><h3>Schadenmeldung per QR-Code</h3><p>Fahrer melden Schäden in 2 Minuten am Handy – in 13 Sprachen. Mit Karte fürs Handschuhfach.</p></div>
  <div class="f"><div class="ic" style="background:var(--o)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg></div><h3>Persönliche Flottenspezialisten</h3><p>Feste Ansprechpartner statt Callcenter – wir kennen Ihre Flotte.</p></div>
  <div class="f"><div class="ic" style="background:#3b8cff"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3 8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/></svg></div><h3>Unfall ohne Schuld</h3><p>Partneranwalt und Gutachter kümmern sich um Ihre Ansprüche gegenüber der Gegenseite.</p></div>
  <div class="f"><div class="ic" style="background:#0b8a77"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v4l3 2M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20"/></svg></div><h3>Dauer-eVB &amp; Mantelvertrag</h3><p>Neue Fahrzeuge sofort zulassen – Ihre eVB steht jederzeit im Portal bereit.</p></div>
 </div>
</div></section>

<section id="angebot"><div class="w"><div class="cta">
 <h2>Bereit für Ihr Flottenangebot?</h2>
 <p>In 1 Minute anmelden – wir erstellen Ihr persönliches Angebot und zeigen Ihnen vorab Ihre eigene Statistikseite. Kostenlos und unverbindlich.</p>
 <a class="btn" href="<?php echo $fl; ?>#anmelden">Jetzt Angebot anfragen →</a>
 <div class="team">
  <div><img src="<?php echo esc_url($up . 'kevin.jpg'); ?>" alt="Kevin Ressler"><span><b>Kevin Ressler</b><br><a href="tel:+4915122656507">+49 151 22656507</a></span></div>
  <div><img src="<?php echo esc_url($up . 'thomas.jpg'); ?>" alt="Thomas Angermaier"><span><b>Thomas Angermaier</b><br><a href="tel:+4915141932090">+49 151 41932090</a></span></div>
 </div>
</div></div></section>
<footer>© <?php echo date('Y'); ?> ERGO Flottenversicherung · Kevin Ressler, gebundener Versicherungsvertreter der ERGO · Die genauen Leistungen ergeben sich aus Ihrem Vertrag und den Versicherungsbedingungen. · <a href="<?php echo esc_url(home_url('/impressum/')); ?>">Impressum</a> · <a href="<?php echo esc_url(home_url('/datenschutzhinweise/')); ?>">Datenschutz</a></footer>
<div class="mbar"><a class="btn ghost" href="tel:+492519811572385">Anrufen</a><a class="btn" href="<?php echo $fl; ?>#anmelden">Angebot</a></div>

<script>
(function(){
var S=document.getElementById('stage'),card=document.getElementById('card'),H=document.getElementById('hots'),chips=document.getElementById('chips');
var FULL=[0,0,1600,1000],cur=FULL.slice(),anim=null;
var B=[
 {k:'kh',c:'#0a6cff',t:'Kfz-Haftpflicht',x:1010,y:640,v:[760,420,760,475],h:'Schäden, die Ihre Fahrer anderen zufügen',l:['Personen-, Sach- und Vermögensschäden Dritter','Abwehr unberechtigter Forderungen','Gilt für jedes Fahrzeug Ihrer Flotte']},
 {k:'tk',c:'#10b39b',t:'Teilkasko',x:1310,y:620,v:[1110,470,620,390],h:'Schäden von außen – auch ohne Unfall',l:['Glasbruch & Steinschlag','Sturm, Hagel, Blitz, Überschwemmung','Diebstahl, Brand, Wildunfall, Marderbiss']},
 {k:'vk',c:'#7c5cff',t:'Vollkasko',x:900,y:720,v:[740,500,560,350],h:'Schäden am eigenen Fahrzeug',l:['Selbst verschuldete Unfälle','Vandalismus & mut- oder böswillige Beschädigung','Inklusive aller Teilkasko-Leistungen']},
 {k:'sb',c:'#ff9f1c',t:'Schutzbrief',x:300,y:700,v:[60,420,700,440],h:'Hilfe rund um die Uhr',l:['Pannenhilfe & Abschleppen 24/7','Weiterfahrt oder Rückholung','Hotline 0800 327 327 327']},
 {k:'fp',c:'#0b8a77',t:'Flottenportal',x:560,y:560,v:[60,330,1000,620],h:'Alles im Blick – digital',l:['Schäden live verfolgen','Fahrzeuge per Klick an- und abmelden','Statistik, Verträge & Post – kostenlos']}
];
function ease(t){return t<.5?4*t*t*t:1-Math.pow(-2*t+2,3)/2}
function zoom(to,ms){if(anim)cancelAnimationFrame(anim);var from=cur.slice(),t0=performance.now();ms=ms||900;
 (function f(n){var p=Math.min(1,(n-t0)/ms),e=ease(p);cur=from.map(function(a,i){return a+(to[i]-a)*e});S.setAttribute('viewBox',cur.join(' '));if(p<1)anim=requestAnimationFrame(f)})(t0)}
function show(i){var b=B[i];zoom(b.v);document.getElementById('ctg').textContent='versichert';document.getElementById('ctg').style.background=b.c;document.getElementById('ch').textContent=b.t+' – '+b.h;
 document.getElementById('cl').innerHTML=b.l.map(function(x){return '<li>'+x+'</li>'}).join('');card.classList.add('on');
 [].forEach.call(chips.children,function(c,j){c.classList.toggle('on',j===i)});}
function hide(){card.classList.remove('on');zoom(FULL);[].forEach.call(chips.children,function(c){c.classList.remove('on')})}
B.forEach(function(b,i){var g=document.createElementNS('http://www.w3.org/2000/svg','g');g.setAttribute('class','hot');g.setAttribute('tabindex','0');g.setAttribute('role','button');g.setAttribute('aria-label',b.t);
 g.innerHTML='<circle class="p" cx="'+b.x+'" cy="'+b.y+'" r="26" fill="'+b.c+'"/><circle cx="'+b.x+'" cy="'+b.y+'" r="26" fill="'+b.c+'" stroke="#fff" stroke-width="6"/><text x="'+b.x+'" y="'+(b.y+9)+'" text-anchor="middle" font-size="28" font-weight="800" fill="#fff" font-family="Inter,Arial">+</text>';
 g.onclick=function(){stop();show(i)};g.onkeydown=function(e){if(e.key==='Enter'){stop();show(i)}};H.appendChild(g);
 var c=document.createElement('button');c.className='chip';c.innerHTML='<i style="background:'+b.c+'"></i>'+b.t;c.onclick=function(){stop();show(i)};chips.appendChild(c)});
document.getElementById('cx').onclick=function(){stop();hide()};document.getElementById('reset').onclick=function(){stop();hide()};
var tt=null,ti=0;function stop(){if(tt){clearInterval(tt);tt=null;document.getElementById('tour').textContent='▶ Tour starten'}}
document.getElementById('tour').onclick=function(){if(tt){stop();return}ti=0;show(0);this.textContent='❚❚ Tour pausieren';tt=setInterval(function(){ti++;if(ti>=B.length){stop();hide();return}show(ti)},3200)};
// Tour automatisch starten, wenn die Szene sichtbar wird
var started=false;new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting&&!started){started=true;setTimeout(function(){if(!card.classList.contains('on'))document.getElementById('tour').click()},700)}})},{threshold:.55}).observe(document.getElementById('scene'));
// Flotte zusammenstellen
var rg=document.getElementById('rg'),dep=document.getElementById('depot'),cnt=document.getElementById('cnt'),pills=document.getElementById('pills');
var ic=['<svg viewBox="0 0 40 24"><rect x="2" y="6" width="26" height="12" rx="3" fill="#0a6cff"/><path d="M28 9h6l4 5v4H28z" fill="#3b8cff"/><circle cx="9" cy="19" r="3" fill="#14213d"/><circle cx="31" cy="19" r="3" fill="#14213d"/></svg>','<svg viewBox="0 0 40 24"><path d="M4 14l5-6h16l6 6h5v5H4z" fill="#10b39b"/><circle cx="11" cy="19" r="3" fill="#14213d"/><circle cx="29" cy="19" r="3" fill="#14213d"/></svg>','<svg viewBox="0 0 40 24"><rect x="1" y="3" width="24" height="15" rx="2" fill="#7c5cff"/><path d="M25 8h7l5 5v5H25z" fill="#9b84ff"/><circle cx="8" cy="20" r="3" fill="#14213d"/><circle cx="31" cy="20" r="3" fill="#14213d"/></svg>'];
for(var i=0;i<100;i++){var s=document.createElement('span');s.innerHTML=ic[i%3];s.style.transitionDelay=(i%10)*18+'ms';dep.appendChild(s)}
function upd(){var n=+rg.value;cnt.textContent=n;[].forEach.call(dep.children,function(s,i){s.classList.toggle('in',i<n)});
 pills.innerHTML=['1 Rahmenvertrag','1 Ansprechpartner','1 Portal',(n>=10?'Flottenkonditionen':'ab 3 Fahrzeugen')].map(function(x){return '<span class="pill">✓ '+x+'</span>'}).join('')}
rg.oninput=upd;
new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){upd();}})},{threshold:.3}).observe(dep);
// Einblenden
var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('vis');io.unobserve(e.target)}})},{threshold:.2});
document.querySelectorAll('.f').forEach(function(x,i){x.style.transitionDelay=(i%3)*90+'ms';io.observe(x)});
})();
</script>
</body></html>
<?php return ob_get_clean();
}

function efv_ani_wheels($xs, $y, $r) { $o = ''; foreach ($xs as $x) $o .= '<g class="wheel"><circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '" fill="#14213d"/><circle cx="' . $x . '" cy="' . $y . '" r="' . ($r * .45) . '" fill="#c9d4e5"/><rect x="' . ($x - 1) . '" y="' . ($y - $r * .45) . '" width="2" height="' . ($r * .9) . '" fill="#14213d"/></g>'; return $o; }
function efv_ani_van($c, $svg = true) {
  $g = '<path d="M6 20 h150 q14 0 22 12 l22 30 q6 6 6 14 v22 H6 z" fill="' . $c . '"/><path d="M162 30 l20 28 h-34 v-28 z" fill="#dff1ff"/><rect x="18" y="34" width="118" height="30" rx="6" fill="#fff" opacity=".25"/><text x="30" y="56" font-family="Inter,Arial" font-weight="800" font-size="16" fill="#fff">ERGO Flotte</text><rect x="6" y="88" width="200" height="8" fill="#14213d" opacity=".15"/>' . efv_ani_wheels([46, 170], 98, 15);
  return $svg ? '<svg width="210" height="116" viewBox="0 0 210 116" aria-hidden="true">' . $g . '</svg>' : $g;
}
function efv_ani_car($c, $svg = true) {
  $g = '<path d="M8 60 q4-14 20-16 l22-22 q6-6 16-6 h44 q10 0 16 6 l22 22 q18 2 22 16 v18 H8 z" fill="' . $c . '"/><path d="M58 24 h20 v20 H42 z M86 24 h20 q6 0 10 4 l14 16 H86 z" fill="#dff1ff"/>' . efv_ani_wheels([42, 134], 80, 14);
  return $svg ? '<svg width="170" height="98" viewBox="0 0 170 98" aria-hidden="true">' . $g . '</svg>' : $g;
}
function efv_ani_truck($svg = true) {
  $g = '<rect x="4" y="4" width="200" height="92" rx="8" fill="#ffffff" stroke="#cfdcef" stroke-width="3"/><text x="22" y="56" font-family="Inter,Arial" font-weight="800" font-size="20" fill="#0a6cff">Ihre Flotte</text><text x="22" y="80" font-family="Inter,Arial" font-weight="600" font-size="13" fill="#5f6b7a">rundum versichert</text><path d="M210 26 h40 q10 0 16 10 l18 26 v34 H210 z" fill="#0a6cff"/><path d="M224 34 h26 l16 24 h-42 z" fill="#dff1ff"/>' . efv_ani_wheels([40, 90, 236], 104, 15);
  return $svg ? '<svg width="290" height="124" viewBox="0 0 290 124" aria-hidden="true">' . $g . '</svg>' : $g;
}
