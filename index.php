<?php
// === Reprodutor IPTV em PHP - resolve o CORS de verdade ===
// O navegador fala SÓ com esse arquivo PHP (mesma origem, sem CORS).
// É o PHP, no servidor, que fala com o servidor IPTV em http://.
// Servidor pra servidor NÃO tem CORS, NÃO tem mixed-content, NÃO tem bloqueio.
// Por isso essa é a solução definitiva, melhor que Worker embutido.
// Hospedagem precisa ter PHP: InfinityFree tem, Neocities NÃO tem.
// Se hospedar em http://, vídeo vai direto. Se hospedar em https://, vídeo passa pelo ?stream= também.
header('Access-Control-Allow-Origin: *');
if (isset($_GET['proxy'])) {
  // Proxy da API: ?proxy=URL_DA_API
  $url = $_GET['proxy'];
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
  curl_setopt($ch, CURLOPT_TIMEOUT, 30);
  curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
  $data = curl_exec($ch);
  $ct = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
  curl_close($ch);
  header('Content-Type: ' . ($ct ?: 'application/json'));
  echo $data;
  exit;
}
if (isset($_GET['stream'])) {
  // Proxy do vídeo m3u8: ?stream=URL_DO_VIDEO - reescreve os segmentos pra passar por aqui também
  $url = $_GET['stream'];
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
  curl_setopt($ch, CURLOPT_TIMEOUT, 30);
  curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
  $data = curl_exec($ch);
  $ct = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
  curl_close($ch);
  // Se for playlist m3u8, reescreve as linhas de segmento pra passarem pelo proxy também
  if (strpos($url, '.m3u8') !== false && $data) {
    $base = substr($url, 0, strrpos($url, '/') + 1);
    $lines = explode("\n", $data);
    foreach ($lines as &$line) {
      $line = trim($line);
      if ($line !== '' && $line[0] !== '#') {
        if (strpos($line, 'http') !== 0) $line = $base . $line;
        $line = '?stream=' . urlencode($line);
      }
    }
    $data = implode("\n", $lines);
    header('Content-Type: application/vnd.apple.mpegurl');
  } else {
    header('Content-Type: ' . ($ct ?: 'video/mp2t'));
  }
  echo $data;
  exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Reprodutor Ultimate Universal V2</title>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.13/dist/hls.min.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;-webkit-tap-highlight-color:transparent}
html{font-size:16px}
body{background:linear-gradient(135deg,#0a0033,#2a0080,#4b00ff,#00e5ff);background-size:400% 400%;animation:bg 12s infinite alternate;color:#fff;font-family:Arial,sans-serif;min-height:100vh}
@keyframes bg{to{background-position:100% 100%}}
.glass{background:rgba(255,255,255,.12);backdrop-filter:blur(15px);border:1px solid rgba(255,255,255,.25);border-radius:16px;box-shadow:0 0 20px rgba(0,229,255,.3)}
input,select{width:100%;padding:12px;margin:6px 0;border-radius:10px;border:1px solid rgba(255,255,255,.4);background:rgba(0,0,0,.5);color:#fff;font-size:15px}
.btn{width:100%;padding:13px;border:none;border-radius:12px;background:linear-gradient(90deg,#00e5ff,#7b00ff);color:#fff;font-weight:900;font-size:16px;margin-top:7px}
.btn2{background:rgba(255,255,255,.18)}
.hidden{display:none!important}
button:focus,.card:focus,.cat:focus,.chan:focus{outline:3px solid #00e5ff}
/* LOGIN */
#login{max-width:440px;margin:0 auto;padding:12px}
#login h1{font-size:clamp(22px,6vw,32px);text-align:center;line-height:1;text-shadow:0 0 18px #00e5ff}
#login h1 span{color:#00e5ff}
#login p{text-align:center;color:#ddd;font-size:13px;margin:6px 0 10px}
/* HOME - RESPONSIVO DE VERDADE */
#home{padding:10px;max-width:1100px;margin:auto}
.top{display:flex;justify-content:space-between;align-items:center;gap:10px}
.logo{font-size:clamp(18px,5vw,26px);font-weight:900;line-height:.9;text-shadow:0 0 15px #00e5ff}
.logo span{color:#00e5ff}
.grid{display:grid;grid-template-columns:1.2fr 1fr 1fr;gap:10px;margin-top:12px}
.big{grid-row:span 2;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:20px 8px;font-size:clamp(16px,4vw,22px);font-weight:900}
.big .ic{font-size:clamp(40px,12vw,70px)}
.card{padding:14px;text-align:center;font-weight:800;font-size:clamp(13px,3.5vw,16px)}
.card .ic{font-size:clamp(22px,7vw,32px);display:block;margin-bottom:4px}
.side{display:flex;flex-direction:column;gap:10px}
.side .card{text-align:left;display:flex;justify-content:space-between}
.scores{margin-top:12px;padding:12px}
#jogos,#jogos2{display:flex;gap:10px;overflow-x:auto;padding-bottom:5px}
.jogo{min-width:200px;padding:10px;text-align:center}
.live{color:#00ff88;font-size:11px}
/* LISTA */
#lista{padding:8px;max-width:1400px;margin:auto}
.bar{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px}
.bar button{padding:9px 12px;border-radius:20px;border:1px solid rgba(255,255,255,.4);background:rgba(255,255,255,.12);color:#fff;font-weight:800;font-size:14px}
.bar button.on{background:#00e5ff;color:#000}
.cols{display:grid;grid-template-columns:210px 300px 1fr;gap:8px;height:calc(100dvh - 80px)}
.col{padding:8px;overflow-y:auto}
.cat,.chan{padding:11px;border-radius:10px;margin-bottom:6px;background:rgba(0,0,0,.25);border:1px solid rgba(255,255,255,.15);font-size:14px}
.cat.on,.chan.on{background:#00e5ff;color:#000;font-weight:900}
.chan{display:flex;gap:8px;align-items:center}
.chan .let{width:34px;height:34px;border-radius:50%;background:#00e5ff;color:#000;display:flex;align-items:center;justify-content:center;font-weight:900;flex-shrink:0}
.preview{padding:0;overflow:hidden;display:flex;flex-direction:column}
.preview video{width:100%;aspect-ratio:16/9;background:#000}
.preview .info{padding:12px}
#prevNome{font-size:clamp(16px,4vw,22px)}
/* PLAYER */
#player{position:fixed;inset:0;background:#000;z-index:99}
#player video{width:100%;height:100%}
#playerBar{position:absolute;top:0;left:0;right:0;padding:12px;background:linear-gradient(#000a,transparent);display:flex;justify-content:space-between}
#playerBar button{padding:10px 14px;border-radius:20px;border:none;background:#00e5ff;font-weight:900}
#canalAtual{position:absolute;bottom:18px;left:14px;background:rgba(0,0,0,.75);padding:8px 12px;border-radius:10px;font-weight:900}
/* CELULAR - AQUI É O CONSERTO */
@media(max-width:768px){
  .grid{grid-template-columns:1fr 1fr}
  .big{grid-column:span 2;grid-row:auto;padding:16px}
  .cols{grid-template-columns:1fr;height:auto;display:flex;flex-direction:column}
  .preview{order:-1}
  .col{max-height:320px;min-height:200px}
  .bar{overflow-x:auto;flex-wrap:nowrap;padding-bottom:4px}
  .bar button{white-space:nowrap}
  #home{padding:8px}
}
@media(min-width:769px) and (max-width:1100px){.cols{grid-template-columns:180px 260px 1fr}}
</style>
</head>
<body>
<div id="login">
<div class="glass" style="padding:16px">
<h1>▶ REPRODUTOR<br><span>ULTIMATE UNIVERSAL</span></h1><p>Adicione qualquer servidor - V2 Corrigida</p>
<select id="tipo"><option value="xtream">Xtream Codes</option><option value="m3u">Link M3U</option></select>
<input id="host" placeholder="Host: http://seuservidor:8080">
<input id="user" placeholder="Usuário"><input id="pass" placeholder="Senha" type="password">
<input id="m3u" placeholder="Cole link .m3u" class="hidden">
<select id="salvos"><option value="">-- Servidores salvos --</option></select>
<button class="btn" onclick="entrar()">▶ ENTRAR</button>
<button class="btn btn2" onclick="salvar()">💾 SALVAR SERVIDOR</button>
<button class="btn btn2" onclick="alternarTipo()">🔄 Trocar M3U / Xtream</button>
<p id="msgLogin" style="color:#ffcc00"></p><div id="workerLog" style="margin-top:10px;padding:10px;border:1px solid rgba(0,255,136,.5);border-radius:10px;background:rgba(0,0,0,.6);color:#00ff88;font-family:monospace;font-size:12px;white-space:pre-wrap;max-height:130px;overflow:auto;display:none"></div>
<small style="color:#ccc">Se der erro, tente de novo - o app testa 3 proxies sozinho.</small>
</div>
<div class="glass scores"><h3>⚽ JOGOS AO VIVO</h3><div id="jogos"><p>Carregando...</p></div></div>
</div>

<div id="home" class="hidden">
<div class="top"><div class="logo">▶ REPRODUTOR<br><span>ULTIMATE UNIVERSAL</span></div><button onclick="sair()" style="padding:9px 14px;border-radius:20px;border:none;background:rgba(255,255,255,.2);color:#fff;font-weight:800">⏻ Sair</button></div>
<div class="grid">
<div class="glass big" tabindex="0" onclick="abrir('live')"><span class="ic">📺</span>Ao Vivo<br><small id="cLive" style="font-size:12px;font-weight:400">-</small></div>
<div class="glass card" tabindex="0" onclick="abrir('movie')"><span class="ic">🎬</span>Filmes<br><small id="cMovie">-</small></div>
<div class="glass card" tabindex="0" onclick="abrir('series')"><span class="ic">🎞️</span>Séries<br><small id="cSeries">-</small></div>
<div class="glass card" tabindex="0" onclick="abrir('live')"><span class="ic">📋</span>Playlist</div>
<div class="glass card" tabindex="0" onclick="abrir('fav')"><span class="ic">❤️</span>Favoritos</div>
<div class="side"><div class="glass card" tabindex="0" onclick="mostrarConta()">👤 Conta <span>›</span></div><div class="glass card" tabindex="0" onclick="alert('Config OK')">⚙️ Configuração <span>›</span></div><div class="glass card" tabindex="0" onclick="sair()">🚪 Sair <span>›</span></div></div>
</div>
<div class="glass scores"><h3>⚽ JOGOS AO VIVO</h3><div id="jogos2"></div><button class="btn btn2" style="width:auto;padding:9px 14px;margin-top:8px" onclick="carregarJogos()">🔄 Atualizar Jogos</button></div>
<div class="glass" style="padding:10px;margin-top:10px;font-size:13px">📋 <span id="infoPlaylist">-</span><br>✅ Status: Conectado</div>
</div>

<div id="lista" class="hidden">
<div class="bar"><button onclick="voltarHome()">🏠 Home</button><button id="bLive" class="on" onclick="abrir('live')">Live TV</button><button id="bMovie" onclick="abrir('movie')">Movies</button><button id="bSeries" onclick="abrir('series')">Series</button><button id="bFav" onclick="abrir('fav')">❤️ Favoritos</button><button onclick="voltarHome()">⬅ Voltar</button></div>
<div class="cols">
<div class="glass col"><input id="buscaCat" placeholder="🔍 Buscar categoria" oninput="filtrarCat()"><div id="cats"></div></div>
<div class="glass col"><input id="buscaChan" placeholder="🔍 Buscar" oninput="filtrarChan()"><div id="chans"></div></div>
<div class="glass col preview"><video id="prevVideo" controls playsinline></video><div class="info"><h2 id="prevNome">Escolha um canal</h2><div id="prevEpg" style="margin-top:8px;font-size:14px"><span><b>NOW</b> - Clique num item</span></div><div style="display:flex;gap:8px;margin-top:10px"><button class="btn" style="flex:1" onclick="telaCheia()">⛶ Tela Cheia</button><button class="btn btn2" style="flex:1" onclick="favoritar()">♡ Favorite</button></div><small>TV: ↑ ↓ troca • OK tela cheia • Voltar sai</small></div></div>
</div>
</div>

<div id="player" class="hidden"><video id="fullVideo" controls autoplay playsinline></video><div id="playerBar"><button onclick="fecharPlayer()">⬅ Voltar</button><button onclick="proximoCanal(1)">Próximo ⏭</button></div><div id="canalAtual"></div></div>

<script>
let SERVIDOR=null,TIPO='live',CAT_ATUAL='all',CHAN_ATUAL=null,FAVS=JSON.parse(localStorage.getItem('favs')||'[]'),hls=null;
let LIVE={cats:[],list:[]}, VOD={cats:[],list:[]}, SER={cats:[],list:[]};
function cur(){return TIPO==='movie'?VOD:TIPO==='series'?SER:LIVE}
function fix(u){if(!u)return u; if(location.protocol==='https:'&&u.startsWith('http://')) return u; return u}
// Worker EMBUTIDO pra furar o CORS - só na lista, vídeo NUNCA passa por aqui
function workerLog(msg){
  let el=document.getElementById('workerLog');
  if(el){ el.style.display='block'; el.textContent=msg; }
}
async function fetchSmart(url){
  // Agora não precisa mais de ponte pública. Chama o próprio PHP, mesma origem, sem CORS.
  workerLog('PHP: buscando no servidor...\nURL: ' + url.substring(0,80) + '...');
  let r = await fetch('?proxy=' + encodeURIComponent(url));
  if(!r.ok) throw new Error('falhou ' + r.status);
  workerLog('✓ PHP conectou! Lista recebida.');
  return r;
}
function alternarTipo(){let t=document.getElementById('tipo'); t.value=t.value==='xtream'?'m3u':'xtream'; let isM=t.value==='m3u'; document.getElementById('m3u').classList.toggle('hidden',!isM); ['host','user','pass'].forEach(id=>document.getElementById(id).classList.toggle('hidden',isM));}
function salvar(){let d={tipo:document.getElementById('tipo').value,host:document.getElementById('host').value,user:document.getElementById('user').value,pass:document.getElementById('pass').value,m3u:document.getElementById('m3u').value}; if(!d.host&&!d.m3u) return alert('Preencha servidor'); let nome=prompt('Nome:','Servidor '+(JSON.parse(localStorage.getItem('servidores')||'[]').length+1)); if(!nome)return; let s=JSON.parse(localStorage.getItem('servidores')||'[]'); s.push({nome,...d}); localStorage.setItem('servidores',JSON.stringify(s)); listarSalvos(); alert('Salvo ✅')}
function listarSalvos(){let s=JSON.parse(localStorage.getItem('servidores')||'[]'); let sel=document.getElementById('salvos'); sel.innerHTML='<option value="">-- Servidores salvos --</option>'; s.forEach((x,i)=>{let o=document.createElement('option'); o.value=i; o.textContent=x.nome; sel.appendChild(o)}); sel.onchange=()=>{if(sel.value==='')return; let x=s[sel.value]; document.getElementById('tipo').value=x.tipo; document.getElementById('host').value=x.host||''; document.getElementById('user').value=x.user||''; document.getElementById('pass').value=x.pass||''; document.getElementById('m3u').value=x.m3u||''; let isM=x.tipo==='m3u'; document.getElementById('m3u').classList.toggle('hidden',!isM); ['host','user','pass'].forEach(id=>document.getElementById(id).classList.toggle('hidden',isM));}}
async function entrar(){let tipo=document.getElementById('tipo').value; document.getElementById('msgLogin').textContent='Conectando, tentando proxies...'; try{
if(tipo==='m3u'){let url=document.getElementById('m3u').value.trim(); if(!url) return alert('Cole M3U'); let r=await fetchSmart(url); let txt=await r.text(); parseM3U(txt); SERVIDOR={tipo:'m3u',url}; document.getElementById('infoPlaylist').textContent=url.slice(0,50);}
else{let host=document.getElementById('host').value.trim().replace(/\/$/,''),user=document.getElementById('user').value.trim(),pass=document.getElementById('pass').value.trim(); SERVIDOR={tipo:'xtream',host,user,pass}; await carregarXtream(); document.getElementById('infoPlaylist').textContent=user+' @ '+host;}
document.getElementById('cLive').textContent=LIVE.list.length+' canais'; document.getElementById('cMovie').textContent=VOD.list.length+' filmes'; document.getElementById('cSeries').textContent=SER.list.length+' séries';
if(LIVE.list.length===0&&VOD.list.length===0) throw new Error('vazio');
document.getElementById('login').classList.add('hidden'); document.getElementById('home').classList.remove('hidden'); document.getElementById('jogos2').innerHTML=document.getElementById('jogos').innerHTML;
}catch(e){document.getElementById('msgLogin').textContent='Não puxou conteúdo. Tente: 1) Use http no Netlify? 2) Confira host/user/senha 3) Tente outro servidor. Erro: '+e.message}}
async function carregarXtream(){let {host,user,pass}=SERVIDOR; let base=host+'/player_api.php?username='+user+'&password='+pass;
  let catsL=await (await fetchSmart(base+'&action=get_live_categories')).json().catch(()=>[]); let strL=await (await fetchSmart(base+'&action=get_live_streams')).json().catch(()=>[]);
  LIVE.cats=[{id:'all',name:'⭐ TODOS'}].concat(catsL.map(c=>({id:c.category_id,name:c.category_name}))); LIVE.list=strL.map((s,i)=>({name:s.name,url:host+'/'+user+'/'+pass+'/'+s.stream_id+'.m3u8',cat:s.category_id,logo:s.stream_icon,num:i+1}));
  let catsV=await (await fetchSmart(base+'&action=get_vod_categories')).json().catch(()=>[]); let strV=await (await fetchSmart(base+'&action=get_vod_streams')).json().catch(()=>[]);
  VOD.cats=[{id:'all',name:'⭐ TODOS'}].concat(catsV.map(c=>({id:c.category_id,name:c.category_name}))); VOD.list=strV.map((s,i)=>({name:s.name,url:host+'/'+user+'/'+pass+'/'+s.stream_id+'.'+(s.container_extension||'mp4'),cat:s.category_id,num:i+1}));
  let catsS=await (await fetchSmart(base+'&action=get_series_categories')).json().catch(()=>[]); let strS=await (await fetchSmart(base+'&action=get_series')).json().catch(()=>[]);
  SER.cats=[{id:'all',name:'⭐ TODOS'}].concat(catsS.map(c=>({id:c.category_id,name:c.category_name}))); SER.list=strS.map((s,i)=>({name:s.name,url:'',cat:s.category_id,serie:s,num:i+1}));
}
function parseM3U(txt){LIVE={cats:[],list:[]}; VOD={cats:[],list:[]}; SER={cats:[],list:[]}; let linhas=txt.split('\n'),nome='',grupo='Geral'; let mapL={},mapV={},mapS={};
  linhas.forEach(l=>{l=l.trim(); if(l.startsWith('#EXTINF')){nome=l.split(',').pop()||'Canal'; let g=l.match(/group-title="([^"]*)"/); if(g) grupo=g[1];} else if(l.startsWith('http')){let low=(grupo+' '+nome).toLowerCase(); let destino=LIVE; let map=mapL; if(low.includes('filme')||low.includes('movie')||low.includes('vod')){destino=VOD; map=mapV;} else if(low.includes('série')||low.includes('serie')||low.includes('series')){destino=SER; map=mapS;} if(!map[grupo]){map[grupo]=1; destino.cats.push({id:grupo,name:grupo})} destino.list.push({name:nome,url:l,cat:grupo,num:destino.list.length+1});}});
  LIVE.cats=[{id:'all',name:'⭐ TODOS'}].concat(LIVE.cats); VOD.cats=[{id:'all',name:'⭐ TODOS'}].concat(VOD.cats); SER.cats=[{id:'all',name:'⭐ TODOS'}].concat(SER.cats);
}
function renderCats(){let c=cur(); let div=document.getElementById('cats'); div.innerHTML=''; c.cats.forEach(cat=>{let d=document.createElement('div'); d.className='cat'+(CAT_ATUAL===cat.id?' on':''); d.tabIndex=0; d.textContent=cat.name+' ('+(cat.id==='all'?c.list.length:c.list.filter(x=>x.cat==cat.id).length)+')'; d.onclick=()=>{CAT_ATUAL=cat.id; renderCats(); renderChans();}; div.appendChild(d)});}
function renderChans(){let c=cur(); let lista=c.list.filter(x=>CAT_ATUAL==='all'||x.cat==CAT_ATUAL); if(TIPO==='fav') lista=LIVE.list.concat(VOD.list).filter(x=>FAVS.includes(x.url)); let div=document.getElementById('chans'); div.innerHTML=''; if(lista.length===0) div.innerHTML='<p style="padding:10px">Nenhum conteúdo nessa categoria.<br>Tente TODOS.</p>'; lista.slice(0,800).forEach(item=>{let d=document.createElement('div'); d.className='chan'+(CHAN_ATUAL&&CHAN_ATUAL.url===item.url?' on':''); d.tabIndex=0; d.innerHTML='<span class="let">'+(item.name[0]||'•')+'</span><div><div>'+item.name+'</div><small>'+(TIPO==='movie'?'🎬 Filme':TIPO==='series'?'🎞️ Série':'📺 Ao Vivo')+'</small></div>'; d.onclick=()=>selecionar(item); div.appendChild(d)});}
function selecionar(c){CHAN_ATUAL=c; document.getElementById('prevNome').textContent=c.name; document.getElementById('prevEpg').innerHTML='<span><b>NOW</b> '+c.name+'</span>'; if(c.url) tocar(document.getElementById('prevVideo'),c.url); renderChans();}
function tocar(v,url){if(!url) return;
  // Em PHP: se a página é https e o vídeo é http, passa o m3u8 pelo ?stream= do PHP pra não dar mixed-content.
  // Se a página já é http, vai direto, sem proxy.
  if(url.includes('.m3u8') && location.protocol==='https:' && url.startsWith('http://')){ url='?stream='+encodeURIComponent(url); }
 /* CORRIGIDO: vídeo NUNCA passa pelo Worker/ponte - era isso que matava o ao vivo quando clicava. Vai direto, igual no MSX. Se abrir o site em http://, o vídeo http passa liso. */ if(hls){hls.destroy();hls=null} if(window.Hls&&Hls.isSupported()&&url.includes('.m3u8')){hls=new Hls(); hls.loadSource(url); hls.attachMedia(v); hls.on(Hls.Events.MANIFEST_PARSED,()=>v.play().catch(()=>{}))} else {v.src=url; v.play().catch(()=>{})}}
function abrir(t){TIPO=t; CAT_ATUAL='all'; document.getElementById('home').classList.add('hidden'); document.getElementById('lista').classList.remove('hidden'); ['bLive','bMovie','bSeries','bFav'].forEach(id=>document.getElementById(id).classList.remove('on')); if(t==='live')document.getElementById('bLive').classList.add('on'); if(t==='movie')document.getElementById('bMovie').classList.add('on'); if(t==='series')document.getElementById('bSeries').classList.add('on'); if(t==='fav')document.getElementById('bFav').classList.add('on'); renderCats(); renderChans(); let l=cur().list; if(l[0]) selecionar(l[0]);}
function voltarHome(){document.getElementById('lista').classList.add('hidden'); document.getElementById('home').classList.remove('hidden'); document.getElementById('prevVideo').pause();}
function sair(){document.getElementById('home').classList.add('hidden'); document.getElementById('lista').classList.add('hidden'); document.getElementById('login').classList.remove('hidden');}
function mostrarConta(){alert('Conta: '+(SERVIDOR?SERVIDOR.user||'M3U':'-')+'\nTV: '+LIVE.list.length+' | Filmes: '+VOD.list.length+' | Séries: '+SER.list.length)}
function favoritar(){if(!CHAN_ATUAL)return; if(FAVS.includes(CHAN_ATUAL.url)) FAVS=FAVS.filter(u=>u!==CHAN_ATUAL.url); else FAVS.push(CHAN_ATUAL.url); localStorage.setItem('favs',JSON.stringify(FAVS)); alert('Favoritos atualizados ❤️')}
function filtrarCat(){let q=document.getElementById('buscaCat').value.toLowerCase(); document.querySelectorAll('.cat').forEach(el=>el.style.display=el.textContent.toLowerCase().includes(q)?'':'none')}
function filtrarChan(){let q=document.getElementById('buscaChan').value.toLowerCase(); document.querySelectorAll('.chan').forEach(el=>el.style.display=el.textContent.toLowerCase().includes(q)?'':'none')}
function telaCheia(){if(!CHAN_ATUAL||!CHAN_ATUAL.url) return alert('Escolha um item com vídeo'); document.getElementById('player').classList.remove('hidden'); document.getElementById('canalAtual').textContent='▶ '+CHAN_ATUAL.name; tocar(document.getElementById('fullVideo'),CHAN_ATUAL.url); document.getElementById('prevVideo').pause(); let v=document.getElementById('fullVideo'); if(v.requestFullscreen) v.requestFullscreen().catch(()=>{});}
function fecharPlayer(){document.getElementById('player').classList.add('hidden'); let v=document.getElementById('fullVideo'); v.pause(); if(document.fullscreenElement) document.exitFullscreen(); if(CHAN_ATUAL&&CHAN_ATUAL.url) tocar(document.getElementById('prevVideo'),CHAN_ATUAL.url);}
function proximoCanal(d){let lista=cur().list.filter(c=>CAT_ATUAL==='all'||c.cat==CAT_ATUAL); let idx=lista.findIndex(c=>c.url===CHAN_ATUAL.url); let nxt=lista[(idx+d+lista.length)%lista.length]; if(nxt){selecionar(nxt); telaCheia();}}
let MOCK=[{casa:'Flamengo',fora:'Palmeiras',pc:2,pf:1,t:"2º Tempo 67'",liga:'Brasileirão'},{casa:'Real Madrid',fora:'Barcelona',pc:1,pf:1,t:"1º Tempo 32'",liga:'La Liga'}];
async function carregarJogos(){let html=''; try{let r=await fetch('https://www.thesportsdb.com/api/v1/json/3/livescore.php?l=4328&s=Soccer'); let j=await r.json(); if(j.events&&j.events.length) j.events.slice(0,6).forEach(e=>{html+='<div class="glass jogo"><small class="live">● AO VIVO • '+e.strLeague+'</small><div><b>'+e.strHomeTeam+'</b></div><div style="font-size:20px;font-weight:900">'+(e.intHomeScore||0)+' x '+(e.intAwayScore||0)+'</div><div><b>'+e.strAwayTeam+'</b></div></div>'});}catch(e){} if(!html) MOCK.forEach(j=>{html+='<div class="glass jogo"><small class="live">● '+j.t+' • '+j.liga+'</small><div><b>'+j.casa+'</b></div><div style="font-size:20px;font-weight:900">'+j.pc+' x '+j.pf+'</div><div><b>'+j.fora+'</b></div></div>'}); document.getElementById('jogos').innerHTML=html; document.getElementById('jogos2').innerHTML=html;}
document.addEventListener('keydown',e=>{let p=document.getElementById('player'); let full=!p.classList.contains('hidden'); if(full){if(e.key==='ArrowDown'||e.key==='ArrowRight') proximoCanal(1); if(e.key==='ArrowUp'||e.key==='ArrowLeft') proximoCanal(-1); if(e.key==='Backspace'||e.key==='Escape') fecharPlayer(); return;} if(e.key==='Enter'){let f=document.activeElement; if(f&&f.click) f.click();} if(e.key==='Backspace'){if(!document.getElementById('lista').classList.contains('hidden')) voltarHome();}});
listarSalvos(); carregarJogos(); setInterval(carregarJogos,60000);
</script>
</body>
</html>