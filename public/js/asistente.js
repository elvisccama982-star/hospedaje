(function(){
    'use strict';

    const U=window.IAUtil;
    const $=id=>document.getElementById(id);
    const R=window.IA?.rutas?.asistente;
    if(!$('iaInput')||!R)return;

    let state={},actual=null,conversation=[],presets={},configModal,schemaModal;

    function init(){
        configModal=new bootstrap.Modal($('iaConfigModal'));
        schemaModal=new bootstrap.Modal($('iaSchemaModal'));
        $('iaAsk').onclick=()=>ask($('iaInput').value);
        $('iaInput').onkeydown=e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();ask(e.target.value)}};
        $('iaInput').oninput=grow;
        if($('axNew'))$('axNew').onclick=newConversation;
        $('iaBtnConfig').onclick=()=>openConfig();
        $('iaBtnSchema').onclick=()=>openSchema();
        $('cfgProvider').onchange=applyProvider;
        $('cfgKey').onfocus=()=>{
            if($('cfgKey').dataset.masked==='1'){
                $('cfgKey').value='';
                $('cfgKey').dataset.masked='0';
                $('cfgKey').placeholder='Escribe una nueva clave para reemplazarla';
            }
        };
        $('cfgKeyToggle').onclick=()=>{
            if($('cfgKey').dataset.masked==='1')return;
            const visible=$('cfgKey').type==='text';
            $('cfgKey').type=visible?'password':'text';
            $('cfgKeyEye').className='bi bi-eye'+(visible?'':'-slash');
        };
        $('cfgUnsplashKey').onfocus=()=>{
            if($('cfgUnsplashKey').dataset.masked==='1'){
                $('cfgUnsplashKey').value='';
                $('cfgUnsplashKey').dataset.masked='0';
                $('cfgUnsplashKey').placeholder='Escribe una nueva clave para reemplazarla';
            }
        };
        $('cfgUnsplashToggle').onclick=()=>{
            if($('cfgUnsplashKey').dataset.masked==='1')return;
            const visible=$('cfgUnsplashKey').type==='text';
            $('cfgUnsplashKey').type=visible?'password':'text';
            $('cfgUnsplashEye').className='bi bi-eye'+(visible?'':'-slash');
        };
        $('iaQuickSave').onclick=quickSave;
        $('cfgSave').onclick=saveConfig;
        $('cfgTest').onclick=testConfig;
        load();
    }

    // El script se carga al final del layout y, en ese caso, DOMContentLoaded
    // puede haber ocurrido antes de registrarnos. Inicializamos en ambos casos.
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init,{once:true});
    else init();

    async function load(){
        try{state=await U.get(R.estado)}catch(_){return}
        $('iaSetup').hidden=!!state.listo;
        chips(state.sugerencias||[]);
        list('iaFav',state.favoritos||[],true);
        list('iaHist',state.historial||[],false);
        presets=state.presets||{};
        $('cfgProvider').innerHTML=Object.keys(presets).map(k=>'<option value="'+U.esc(k)+'">'+U.esc(presets[k].label||k)+'</option>').join('');
        $('cfgProvider').value=state.config?.provider||'gemini';
        const selected=presets[$('cfgProvider').value]||presets.gemini||{};
        $('cfgModel').value=state.config?.model||selected.model||'';
        $('cfgBaseUrl').value=state.config?.base_url||selected.base_url||'';
        $('cfgHelp').textContent=selected.help||'';
        $('cfgKey').type='password';
        $('cfgKeyEye').className='bi bi-eye';
        $('cfgKey').value=state.config?.clave_puesta&&$('cfgProvider').value!=='ollama'?'••••••••••••':'';
        $('cfgKey').dataset.masked=state.config?.clave_puesta&&$('cfgProvider').value!=='ollama'?'1':'0';
        $('cfgKey').placeholder=$('cfgKey').dataset.masked==='1'?'Clave guardada · haz clic para reemplazarla':'Ingresa la clave API';
        $('cfgUnsplashKey').type='password';
        $('cfgUnsplashEye').className='bi bi-eye';
        $('cfgUnsplashKey').value=state.config?.unsplash_configurado?'••••••••••••':'';
        $('cfgUnsplashKey').dataset.masked=state.config?.unsplash_configurado?'1':'0';
        $('cfgUnsplashKey').placeholder=state.config?.unsplash_configurado?'Clave de Unsplash guardada · haz clic para reemplazarla':'Access Key de Unsplash';
        $('cfgResumen').checked=state.config?.use_resumen!==false;
    }

    function applyProvider(){
        const selected=presets[$('cfgProvider').value];
        if(!selected)return;
        $('cfgModel').value=selected.model||'';
        $('cfgBaseUrl').value=selected.base_url||'';
        $('cfgHelp').textContent=selected.help||'';
        $('cfgKey').type='password';
        $('cfgKeyEye').className='bi bi-eye';
        $('cfgKey').value='';
        $('cfgKey').dataset.masked='0';
        $('cfgKey').placeholder=$('cfgProvider').value==='ollama'?'No requiere clave API':'Clave guardada (déjala vacía para conservarla)';
    }

    // Ícono y categoría según el tema de la pregunta sugerida.
    function topic(q){
        const t=q.toLowerCase();
        if(/cobr|ingres|factur|caja|pag/.test(t))return['cash-coin','Ingresos','pink'];
        if(/producto|consum|stock/.test(t))return['box-seam','Productos','amber'];
        if(/housekeeping|limpieza/.test(t))return['brush','Housekeeping','green'];
        if(/habitaci|disponib|tipo/.test(t))return['door-open','Habitaciones','violet'];
        return['calendar-check','Reservas','blue'];
    }
    function chips(a){
        const destacadas=[],resto=[],vistos=new Set();
        a.forEach(q=>{const c=topic(q)[1];if(!vistos.has(c)&&destacadas.length<4){vistos.add(c);destacadas.push(q)}else resto.push(q)});
        $('iaChips').innerHTML=destacadas.map(q=>{const[ic,cat,tone]=topic(q);return '<button type="button" class="ax-card" data-q="'+U.esc(q)+'"><span class="ax-ico is-'+tone+'"><i class="bi bi-'+ic+'"></i></span><small>'+cat+'</small><strong>'+U.esc(q)+'</strong></button>'}).join('');
        const more=$('axMore');
        more.hidden=!resto.length;
        more.innerHTML='<button type="button" class="ax-more-toggle" aria-expanded="false"><i class="bi bi-lightbulb"></i> Más ideas ('+resto.length+') <i class="bi bi-chevron-down"></i></button><div class="ax-more-list" hidden>'+resto.map(q=>'<button type="button" class="ia-chip" data-q="'+U.esc(q)+'">'+U.esc(q)+'</button>').join('')+'</div>';
        const toggle=more.querySelector('.ax-more-toggle');
        if(toggle)toggle.onclick=()=>{const l=more.querySelector('.ax-more-list');l.hidden=!l.hidden;toggle.setAttribute('aria-expanded',String(!l.hidden))};
        document.querySelectorAll('#axSuggest [data-q]').forEach(b=>b.onclick=()=>ask(b.dataset.q));
    }

    function list(id,items,fav){
        const el=$(id);
        if(!items.length){el.innerHTML='<div class="text-muted small p-3">Nada todavía.</div>';return}
        el.innerHTML=items.map(i=>'<div class="ia-list-item" data-id="'+i.id+'"><button class="ia-li-run" title="'+U.esc(i.pregunta||'')+'"><span>'+U.esc(i.titulo||i.pregunta)+'</span>'+(i.cuando?'<small>'+U.esc(i.cuando)+'</small>':'')+'</button><button class="ia-li-fav"><i class="bi bi-star'+(fav?'-fill text-warning':'')+'"></i></button><button class="ia-li-del"><i class="bi bi-x"></i></button></div>').join('');
        el.querySelectorAll('.ia-list-item').forEach(row=>{
            const id=row.dataset.id;
            row.querySelector('.ia-li-run').onclick=()=>run(id);
            row.querySelector('.ia-li-fav').onclick=()=>favToggle(id);
            row.querySelector('.ia-li-del').onclick=()=>remove(id);
        });
    }

    let busy=false,turn=null;
    const pasos=['Entendiendo tu pregunta…','Consultando los datos del hotel…','Analizando los resultados…','Redactando la respuesta…'];

    function grow(){const e=$('iaInput');e.style.height='auto';e.style.height=Math.min(e.scrollHeight,180)+'px'}

    // Cada pregunta crea un "turno" en el hilo: burbuja del usuario + respuesta.
    function startTurn(text){
        $('axSuggest').hidden=true;
        $('axThreadHead').hidden=false;
        turn=document.createElement('section');
        turn.className='ax-turn';
        turn.innerHTML='<div class="ax-q"><span>'+U.esc(text)+'</span></div><div class="ax-a"></div>';
        $('iaResult').appendChild(turn);
        return turn;
    }
    function loading(target){
        const box=target.querySelector('.ax-a');
        box.innerHTML='<div class="ax-thinking"><span class="ax-thinking-ico"><i class="bi bi-stars"></i></span><div><strong>'+pasos[0]+'</strong><div class="ax-skel"><i></i><i></i><i></i></div></div></div>';
        let n=0;
        const label=box.querySelector('strong');
        const timer=setInterval(()=>{n=Math.min(n+1,pasos.length-1);if(label)label.textContent=pasos[n]},2600);
        return()=>clearInterval(timer);
    }
    function scrollTo(el){el?.scrollIntoView({behavior:'smooth',block:'start'})}

    async function ask(text){
        text=(text||'').trim();
        if(!text||busy)return;
        if(!state.listo){openConfig();return}
        busy=true;$('iaAsk').disabled=true;
        $('iaInput').value='';grow();
        const t=startTurn(text);
        const stop=loading(t);
        scrollTo(t);
        let r;
        try{r=await U.post(R.preguntar,{pregunta:text,previo:conversation.slice(-8)})}catch(_){r={ok:false}}
        stop();
        busy=false;$('iaAsk').disabled=false;
        if(!r.ok){t.querySelector('.ax-a').innerHTML='<div class="alert alert-danger mb-0">'+U.esc(r.mensaje||'No se pudo consultar. Intenta nuevamente.')+'</div>';return}
        actual={...r,pregunta:text};
        conversation.push({role:'user',content:text},{role:'assistant',content:r.mensaje||r.titulo||'Consulta completada.'});
        render(t);
        load();
        if(r.use_resumen && r.modo !== 'respuesta')summary(t);
    }

    async function run(id){
        if(busy)return;
        const item=[...(state.historial||[]),...(state.favoritos||[])].find(i=>String(i.id)===String(id));
        const t=startTurn(item?.pregunta||item?.titulo||'Consulta guardada');
        const stop=loading(t);
        scrollTo(t);
        const r=await U.post(R.ejecutar,{id});
        stop();
        if(!r.ok){t.querySelector('.ax-a').innerHTML='<div class="alert alert-danger mb-0">No se pudo abrir la consulta.</div>';return}
        actual={...r,pregunta:r.pregunta||r.titulo};
        conversation.push({role:'user',content:actual.pregunta},{role:'assistant',content:r.mensaje||r.titulo||'Consulta completada.'});
        render(t);
    }

    function newConversation(){
        conversation=[];actual=null;
        $('iaResult').innerHTML='';
        $('axThreadHead').hidden=true;
        $('axSuggest').hidden=false;
        $('iaInput').focus();
        window.scrollTo({top:0,behavior:'smooth'});
    }

    // Preguntas de seguimiento que reutilizan el contexto de la conversación.
    function followUps(r){
        const base=r.modo==='respuesta'
            ?['¿Y comparado con el mes anterior?','Explícalo con más detalle','¿Qué me recomiendas hacer?']
            :['Resúmelo en una frase','¿Qué conclusión sacas de esto?','¿Y el mes anterior?'];
        return '<div class="ax-follow"><span>Seguir preguntando</span>'+base.map(q=>'<button type="button" data-follow="'+U.esc(q)+'">'+U.esc(q)+'</button>').join('')+'</div>';
    }
    function bindFollow(t){t.querySelectorAll('[data-follow]').forEach(b=>b.onclick=()=>ask(b.dataset.follow))}

    function resultText(r){
        const count=r.filas?.length||0;
        const title=String(r.titulo||r.pregunta||'').toLowerCase();
        if(!count)return 'No encontré registros que coincidan con tu pregunta.';
        if(/factura|saldo|pendiente/.test(title))return 'Encontré '+count+' factura'+(count===1?'':'s')+' con saldo pendiente de cobro.';
        if(/habitaci/.test(title)&&/dispon/.test(title))return 'Hay '+count+' habitacion'+(count===1?' disponible':'es disponibles')+' para consultar ahora.';
        if(/reserva/.test(title))return 'Encontré '+count+' reserva'+(count===1?'':'s')+' relacionadas con tu consulta.';
        if(/huesped|huésped|cliente/.test(title))return 'Encontré información de '+count+' registro'+(count===1?'':'s')+' de huéspedes.';
        return 'Encontré '+count+' resultado'+(count===1?'':'s')+'. Revisa primero el resumen y luego el detalle.';
    }

    function render(t){
        const r=actual,rows=r.filas||[],cols=r.columnas||[],count=rows.length;
        const box=t.querySelector('.ax-a');
        const q=s=>box.querySelector(s);
        if(r.modo==='respuesta'){
            renderDirectAnswer(r,t);
            return;
        }
        const chart=r.grafico?.tipo&&r.grafico.tipo!=='none'&&count?'<div class="ia-detail-heading"><span><i class="bi bi-bar-chart-line"></i> Visualización</span><small>Vista rápida de los datos</small></div><div class="ia-chart-box"><canvas data-chart></canvas></div>':'';
        let h='<div class="card ia-result"><div class="card-body">';
        h+='<div class="ia-result-top"><div><div class="ia-result-kicker"><i class="bi bi-check-circle-fill"></i> Consulta completada</div><h3 class="ia-result-title">'+U.esc(r.titulo||r.pregunta)+'</h3><div class="text-muted small">'+count+' '+(count===1?'registro encontrado':'registros encontrados')+' · Solo lectura</div></div><div class="d-flex gap-1 ia-result-tools"><button class="btn btn-sm btn-light" data-act="star" title="Guardar en favoritas"><i class="bi bi-star"></i></button><button class="btn btn-sm btn-light" data-act="csv" title="Descargar CSV"><i class="bi bi-filetype-csv"></i></button><button class="btn btn-sm btn-light" data-act="sql" title="Ver consulta técnica"><i class="bi bi-code-slash"></i></button></div></div>';
        h+='<div class="ia-reading"><i class="bi bi-lightbulb-fill"></i><div><strong>Lectura rápida</strong><span>'+U.esc(resultText(r))+'</span></div></div>';
        h+='<div class="ia-resumen" data-resumen hidden></div><pre class="ia-sql" data-sql hidden>'+U.esc(r.sql||'')+'</pre>'+chart;
        h+='<div class="ia-detail-heading"><span><i class="bi bi-table"></i> Detalle de resultados</span><small>'+count+' '+(count===1?'fila':'filas')+' · Desplázate para ver más</small></div>'+U.tableHtml(cols,rows);
        h+='</div></div>'+followUps(r);
        box.innerHTML=h;
        const datos={...r};
        q('[data-act="star"]').onclick=()=>favToggle(r.id);
        q('[data-act="csv"]').onclick=()=>csv(datos);
        q('[data-act="sql"]').onclick=()=>{const e=q('[data-sql]');e.hidden=!e.hidden};
        if(q('[data-chart]'))U.buildChart(q('[data-chart]'),r.grafico,cols,rows);
        bindFollow(t);
    }

    function renderDirectAnswer(r,t){
        const box=t.querySelector('.ax-a');
        const text=String(r.mensaje||r.filas?.[0]?.Respuesta||r.filas?.[0]?.respuesta||'No tengo una respuesta para esa pregunta.');
        let h='<article class="card ia-result ia-direct-result"><div class="card-body">';
        h+='<div class="ia-answer-head"><div class="ia-answer-brand"><span class="ia-answer-icon"><i class="bi bi-stars"></i></span><div><div class="ia-result-kicker"><i class="bi bi-chat-square-text-fill"></i> Respuesta del asistente</div><p class="ia-answer-subtitle">Basado en los datos de tu hotel · Solo lectura</p></div></div><div class="d-flex gap-1 ia-result-tools"><button class="btn btn-sm btn-light" data-act="copy" title="Copiar respuesta"><i class="bi bi-copy"></i></button><button class="btn btn-sm btn-light" data-act="star" title="Guardar en favoritas"><i class="bi bi-star"></i></button></div></div>';
        h+='<div class="ia-direct-answer"><div class="ia-answer-label"><i class="bi bi-lightbulb-fill"></i><span>Respuesta</span></div><div class="ia-answer-content">'+answerHtml(text)+'</div></div>';
        if(Array.isArray(r.imagenes)&&r.imagenes.length){
            h+='<section class="ia-image-results"><div class="ia-image-heading"><span><i class="bi bi-images"></i> Imágenes encontradas</span><small>Fuente abierta · abre una para ver detalles</small></div><div class="ia-image-grid">';
            r.imagenes.forEach((image)=>{
                if(!image?.url)return;
                h+='<a class="ia-image-card" href="'+U.esc(image.fuente||image.url)+'" target="_blank" rel="noopener noreferrer"><img src="'+U.esc(image.url)+'" alt="'+U.esc(image.titulo||'Imagen relacionada')+'" loading="lazy"><span><strong>'+U.esc(image.titulo||'Imagen relacionada')+'</strong><small>'+U.esc(image.licencia||'Wikimedia Commons')+'</small></span></a>';
            });
            h+='</div></section>';
        }
        h+='</div></div>'+followUps(r);
        box.innerHTML=h;
        box.querySelector('[data-act="star"]').onclick=()=>favToggle(r.id);
        const copy=box.querySelector('[data-act="copy"]');
        copy.onclick=async()=>{try{await navigator.clipboard.writeText(text);copy.innerHTML='<i class="bi bi-check2"></i>'}catch(e){}};
        bindFollow(t);
    }

    function answerHtml(raw){
        let text=U.esc(String(raw).replace(/\r\n?/g,'\n').trim());
        // Algunos proveedores devuelven tablas Markdown en una sola línea.
        text=text.replace(/\s*\|\s*/g,' <span class="ia-answer-separator">·</span> ');
        const inline=(value)=>value
            .replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>')
            .replace(/__(.+?)__/g,'<strong>$1</strong>')
            .replace(/`([^`]+)`/g,'<code>$1</code>')
            .replace(/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/g,'<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
        const blocks=text.split(/\n{2,}/).filter(Boolean);
        let html='';
        blocks.forEach(block=>{
            const lines=block.split('\n').map(line=>line.trim()).filter(Boolean);
            const list=lines.filter(line=>/^[-*•]\s+/.test(line));
            if(list.length===lines.length&&list.length){
                html+='<ul>'+list.map(line=>'<li>'+inline(line.replace(/^[-*•]\s+/,'').trim())+'</li>').join('')+'</ul>';
                return;
            }
            html+='<p>'+inline(lines.join('<br>'))+'</p>';
        });
        return html||'<p>'+inline(text)+'</p>';
    }

    async function summary(t){
        const e=t?.querySelector('[data-resumen]');
        if(!e)return;
        e.hidden=false;
        e.innerHTML='<i class="bi bi-stars"></i><div><strong>Resumen de la IA</strong><span>Preparando una explicación sencilla…</span></div>';
        const r=await U.post(R.resumir,{pregunta:actual.pregunta,columnas:actual.columnas,filas:actual.filas});
        if(r.ok)e.innerHTML='<i class="bi bi-stars"></i><div><strong>Resumen de la IA</strong><span>'+U.esc(r.resumen)+'</span></div>';
    }

    function csv(actual){
        const f=document.createElement('form');f.method='POST';f.action=R.csv;f.target='_blank';
        const add=(n,v)=>{const i=document.createElement('input');i.type='hidden';i.name=n;i.value=v;f.appendChild(i)};
        add('_token',document.querySelector('meta[name=csrf-token]').content);
        actual.columnas.forEach(c=>add('columnas[]',c));
        actual.filas.forEach((r,i)=>actual.columnas.forEach(c=>add('filas['+i+']['+c+']',r[c]??'')));
        document.body.appendChild(f);f.submit();f.remove();
    }

    async function favToggle(id){if(id)await U.post(R.favorito,{id});load()}
    async function remove(id){if(confirm('¿Eliminar esta consulta?')){await U.post(R.borrar,{id});load()}}
    function openConfig(){load();configModal.show()}
    async function saveConfig(close=true){const m=$('cfgMsg');m.textContent='Guardando…';const key=$('cfgKey').dataset.masked==='1'?'':$('cfgKey').value;const imageKey=$('cfgUnsplashKey').dataset.masked==='1'?'':$('cfgUnsplashKey').value;const r=await U.post(R.config,{provider:$('cfgProvider').value,base_url:$('cfgBaseUrl').value,model:$('cfgModel').value,api_key:key,image_api_key:imageKey,use_resumen:$('cfgResumen').checked?1:0});m.textContent=r.ok?'Guardado correctamente.':(r.mensaje||'Error');if(r.ok){await load();if(close)setTimeout(()=>configModal.hide(),500)}return r}
    async function testConfig(){const saved=await saveConfig(false);if(!saved.ok)return;$('cfgMsg').textContent='Probando conexión…';const r=await U.post(R.probar,{});$('cfgMsg').textContent=r.mensaje||'Sin respuesta'}
    async function quickSave(){if(!$('iaQuickKey').value.trim())return;const r=await U.post(R.config,{provider:'gemini',base_url:'https://generativelanguage.googleapis.com/v1beta/openai',model:'gemini-3.8-flash',api_key:$('iaQuickKey').value.trim(),use_resumen:1});if(r.ok){$('iaQuickKey').value='';load()}}
    async function openSchema(){schemaModal.show();$('iaSchemaBox').textContent=(await U.get(R.esquema)).esquema||'No disponible.'}
})();
