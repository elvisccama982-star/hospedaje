(function(){
    'use strict';

    const headers=()=>({'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||'','X-Requested-With':'XMLHttpRequest'});
    async function post(url,body){const r=await fetch(url,{method:'POST',headers:headers(),body:JSON.stringify(body||{})});let d={};try{d=await r.json()}catch(_){}d.ok=d.ok!==false&&r.ok;return d}
    async function get(url){const r=await fetch(url,{headers:headers()});return r.json()}
    const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const num=v=>typeof v==='number'?new Intl.NumberFormat('es-PE',{maximumFractionDigits:2}).format(v):esc(v);
    const labels={id:'ID',numero:'Número',fecha:'Fecha',total:'Total',saldo:'Saldo pendiente',precio:'Precio por noche',monto:'Monto',importe:'Importe',ingreso:'Ingresos',pago:'Pagos',estado:'Estado',nombre:'Nombre',habitacion:'Habitación',tipo:'Tipo',capacidad:'Capacidad',piso:'Piso',check_in:'Llegada',check_out:'Salida',created_at:'Fecha de registro'};
    const label=c=>labels[String(c).toLowerCase()]||String(c||'').replaceAll('_',' ').replace(/\b\w/g,x=>x.toUpperCase());
    const colClass=(c,i,rows)=>{
        const key=String(c||'').toLowerCase();
        if(i===0)return 'ia-col-primary';
        if(/total|saldo|precio|monto|ingreso|pago|importe/.test(key))return 'ia-col-money';
        if(/estado|status/.test(key))return 'ia-col-status';
        if(rows.some(row=>typeof row[c]==='number'))return 'ia-col-number';
        return 'ia-col-text';
    };
    const dateValue=(c,v)=>typeof v==='string'&&/^(\d{4})-(\d{2})-(\d{2})/.test(v)&&/(fecha|date|check|cread)/i.test(c)?v.slice(8,10)+'/'+v.slice(5,7)+'/'+v.slice(0,4):v;
    const cell=(c,v)=>{
        v=dateValue(c,v);
        if(v==null||v==='')return '<span class="text-muted">—</span>';
        if(typeof v==='number')return /(total|saldo|precio|monto|ingreso|pago|importe)/i.test(c)?'<span class="ia-money">S/ '+new Intl.NumberFormat('es-PE',{minimumFractionDigits:2}).format(v)+'</span>':num(v);
        if(/estado|status/i.test(c)){
            const value=String(v),key=value.toLowerCase(),tone=/dispon|confirm|pagad|limpi|activa|complet/.test(key)?'success':/ocup|cancel|venc|bloque|inactiv|pendiente/.test(key)?'danger':'neutral';
            return '<span class="ia-status-pill ia-status-'+tone+'"><i class="bi bi-circle-fill"></i>'+esc(value)+'</span>';
        }
        return esc(v);
    };
    function tableHtml(cols,rows){
        if(!cols?.length)return '';
        let h='<div class="ia-table-wrap"><table class="table table-hover align-middle mb-0"><thead><tr>'+cols.map((c,i)=>'<th class="'+colClass(c,i,rows)+'">'+esc(label(c))+'</th>').join('')+'</tr></thead><tbody>';
        h+=rows?.length?rows.map(r=>'<tr>'+cols.map((c,i)=>'<td class="'+colClass(c,i,rows)+'">'+cell(c,r[c])+'</td>').join('')+'</tr>').join(''):'<tr><td colspan="'+cols.length+'" class="text-center text-muted py-3">Sin resultados</td></tr>';
        return h+'</tbody></table></div>';
    }
    function buildChart(canvas,g,cols,rows){
        if(!canvas||!window.Chart||!g||g.tipo==='none'||!rows?.length)return;
        if(canvas._chart)canvas._chart.destroy();
        const x=g.x||cols[0],y=g.y||cols[1];
        canvas._chart=new Chart(canvas.getContext('2d'),{type:g.tipo==='pie'?'pie':g.tipo==='line'?'line':'bar',data:{labels:rows.map(r=>String(r[x])),datasets:[{label:label(y),data:rows.map(r=>Number(r[y])||0),backgroundColor:'#75b900',borderColor:'#4f8500',borderWidth:2,tension:.3}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:g.tipo==='pie'}}}});
    }
    window.IAUtil={post,get,esc,tableHtml,buildChart};
})();
