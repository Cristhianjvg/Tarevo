<div class="sw-modal-backdrop" id="eliminarRutina">
    <div class="sw-modal" role="dialog" aria-modal="true" aria-labelledby="eliminarRutinaTitle">
        <div class="sw-modal-title">
            <div id="eliminarRutinaTitle">Eliminar rutina</div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('eliminarRutina')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="eliminarRutinaForm" method="POST" action="">
            @csrf
            @method('DELETE')

            <p class="sw-card-body">
                ¿Seguro que quieres eliminar la rutina <strong id="eliminarRutinaNombre"></strong>?
                Dejará de generar tareas; las que ya generó se conservan. Si solo quieres pausarla, desactívala.
            </p>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('eliminarRutina')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-error">Eliminar</button>
            </div>
        </form>
    </div>
</div>
