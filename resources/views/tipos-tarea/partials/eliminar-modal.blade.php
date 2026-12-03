<div class="sw-modal-backdrop" id="eliminarTipoTarea">
    <div class="sw-modal" role="dialog" aria-modal="true" aria-labelledby="eliminarTipoTareaTitle">
        <div class="sw-modal-title">
            <div id="eliminarTipoTareaTitle">Eliminar tipo de tarea</div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('eliminarTipoTarea')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="eliminarTipoTareaForm" method="POST" action="">
            @csrf
            @method('DELETE')

            <p class="sw-card-body">
                ¿Seguro que quieres eliminar el tipo de tarea <strong id="eliminarTipoTareaNombre"></strong>?
                Esta acción no se puede deshacer.
            </p>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('eliminarTipoTarea')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-error">Eliminar</button>
            </div>
        </form>
    </div>
</div>
