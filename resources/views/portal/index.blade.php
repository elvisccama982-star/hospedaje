@extends('layouts.portal')

@section('title', 'Reserva en '.$empresa->nombre)

@section('content')
@php
    $adultos = max(1, (int) request('adultos', 1));
    $noches = max(1, \Carbon\Carbon::parse($checkin)->diffInDays(\Carbon\Carbon::parse($checkout)));
    $fotosPorTipo = $habitaciones->filter(fn ($item) => filled($item->foto_path))->groupBy('tipo_habitacion_id')->map(fn ($items) => $items->first()->foto_path);
    $fotoGeneral = $habitaciones->first(fn ($item) => filled($item->foto_path))?->foto_path;
@endphp

<header class="top">
    <div class="wrap">
        <a class="brand" href="{{ route('portal.index', $empresa->slug) }}" aria-label="Ir al inicio de {{ $empresa->nombre }}">
            <span class="mark"><svg class="i"><use href="#bed"></use></svg></span>
            <span class="brand-copy"><strong>{{ $empresa->nombre }}</strong><small>Reserva directa</small></span>
        </a>
        <nav class="top-nav" aria-label="Navegación de reserva">
            <a class="top-link is-active" href="#rooms">Habitaciones</a>
            <a class="top-link" href="#favorites" data-portal-filter="favorites"><svg class="i"><use href="#heart"></use></svg>Favoritos <span class="favorite-count" id="favorite_count" hidden>0</span></a>
            <span class="secure-chip"><svg class="i"><use href="#sh"></use></svg><span>Reserva segura</span></span>
            <a class="top-action" href="#rooms">Reservar ahora <svg class="i"><use href="#ar"></use></svg></a>
        </nav>
    </div>
</header>

<div class="wrap">
    @if(session('ok'))
        <div class="portal-notice success"><svg class="i"><use href="#ck"></use></svg><span>{{ session('ok') }}</span></div>
    @endif
    @if($errors->any())
        <div class="portal-notice error"><span>!</span><span>{{ $errors->first() }}</span></div>
    @endif

    <form method="GET" action="{{ route('portal.index', $empresa->slug) }}" class="search" id="availability-search" role="search" aria-label="Buscar disponibilidad">
        <div class="field date-field">
            <span>Entrada</span>
            <button class="date-trigger" type="button" id="checkin_trigger" aria-haspopup="dialog" aria-expanded="false"><strong id="checkin_display">{{ \Carbon\Carbon::parse($checkin)->format('d/m/Y') }}</strong><svg class="i" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M8 2v4M16 2v4M3 9h18"></path></svg></button>
            <input type="hidden" id="portal_checkin" name="fecha_checkin" value="{{ $checkin }}">
            <div class="date-popover" id="checkin_picker" role="dialog" aria-label="Seleccionar fecha de entrada" hidden></div>
        </div>
        <div class="field date-field">
            <span>Salida</span>
            <button class="date-trigger" type="button" id="checkout_trigger" aria-haspopup="dialog" aria-expanded="false"><strong id="checkout_display">{{ \Carbon\Carbon::parse($checkout)->format('d/m/Y') }}</strong><svg class="i" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M8 2v4M16 2v4M3 9h18"></path></svg></button>
            <input type="hidden" id="portal_checkout" name="fecha_checkout" value="{{ $checkout }}">
            <div class="date-popover" id="checkout_picker" role="dialog" aria-label="Seleccionar fecha de salida" hidden></div>
        </div>
        <div class="field g"><span class="lbl">Huéspedes</span><div class="stepper"><button type="button" id="guest_minus" aria-label="Reducir huéspedes"><svg class="i"><use href="#mi"></use></svg></button><output id="guest_count" aria-live="polite">{{ $adultos }} {{ $adultos === 1 ? 'adulto' : 'adultos' }}</output><button type="button" id="guest_plus" aria-label="Aumentar huéspedes"><svg class="i"><use href="#pl"></use></svg></button></div><input type="hidden" name="adultos" id="search_adultos" value="{{ $adultos }}"></div>
        <button class="go" type="submit"><svg class="i"><use href="#srch"></use></svg>Ver disponibilidad</button>
    </form>

    <section class="trust-grid" aria-label="Beneficios de reservar directamente">
        <div class="trust-item"><span><svg class="i"><use href="#ck"></use></svg></span><div><strong>Confirmación rápida</strong><small>Recibe tu código al instante</small></div></div>
        <div class="trust-item"><span><svg class="i"><use href="#sh"></use></svg></span><div><strong>Datos protegidos</strong><small>Tu información viaja segura</small></div></div>
        <div class="trust-item"><span><svg class="i"><use href="#tag"></use></svg></span><div><strong>Precio directo</strong><small>Sin comisiones intermediarias</small></div></div>
    </section>

    <main class="layout" id="rooms">
        <aside class="portal-side-rail" aria-label="Información del hospedaje">
            <article class="side-card side-card-main">
                <span class="side-card-kicker"><svg class="i"><use href="#star"></use></svg> TU ESTADÍA</span>
                <h3>Todo listo para recibirte</h3>
                <p>Reserva directamente con {{ $empresa->nombre }} y recibe atención personalizada durante tu visita.</p>
                <div class="side-stat"><strong>{{ $habitaciones->count() }}</strong><span>habitaciones para revisar<br>según tus fechas</span></div>
            </article>
            <article class="side-card side-card-list">
                <strong class="side-list-title">Incluido en tu reserva</strong>
                <span><svg class="i"><use href="#ck"></use></svg> Confirmación inmediata</span>
                <span><svg class="i"><use href="#sh"></use></svg> Datos protegidos</span>
                <span><svg class="i"><use href="#heart"></use></svg> Atención del hospedaje</span>
            </article>
            @if($empresa->telefono || $empresa->email)
                <article class="side-card side-contact">
                    <strong>¿Necesitas ayuda?</strong>
                    @if($empresa->telefono)<a href="tel:{{ $empresa->telefono }}"><svg class="i"><use href="#tag"></use></svg>{{ $empresa->telefono }}</a>@endif
                    @if($empresa->email)<a href="mailto:{{ $empresa->email }}"><svg class="i"><use href="#sh"></use></svg>{{ $empresa->email }}</a>@endif
                </article>
            @endif
        </aside>
        <section>
            <div class="head"><div><span class="section-kicker">RESERVA DIRECTA</span><h2>Habitaciones del hospedaje</h2><p id="results_meta">{{ $habitaciones->count() }} {{ $habitaciones->count() === 1 ? 'opción' : 'opciones' }} para {{ $adultos }} {{ $adultos === 1 ? 'huésped' : 'huéspedes' }} · {{ $noches }} {{ $noches === 1 ? 'noche' : 'noches' }}</p></div><strong class="results-total" id="results_total">{{ $habitaciones->count() }} opciones</strong></div>
            <div class="tools">
                <div class="chips" id="room_filters" role="tablist" aria-label="Filtrar habitaciones">
                    <button class="chip" type="button" data-type="all" aria-pressed="true">Todas</button>
                    @foreach($habitaciones->pluck('tipo.nombre')->filter()->unique()->values() as $tipo)
                        <button class="chip" type="button" data-type="{{ \Illuminate\Support\Str::slug($tipo) }}" aria-pressed="false">{{ $tipo }}</button>
                    @endforeach
                    <button class="chip" type="button" data-type="favorites" aria-pressed="false" id="favorites"><svg class="i"><use href="#heart"></use></svg> Favoritos</button>
                </div>
                <div class="sort-control">
                    <span>Ordenar</span>
                    <div class="sort-picker" id="sort_picker">
                        <button class="sort-trigger" type="button" id="sort_toggle" aria-haspopup="listbox" aria-expanded="false"><span id="sort_current">Recomendadas</span><svg class="i" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></button>
                        <div class="sort-options" id="sort_options" role="listbox" aria-label="Ordenar habitaciones" hidden>
                            <button type="button" role="option" aria-selected="true" data-sort-value="recommended">Recomendadas</button>
                            <button type="button" role="option" aria-selected="false" data-sort-value="low">Precio menor</button>
                            <button type="button" role="option" aria-selected="false" data-sort-value="high">Precio mayor</button>
                        </div>
                        <select id="room_sort" class="sort-native" tabindex="-1" aria-hidden="true"><option value="recommended">Recomendadas</option><option value="low">Precio menor</option><option value="high">Precio mayor</option></select>
                    </div>
                </div>
            </div>

            @if($habitaciones->isEmpty())
                <div class="empty"><strong>No hay habitaciones para esta capacidad</strong><span>Prueba con menos huéspedes para ver más opciones.</span></div>
            @else
                <div class="grid" id="room_grid">
                    @foreach($habitaciones as $habitacion)
                        @php
                            $fotoPropia = $habitacion->foto_path ? \Illuminate\Support\Facades\Storage::url($habitacion->foto_path) : null;
                            $fotoReferencia = !$fotoPropia ? ($fotosPorTipo->get($habitacion->tipo_habitacion_id) ?: $fotoGeneral) : null;
                            $foto = $fotoPropia ?: ($fotoReferencia ? \Illuminate\Support\Facades\Storage::url($fotoReferencia) : null);
                            $tipo = $habitacion->tipo->nombre ?? 'Alojamiento';
                            $amenidades = collect($habitacion->amenidades ?: [])->take(3);
                        @endphp
                        <article class="room" data-room-id="{{ $habitacion->id }}" data-room-type="{{ \Illuminate\Support\Str::slug($tipo) }}" data-room-price="{{ $habitacion->precio_noche }}" data-room-description="{{ $habitacion->descripcion ?: 'Un espacio cómodo y preparado para que disfrutes tu estadía.' }}" data-room-photo="{{ $foto ?: '' }}" data-room-state="{{ $habitacion->estado }}" data-room-bookings='@json($ocupaciones[$habitacion->id] ?? [])'>
                            <a class="pick" href="{{ route('portal.habitacion', [$empresa->slug, $habitacion->id]) }}?fecha_checkin={{ urlencode($checkin) }}&fecha_checkout={{ urlencode($checkout) }}&adultos={{ $adultos }}" data-room-select="{{ $habitacion->id }}">
                                <div class="media">
                                    @if($foto)<img src="{{ $foto }}" alt="{{ $fotoPropia ? 'Habitación '.$habitacion->numero : 'Imagen referencial de habitación '.$habitacion->numero }}" loading="lazy">@if($fotoReferencia)<span class="media-reference"><svg class="i"><use href="#star"></use></svg> Imagen referencial</span>@endif @else<div class="media-placeholder"><span class="placeholder-kicker"><svg class="i"><use href="#bed"></use></svg> {{ $tipo }}</span><strong>Habitación {{ $habitacion->numero }}</strong><small>Agrega fotos desde el panel</small></div>@endif
                                    <span class="tag room-availability-tag"><svg class="i"><use href="#ck"></use></svg><span class="room-availability-label">Disponible</span></span>
                                </div>
                                <div class="info"><div class="row"><strong>Habitación {{ $habitacion->numero }}</strong><span class="rate">Desde</span></div><p class="sub">{{ $tipo }} · hasta {{ $habitacion->capacidad }} {{ $habitacion->capacidad === 1 ? 'persona' : 'personas' }}</p><div class="am">@forelse($amenidades as $amenidad)<span>{{ str_replace('_', ' ', ucfirst($amenidad)) }}</span>@empty<span>Estadía cómoda</span>@endforelse</div><div class="price"><strong>S/ {{ number_format($habitacion->precio_noche, 2) }}</strong> <span>por noche</span></div></div>
                            </a>
                            <button class="fav" type="button" data-favorite="{{ $habitacion->id }}" aria-pressed="false" aria-label="Agregar habitación {{ $habitacion->numero }} a favoritos"><svg class="i"><use href="#heart"></use></svg></button>
                        </article>
                    @endforeach
                </div>
                <div class="empty favorites-empty" id="favorites_empty" hidden><strong>Aún no tienes favoritos</strong><span>Presiona el corazón de una habitación para guardarla.</span></div>
            @endif
        </section>

        <aside class="panel" id="panel" aria-label="Tu reserva">
            <div class="panel-label">TU RESERVA</div><h3>Completa tus datos</h3>
            <div class="sel" id="selected_room"><span>Selecciona una habitación para continuar.</span></div>
            <div class="dates"><span><small>Entrada</small><b id="date_preview_in">{{ \Carbon\Carbon::parse($checkin)->format('d/m/Y') }}</b></span><svg class="i"><use href="#ar"></use></svg><span style="text-align:right"><small>Salida</small><b id="date_preview_out">{{ \Carbon\Carbon::parse($checkout)->format('d/m/Y') }}</b></span></div>
            <ul class="sum" id="reservation_summary"><li><span>Selecciona una habitación</span><span>—</span></li></ul>
            <form method="POST" action="{{ route('portal.reservar', $empresa->slug) }}" id="reservation_form">
                @csrf
                <input type="hidden" name="habitacion_id" id="booking_room_id"><input type="hidden" name="fecha_checkin" id="booking_checkin" value="{{ $checkin }}"><input type="hidden" name="fecha_checkout" id="booking_checkout" value="{{ $checkout }}"><input type="hidden" name="adultos" id="booking_adultos" value="{{ $adultos }}"><input type="hidden" name="ninos" value="0">
                <div class="fg"><div><label for="nombres">Nombres *</label><input id="nombres" name="nombres" value="{{ old('nombres') }}" required autocomplete="given-name"></div><div><label for="apellidos">Apellidos *</label><input id="apellidos" name="apellidos" value="{{ old('apellidos') }}" required autocomplete="family-name"></div><div class="w"><label for="email">Correo electrónico *</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></div><div><label for="telefono">Teléfono</label><input id="telefono" name="telefono" value="{{ old('telefono') }}" autocomplete="tel"></div><div><label for="documento_numero">Documento *</label><input id="documento_numero" name="documento_numero" value="{{ old('documento_numero') }}" required inputmode="numeric"></div></div>
                <button class="book" type="submit" id="book" disabled>Selecciona una habitación</button>
            </form>
            <p class="safe"><svg class="i"><use href="#sh"></use></svg>Pagas en el hotel. Cancelación gratuita hasta 24 h antes.</p>
        </aside>
    </main>
    <footer>{{ $empresa->nombre }} · Reserva directa y segura</footer>
</div>
<div class="mobile-booking-bar" id="mobile_booking_bar"><div><strong id="mobile_total">Selecciona una habitación</strong><small id="mobile_room">Tu reserva aparecerá aquí</small></div><button type="button" id="mobile_continue">Continuar</button></div>

<div class="room-detail-modal" id="room_detail_modal" hidden aria-hidden="true">
    <div class="room-detail-backdrop" data-detail-close></div>
    <section class="room-detail-dialog" role="dialog" aria-modal="true" aria-labelledby="detail_title">
        <button class="room-detail-close" type="button" data-detail-close aria-label="Cerrar detalle"><svg class="i"><use href="#cl"></use></svg></button>
        <div class="detail-gallery" id="detail_gallery">
            <div class="detail-gallery-main"><div class="detail-gallery-placeholder"><svg class="i"><use href="#bed"></use></svg><span>Habitación</span></div></div>
            <div class="detail-gallery-tile"><span>Tu habitación</span></div><div class="detail-gallery-tile"><span>Espacio cómodo</span></div><div class="detail-gallery-tile"><span>Detalles del alojamiento</span></div><div class="detail-gallery-tile"><span>Ver disponibilidad</span></div>
        </div>
        <div class="detail-layout">
            <div class="detail-copy">
                <div class="detail-copy-top"><div><span class="section-kicker">RESERVA DIRECTA</span><h2 id="detail_title">Habitación</h2><p id="detail_subtitle">Alojamiento · capacidad disponible</p></div><button class="detail-share" type="button"><svg class="i"><use href="#sh"></use></svg> Compartir</button></div>
                <div class="detail-rating-row"><span class="detail-rating-stars">★★★★★</span><strong>4.9</strong><span>· Hospedaje recomendado</span></div>
                <div class="detail-host"><span class="detail-host-icon"><svg class="i"><use href="#sh"></use></svg></span><div><strong>Una estadía cómoda y segura</strong><small>Reserva directamente con {{ $empresa->nombre }}</small></div></div>
                <div class="detail-description"><h3>Sobre este alojamiento</h3><p id="detail_description">Un espacio cómodo y preparado para tu estadía.</p></div>
                <div class="detail-amenities"><h3>Lo que ofrece</h3><div id="detail_amenities"></div></div>
            </div>
            <aside class="detail-reserve-card">
                <div class="detail-price"><strong id="detail_price">S/ 0.00</strong><span>por noche</span></div>
                <div class="detail-reserve-dates"><span><small>Entrada</small><b id="detail_checkin">—</b></span><span><small>Salida</small><b id="detail_checkout">—</b></span></div>
                <div class="detail-reserve-guests"><small>Huéspedes</small><strong id="detail_guests">1 adulto</strong></div>
                <div class="detail-reserve-total"><span>Total estimado</span><strong id="detail_total">S/ 0.00</strong></div>
                <button class="detail-reserve-button" type="button" id="detail_reserve_button">Reservar esta habitación</button>
                <small class="detail-safe"><svg class="i"><use href="#sh"></use></svg>No se hará ningún cargo por el momento</small>
            </aside>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded',function(){
const ci=document.getElementById('portal_checkin'),co=document.getElementById('portal_checkout'),ciDisplay=document.getElementById('checkin_display'),coDisplay=document.getElementById('checkout_display'),sa=document.getElementById('search_adultos'),gc=document.getElementById('guest_count'),bi=document.getElementById('booking_checkin'),bo=document.getElementById('booking_checkout'),ba=document.getElementById('booking_adultos');
const rooms=[...document.querySelectorAll('.room[data-room-id]')],filters=[...document.querySelectorAll('[data-type]')],favs=[...document.querySelectorAll('[data-favorite]')],favoriteCount=document.getElementById('favorite_count'),layout=document.getElementById('rooms'),panel=document.getElementById('panel'),detailModal=document.getElementById('room_detail_modal'),detailGallery=document.getElementById('detail_gallery'),detailTitle=document.getElementById('detail_title'),detailSubtitle=document.getElementById('detail_subtitle'),detailDescription=document.getElementById('detail_description'),detailAmenities=document.getElementById('detail_amenities'),detailPrice=document.getElementById('detail_price'),detailCheckin=document.getElementById('detail_checkin'),detailCheckout=document.getElementById('detail_checkout'),detailGuests=document.getElementById('detail_guests'),detailTotal=document.getElementById('detail_total'),detailReserveButton=document.getElementById('detail_reserve_button'),selectedBox=document.getElementById('selected_room'),rid=document.getElementById('booking_room_id'),summary=document.getElementById('reservation_summary'),book=document.getElementById('book'),grid=document.getElementById('room_grid'),favEmpty=document.getElementById('favorites_empty'),meta=document.getElementById('results_meta'),totalLabel=document.getElementById('results_total'),sort=document.getElementById('room_sort'),sortToggle=document.getElementById('sort_toggle'),sortOptions=document.getElementById('sort_options'),sortCurrent=document.getElementById('sort_current'),sortPicker=document.getElementById('sort_picker'),mobileBar=document.getElementById('mobile_booking_bar'),mobileTotal=document.getElementById('mobile_total'),mobileRoom=document.getElementById('mobile_room');
const key='portal_favorites_{{ $empresa->slug }}';let favorites=[];let current='all';let selected=null;try{const saved=JSON.parse(localStorage.getItem(key)||'[]');favorites=Array.isArray(saved)?saved.map(String):[]}catch(error){favorites=[]}
function closeSort(){sortOptions?.setAttribute('hidden','');sortToggle?.setAttribute('aria-expanded','false')};sortToggle?.addEventListener('click',()=>{const open=sortToggle.getAttribute('aria-expanded')==='true';if(open)closeSort();else{sortOptions.removeAttribute('hidden');sortToggle.setAttribute('aria-expanded','true')}});sortOptions?.querySelectorAll('[data-sort-value]').forEach(option=>option.addEventListener('click',()=>{sort.value=option.dataset.sortValue;sortCurrent.textContent=option.textContent.trim();sortOptions.querySelectorAll('[data-sort-value]').forEach(item=>item.setAttribute('aria-selected',item===option?'true':'false'));closeSort();apply()}));document.addEventListener('click',event=>{if(sortPicker&&!sortPicker.contains(event.target))closeSort()});
const money=n=>'S/ '+Number(n).toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2}),dateText=v=>v?new Date(v+'T00:00:00').toLocaleDateString('es-PE',{day:'2-digit',month:'2-digit',year:'numeric'}):'—',nights=()=>Math.max(1,Math.round((new Date(co.value+'T00:00:00')-new Date(ci.value+'T00:00:00'))/86400000));
const monthNames=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'],weekDays=['DO','LU','MA','MI','JU','VI','SA'];let openCalendar=null;
const isoDate=date=>{const y=date.getFullYear(),m=String(date.getMonth()+1).padStart(2,'0'),d=String(date.getDate()).padStart(2,'0');return y+'-'+m+'-'+d},dateFromIso=value=>value?new Date(value+'T00:00:00'):new Date();
function closeCalendars(){document.querySelectorAll('.date-popover').forEach(picker=>picker.hidden=true);document.querySelectorAll('.date-trigger').forEach(trigger=>trigger.setAttribute('aria-expanded','false'));openCalendar=null}
function renderCalendar(input,picker,trigger){
    const selected=dateFromIso(input.value),cursor=picker._cursor||new Date(selected.getFullYear(),selected.getMonth(),1),minimum=input===co?(ci.value?new Date(ci.value+'T00:00:00'):new Date()):new Date();
    if(input===co)minimum.setDate(minimum.getDate()+1);
    const first=new Date(cursor.getFullYear(),cursor.getMonth(),1),startOffset=first.getDay(),today=isoDate(new Date());
    picker.replaceChildren();
    const head=document.createElement('div');head.className='calendar-head';
    const title=document.createElement('strong');title.textContent=monthNames[cursor.getMonth()]+' de '+cursor.getFullYear();head.appendChild(title);
    const nav=document.createElement('div');nav.className='calendar-nav';
    const previous=document.createElement('button');previous.type='button';previous.textContent='‹';previous.setAttribute('aria-label','Mes anterior');previous.onclick=()=>{picker._cursor=new Date(cursor.getFullYear(),cursor.getMonth()-1,1);renderCalendar(input,picker,trigger)};
    const next=document.createElement('button');next.type='button';next.textContent='›';next.setAttribute('aria-label','Mes siguiente');next.onclick=()=>{picker._cursor=new Date(cursor.getFullYear(),cursor.getMonth()+1,1);renderCalendar(input,picker,trigger)};
    nav.append(previous,next);head.appendChild(nav);
    const grid=document.createElement('div');grid.className='calendar-grid';
    weekDays.forEach(day=>{const label=document.createElement('span');label.className='calendar-weekday';label.textContent=day;grid.appendChild(label)});
    for(let index=0;index<42;index++){
        const day=new Date(cursor.getFullYear(),cursor.getMonth(),1-startOffset+index),value=isoDate(day),muted=day.getMonth()!==cursor.getMonth(),disabled=day<minimum;
        const button=document.createElement('button');button.type='button';button.className='calendar-day'+(muted?' is-muted':'')+(value===today?' is-today':'')+(value===input.value?' is-selected':'');button.dataset.calendarDate=value;button.textContent=day.getDate();button.disabled=disabled;
        if(!disabled)button.onclick=()=>{input.value=value;input.dispatchEvent(new Event('change',{bubbles:true}));closeCalendars()};
        grid.appendChild(button);
    }
    const footer=document.createElement('div');footer.className='calendar-footer';
    const todayButton=document.createElement('button');todayButton.type='button';todayButton.textContent='Hoy';todayButton.onclick=()=>{const todayValue=isoDate(new Date()),minValue=isoDate(minimum);input.value=todayValue<minValue?minValue:todayValue;input.dispatchEvent(new Event('change',{bubbles:true}));closeCalendars()};
    const clearButton=document.createElement('button');clearButton.type='button';clearButton.textContent='Borrar';clearButton.onclick=()=>{input.value='';input.dispatchEvent(new Event('change',{bubbles:true}));closeCalendars()};
    footer.append(todayButton,clearButton);picker.append(head,grid,footer);
}
function connectCalendar(inputId,pickerId,triggerId){const input=document.getElementById(inputId),picker=document.getElementById(pickerId),trigger=document.getElementById(triggerId);trigger?.addEventListener('click',event=>{event.stopPropagation();if(openCalendar===picker){closeCalendars();return}closeCalendars();picker._cursor=new Date(dateFromIso(input.value).getFullYear(),dateFromIso(input.value).getMonth(),1);renderCalendar(input,picker,trigger);picker.hidden=false;trigger.setAttribute('aria-expanded','true');openCalendar=picker});picker?.addEventListener('click',event=>event.stopPropagation())}
connectCalendar('portal_checkin','checkin_picker','checkin_trigger');connectCalendar('portal_checkout','checkout_picker','checkout_trigger');document.addEventListener('click',closeCalendars);
function updateGuests(){const n=Number(sa.value);gc.textContent=n+' '+(n===1?'adulto':'adultos');ba.value=n}
function updateDates(){if(ci.value){co.min=ci.value;if(co.value<=ci.value){const next=new Date(ci.value+'T00:00:00');next.setDate(next.getDate()+1);co.value=next.toISOString().slice(0,10)}}if(ciDisplay)ciDisplay.textContent=dateText(ci.value);if(coDisplay)coDisplay.textContent=dateText(co.value);bi.value=ci.value;bo.value=co.value;document.getElementById('date_preview_in').textContent=dateText(ci.value);document.getElementById('date_preview_out').textContent=dateText(co.value)}
function paintFavs(){favs.forEach(b=>{const active=favorites.includes(String(b.dataset.favorite)),room=b.closest('.room'),name=room?.querySelector('.row strong')?.textContent.trim()||'esta habitación';b.classList.toggle('is-saved',active);b.setAttribute('aria-pressed',active?'true':'false');b.setAttribute('aria-label',(active?'Quitar ':'Agregar ')+name+' '+(active?'de ':'a ')+'favoritos');b.title=active?'Quitar de favoritos':'Agregar a favoritos'});if(favoriteCount){favoriteCount.textContent=String(favorites.length);favoriteCount.hidden=!favorites.length}}
function toggleFavorite(button){const id=String(button.dataset.favorite);favorites=favorites.includes(id)?favorites.filter(x=>x!==id):[...favorites,id];try{localStorage.setItem(key,JSON.stringify(favorites))}catch(error){}paintFavs();if(current==='favorites')apply()}
function roomBookings(room){try{return JSON.parse(room.dataset.roomBookings||'[]')}catch(error){return[]}}
function roomAvailable(room){if(room.dataset.roomState==='mantenimiento')return false;const inDate=ci.value,outDate=co.value;if(!inDate||!outDate||outDate<=inDate)return false;return !roomBookings(room).some(booking=>inDate<booking.checkout&&outDate>booking.checkin)}
function paintAvailability(){rooms.forEach(room=>{const available=roomAvailable(room),tag=room.querySelector('.room-availability-tag'),label=room.querySelector('.room-availability-label');room.classList.toggle('is-unavailable',!available);room.dataset.available=available?'true':'false';if(tag){tag.classList.toggle('is-unavailable',!available);const icon=tag.querySelector('use');if(icon)icon.setAttribute('href',available?'#ck':'#cl')}if(label)label.textContent=available?'Disponible':'No disponible'})}
function closeDetail(){if(!detailModal)return;detailModal.hidden=true;detailModal.setAttribute('aria-hidden','true');document.body.classList.remove('detail-open')}
function openDetail(room){if(!detailModal||!room)return;selected=room;const title=room.querySelector('.row strong')?.textContent.trim()||'Habitación',subtitle=room.querySelector('.sub')?.textContent.trim()||'Alojamiento',price=Number(room.dataset.roomPrice||0),photo=room.dataset.roomPhoto||'',description=room.dataset.roomDescription||'Un espacio cómodo y preparado para tu estadía.';detailTitle.textContent=title;detailSubtitle.textContent=subtitle;detailDescription.textContent=description;detailPrice.textContent=money(price);detailCheckin.textContent=dateText(ci.value);detailCheckout.textContent=dateText(co.value);detailGuests.textContent=sa.value+' '+(Number(sa.value)===1?'adulto':'adultos');detailTotal.textContent=money(price*nights());detailAmenities.replaceChildren(...[...room.querySelectorAll('.am span')].map(item=>{const span=document.createElement('span');span.textContent=item.textContent;return span}));const main=detailGallery.querySelector('.detail-gallery-main');main.replaceChildren();if(photo){const image=document.createElement('img');image.src=photo;image.alt=title;main.appendChild(image)}else{const placeholder=document.createElement('div');placeholder.className='detail-gallery-placeholder';placeholder.innerHTML='<svg class="i"><use href="#bed"></use></svg><span>Habitación</span>';main.appendChild(placeholder)}detailGallery.querySelectorAll('.detail-gallery-tile').forEach((tile,index)=>{tile.style.backgroundImage='';tile.querySelector('span').textContent=['Tu habitación','Espacio cómodo','Detalles del alojamiento','Ver disponibilidad'][index]});detailModal.hidden=false;detailModal.setAttribute('aria-hidden','false');document.body.classList.add('detail-open')}
function choose(room){selected=room;layout?.classList.add('has-room-selected');rooms.forEach(r=>{const active=r===room;r.classList.toggle('on',active);r.querySelector('[data-room-select]')?.setAttribute('aria-pressed',active?'true':'false')});if(!room){rid.value='';selectedBox.innerHTML='<span>Selecciona una habitación para continuar.</span>';summary.innerHTML='<li><span>Selecciona una habitación</span><span>—</span></li>';book.disabled=true;book.textContent='Selecciona una habitación';mobileBar?.classList.remove('show');return}const price=Number(room.dataset.roomPrice),total=price*nights();rid.value=room.dataset.roomId;selectedBox.innerHTML='<span class="selected-dot"><svg class="i"><use href="#bed"></use></svg></span><span><b>'+room.querySelector('.row strong').textContent+'</b><small>'+money(price)+' por noche</small></span>';summary.innerHTML='<li><span>'+money(price)+' × '+nights()+' '+(nights()===1?'noche':'noches')+'</span><span>'+money(total)+'</span></li><li><span>Impuestos y cargos</span><span>Incluidos</span></li><li class="t"><span>Total</span><span>'+money(total)+'</span></li>';mobileTotal.textContent=money(total);mobileRoom.textContent=room.querySelector('.row strong').textContent+' · '+nights()+' '+(nights()===1?'noche':'noches');mobileBar?.classList.add('show');book.disabled=false;book.textContent='Solicitar reserva'}
function apply(){let visible=rooms.filter(r=>{const typeOk=current==='all'||current==='favorites'||r.dataset.roomType===current;return typeOk&&(current!=='favorites'||favorites.includes(String(r.dataset.roomId)))});const dir=sort.value==='low'?1:sort.value==='high'?-1:0;if(dir)visible.sort((a,b)=>(Number(a.dataset.roomPrice)-Number(b.dataset.roomPrice))*dir);if(grid)visible.forEach(room=>grid.appendChild(room));rooms.forEach(r=>{r.hidden=!visible.includes(r)});if(grid)grid.hidden=current==='favorites'&&!visible.length;if(favEmpty)favEmpty.hidden=!(current==='favorites'&&!visible.length);meta.textContent=visible.length+' '+(visible.length===1?'opción':'opciones')+' para '+sa.value+' '+(Number(sa.value)===1?'huésped':'huéspedes')+' · '+nights()+' '+(nights()===1?'noche':'noches');totalLabel.textContent=visible.length+' '+(visible.length===1?'opción':'opciones');paintAvailability()}
document.getElementById('guest_minus').onclick=()=>{if(Number(sa.value)>1){sa.value=Number(sa.value)-1;updateGuests();apply()}};document.getElementById('guest_plus').onclick=()=>{if(Number(sa.value)<10){sa.value=Number(sa.value)+1;updateGuests();apply()}};ci.onchange=()=>{updateDates();if(selected)choose(selected);apply()};co.onchange=()=>{updateDates();if(selected)choose(selected);apply()};sort.onchange=()=>{if(sortCurrent)sortCurrent.textContent=sort.options[sort.selectedIndex].text;apply()};
document.getElementById('room_filters').onclick=e=>{const b=e.target.closest('[data-type]');if(!b)return;current=b.dataset.type;filters.forEach(x=>x.setAttribute('aria-pressed',x===b?'true':'false'));apply()};document.querySelectorAll('[data-portal-filter]').forEach(a=>a.onclick=e=>{e.preventDefault();current='favorites';filters.forEach(x=>x.setAttribute('aria-pressed',x.dataset.type==='favorites'?'true':'false'));apply();document.getElementById('rooms').scrollIntoView({behavior:'smooth'})});
favs.forEach(button=>button.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();closeCalendars();toggleFavorite(button)}));
detailModal?.querySelectorAll('[data-detail-close]').forEach(button=>button.addEventListener('click',closeDetail));detailReserveButton?.addEventListener('click',()=>{const room=selected;closeDetail();if(room){choose(room);requestAnimationFrame(()=>panel?.scrollIntoView({behavior:'smooth',block:'start'}))}});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!detailModal?.hidden)closeDetail()});
document.getElementById('reservation_form').onsubmit=e=>{if(!selected){e.preventDefault();return}book.disabled=true;book.textContent='Procesando reserva...'};document.getElementById('mobile_continue')?.addEventListener('click',()=>document.getElementById('panel').scrollIntoView({behavior:'smooth'}));updateGuests();updateDates();paintFavs();apply();
});
</script>
@endsection
