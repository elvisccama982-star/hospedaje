{{-- Vista previa del ticket térmico (80 mm) en un modal, con impresión directa. --}}
<div class="modal fade" id="ticketModal" tabindex="-1" aria-labelledby="ticketModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:460px">
        <div class="modal-content overflow-hidden" style="border:0">
            <div class="modal-header text-white" style="background:#202124;border:0">
                <h5 class="modal-title d-flex align-items-center gap-2" id="ticketModalLabel">
                    <i class="bi bi-printer-fill"></i> Vista previa ticket <small class="opacity-75 fw-normal" id="ticketModalCode"></small>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-0" style="background:#2b2b2b">
                <iframe id="ticketFrame" title="Ticket" style="display:block;width:100%;height:68vh;border:0;background:#2b2b2b"></iframe>
            </div>
            <div class="modal-footer" style="background:#202124;border:0">
                <a id="ticketOpen" href="#" target="_blank" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i> Abrir</a>
                <button type="button" id="ticketPrint" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i> Imprimir</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const modalEl = document.getElementById('ticketModal');
    if (!modalEl) return;
    // Fuera del contenedor del panel para que el fondo oscuro no lo tape.
    document.body.appendChild(modalEl);
    const frame = document.getElementById('ticketFrame');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-ticket');
        if (!btn) return;
        e.preventDefault();
        const url = btn.dataset.url;
        frame.src = url + (url.includes('?') ? '&' : '?') + 'embed=1';
        document.getElementById('ticketOpen').href = url;
        document.getElementById('ticketModalCode').textContent = btn.dataset.code || '';
        modal.show();
    });

    document.getElementById('ticketPrint').addEventListener('click', () => {
        try { frame.contentWindow.focus(); frame.contentWindow.print(); }
        catch (err) { window.open(document.getElementById('ticketOpen').href + '?print=1', '_blank'); }
    });

    modalEl.addEventListener('hidden.bs.modal', () => { frame.src = 'about:blank'; });
})();
</script>
@endpush
