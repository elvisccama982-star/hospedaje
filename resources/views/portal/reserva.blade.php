@extends('layouts.portal')

@section('title', 'Reserva '.$reserva->codigo)

@section('content')
<header class="top">
    <div class="wrap">
        <div class="brand"><span class="mark"><svg class="i"><use href="#bed"></use></svg></span><span>{{ $reserva->empresa->nombre }}</span></div>
        <nav><a class="top-link" href="{{ route('portal.index', $reserva->empresa->slug) }}">Nueva reserva</a><span class="l"><svg class="i"><use href="#sh"></use></svg>Reserva segura</span></nav>
    </div>
</header>

<div class="wrap">
    @if(session('ok'))
        <div class="portal-notice success"><svg class="i"><use href="#ck"></use></svg><span>{{ session('ok') }}</span></div>
    @endif
    @if(session('error'))
        <div class="portal-notice error"><span>!</span><span>{{ session('error') }}</span></div>
    @endif
    @if($errors->any())
        <div class="portal-notice error"><span>!</span><span>{{ $errors->first() }}</span></div>
    @endif

    <div class="detail-top"><a class="detail-back" href="{{ route('portal.index', $reserva->empresa->slug) }}"><svg class="i"><use href="#ar"></use></svg>Volver a habitaciones</a><span class="detail-status"><svg class="i"><use href="#ck"></use></svg>{{ ucfirst($reserva->estado) }}</span></div>

    <section class="detail-hero">
        <div><span class="detail-kicker">TU RESERVA ESTÁ LISTA</span><h1>¡Gracias, {{ $reserva->huesped->nombres }}!</h1><p>Guarda este acceso para consultar tu estadía y completar tus datos antes de llegar.</p></div>
        <div class="detail-code"><span class="detail-status"><svg class="i"><use href="#sh"></use></svg>Acceso protegido</span><strong>{{ $reserva->codigo }}</strong></div>
    </section>

    <section class="detail-meta-grid" aria-label="Resumen de reserva">
        <div class="detail-meta"><svg class="i"><use href="#ck"></use></svg><small>Entrada</small><strong>{{ $reserva->fecha_checkin->format('d/m/Y') }}</strong></div>
        <div class="detail-meta"><svg class="i"><use href="#ar"></use></svg><small>Salida</small><strong>{{ $reserva->fecha_checkout->format('d/m/Y') }}</strong></div>
        <div class="detail-meta"><svg class="i"><use href="#bed"></use></svg><small>Habitación</small><strong>{{ $reserva->habitacion->numero }} · {{ $reserva->habitacion->tipo->nombre ?? 'Alojamiento' }}</strong></div>
        <div class="detail-meta"><svg class="i"><use href="#tag"></use></svg><small>Total de estadía</small><strong>S/ {{ number_format($reserva->total, 2) }}</strong></div>
    </section>

    <main class="detail-content">
        <div class="detail-column">
            <section class="detail-card">
                <div class="detail-card-head"><span class="detail-card-icon"><svg class="i"><use href="#sh"></use></svg></span><div><h2>Check-in online</h2><p>Completa tus datos para ahorrar tiempo al llegar.</p></div></div>
                @if($reserva->checkin_online_at)
                    <div class="detail-success"><i class="bi bi-check-circle-fill"></i><span>Check-in completado el {{ $reserva->checkin_online_at->format('d/m/Y H:i') }}.</span></div>
                @else
                    <form method="POST" action="{{ route('portal.checkin', $access->token) }}" class="detail-form-grid">
                        @csrf
                        <div><label for="documento_tipo">Tipo de documento</label><select id="documento_tipo" name="documento_tipo" required><option>DNI</option><option>CE</option><option>Pasaporte</option></select></div>
                        <div><label for="documento_numero">Número de documento</label><input id="documento_numero" name="documento_numero" value="{{ $reserva->huesped->documento_numero }}" required></div>
                        <div><label for="nacionalidad">Nacionalidad</label><input id="nacionalidad" name="nacionalidad" value="{{ $reserva->huesped->nacionalidad }}" required></div>
                        <div><label for="direccion">Dirección</label><input id="direccion" name="direccion" value="{{ $reserva->huesped->direccion }}"></div>
                        <div class="wide detail-form-actions"><button class="detail-button" type="submit"><svg class="i"><use href="#ck"></use></svg>Completar check-in</button></div>
                    </form>
                @endif
            </section>

            <section class="detail-card">
                <div class="detail-card-head"><span class="detail-card-icon"><svg class="i"><use href="#tag"></use></svg></span><div><h2>Solicitudes durante tu estadía</h2><p>Pide ayuda al equipo del hospedaje cuando lo necesites.</p></div></div>
                <form method="POST" action="{{ route('portal.solicitud', $access->token) }}" class="detail-form-grid">
                    @csrf
                    <div><label for="solicitud_tipo">¿Qué necesitas?</label><select id="solicitud_tipo" name="tipo" required><option value="">Selecciona una opción</option><option value="toallas">Toallas</option><option value="limpieza">Limpieza</option><option value="mantenimiento">Mantenimiento</option><option value="restaurante">Restaurante</option><option value="otro">Otro</option></select></div>
                    <div><label for="solicitud_detalle">Detalle</label><input id="solicitud_detalle" name="detalle" placeholder="Escribe una indicación"></div>
                    <div class="wide detail-form-actions"><button class="detail-button secondary" type="submit"><svg class="i"><use href="#ar"></use></svg>Enviar solicitud</button></div>
                </form>
                <div class="detail-list">
                    @forelse($solicitudes as $solicitud)
                        <div class="detail-list-row"><span><strong>{{ ucfirst($solicitud->tipo) }}</strong><br><small>{{ $solicitud->detalle ?: 'Sin detalle adicional' }}</small></span><span class="state">{{ ucfirst($solicitud->estado) }}</span></div>
                    @empty
                        <p class="detail-empty">Todavía no tienes solicitudes.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="detail-column">
            <section class="detail-card">
                <div class="detail-card-head"><span class="detail-card-icon"><svg class="i"><use href="#sh"></use></svg></span><div><h2>Documentos</h2><p>Adjunta tu documento de identidad o comprobante.</p></div></div>
                <form method="POST" action="{{ route('portal.documento', $access->token) }}" enctype="multipart/form-data" class="detail-form-grid">
                    @csrf
                    <div><label for="documento_tipo_archivo">Tipo</label><select id="documento_tipo_archivo" name="tipo" required><option value="documento_identidad">Identidad</option><option value="comprobante">Comprobante</option></select></div>
                    <div><label for="documento_archivo">Archivo</label><label class="file-drop" id="file_drop" for="documento_archivo"><span class="file-drop-icon"><svg class="i"><use href="#tag"></use></svg></span><span class="file-drop-copy"><strong id="file_name">Selecciona un archivo</strong><small id="file_hint">JPG, PNG o PDF · máximo 4 MB</small></span><input id="documento_archivo" type="file" name="documento" accept="image/*,.pdf" required></label></div>
                    <div class="wide detail-form-actions"><button class="detail-button secondary" type="submit"><svg class="i"><use href="#ar"></use></svg>Subir documento</button></div>
                </form>
                <div class="detail-list">
                    @forelse($documentos as $documento)
                        <div class="detail-list-row"><span><strong>{{ $documento->nombre_original }}</strong><br><small>{{ ucfirst($documento->tipo) }}</small></span><span class="state">{{ ucfirst($documento->estado) }}</span></div>
                    @empty
                        <p class="detail-empty">Aún no has enviado documentos.</p>
                    @endforelse
                </div>
            </section>

            <section class="detail-card">
                <div class="detail-card-head"><span class="detail-card-icon"><svg class="i"><use href="#heart"></use></svg></span><div><h2>Cuéntanos tu experiencia</h2><p>Tu opinión nos ayuda a mejorar.</p></div></div>
                @if($encuesta)
                    <div class="detail-review-recorded">
                        <span class="detail-review-badge"><svg class="i"><use href="#ck"></use></svg> Opinión registrada</span>
                        <div class="detail-rating" aria-label="{{ $encuesta->calificacion }} de 5 estrellas">@for($i=1;$i<=5;$i++)<span class="{{ $i <= $encuesta->calificacion ? '' : 'is-muted' }}">★</span>@endfor</div>
                        <strong>{{ $encuesta->calificacion }} de 5 — {{ [1 => 'Muy mala', 2 => 'Mala', 3 => 'Regular', 4 => 'Muy buena', 5 => 'Excelente'][$encuesta->calificacion] ?? 'Calificación' }}</strong>
                        @if($encuesta->comentario)<p>“{{ $encuesta->comentario }}”</p>@endif
                        <small>Esta reserva solo permite una calificación.</small>
                    </div>
                @else
                <form method="POST" action="{{ route('portal.encuesta', $access->token) }}" class="detail-form-grid">
                    @csrf
                    <div class="wide"><label id="rating_label">¿Cómo calificarías tu estadía?</label><div class="rating-picker" id="rating_picker" role="radiogroup" aria-labelledby="rating_label">@for($i=1;$i<=5;$i++)<button type="button" class="rating-star" data-rating="{{ $i }}" role="radio" aria-checked="false" aria-label="{{ $i }} de 5 estrellas">★</button>@endfor</div><p class="rating-helper" id="rating_helper">Selecciona de 1 a 5 estrellas</p><select class="rating-value" id="calificacion" name="calificacion" required aria-hidden="true" tabindex="-1"><option value="">Selecciona una calificación</option>@for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected((int) ($encuesta?->calificacion ?? 0) === $i)>{{ $i }} / 5 estrellas</option>@endfor</select></div>
                    <div class="wide"><label for="comentario">Comentario</label><textarea id="comentario" name="comentario" rows="3" placeholder="¿Cómo fue tu experiencia?">{{ $encuesta?->comentario }}</textarea></div>
                    <div class="wide detail-form-actions"><button class="detail-button secondary" type="submit"><svg class="i"><use href="#ck"></use></svg>Enviar opinión</button></div>
                </form>
                @endif
            </section>
        </div>
    </main>
    <footer>{{ $reserva->empresa->nombre }} · Tu información está protegida</footer>
</div>
<script>
document.addEventListener('DOMContentLoaded',function(){const picker=document.getElementById('rating_picker'),value=document.getElementById('calificacion'),helper=document.getElementById('rating_helper');if(!picker||!value)return;const labels={1:'Muy mala',2:'Mala',3:'Regular',4:'Muy buena',5:'Excelente'};const paint=rating=>{picker.querySelectorAll('[data-rating]').forEach(star=>{const active=Number(star.dataset.rating)<=rating;star.classList.toggle('is-active',active);star.setAttribute('aria-checked',Number(star.dataset.rating)===rating?'true':'false')});helper.innerHTML=rating?'<strong>'+rating+' de 5</strong> — '+labels[rating]:'Selecciona de 1 a 5 estrellas'};picker.addEventListener('click',event=>{const star=event.target.closest('[data-rating]');if(!star)return;value.value=star.dataset.rating;paint(Number(value.value))});paint(Number(value.value||0))});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){const input=document.getElementById('documento_archivo'),drop=document.getElementById('file_drop'),name=document.getElementById('file_name'),hint=document.getElementById('file_hint');if(!input||!drop)return;input.addEventListener('change',function(){const file=input.files[0];if(!file){drop.classList.remove('has-file');name.textContent='Selecciona un archivo';hint.textContent='JPG, PNG o PDF · máximo 4 MB';return}drop.classList.add('has-file');name.textContent=file.name;hint.textContent=(file.size/1024/1024).toFixed(2)+' MB · archivo seleccionado'});drop.addEventListener('dragover',event=>{event.preventDefault();drop.classList.add('is-dragging')});drop.addEventListener('dragleave',()=>drop.classList.remove('is-dragging'));drop.addEventListener('drop',event=>{event.preventDefault();drop.classList.remove('is-dragging');if(event.dataTransfer.files.length){input.files=event.dataTransfer.files;input.dispatchEvent(new Event('change'))}});});
</script>
@endsection
