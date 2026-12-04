<div class="sw-modal-backdrop" id="eliminarUsuario">
    <div class="sw-modal" role="dialog" aria-modal="true" aria-labelledby="eliminarUsuarioTitle">
        <div class="sw-modal-title">
            <div id="eliminarUsuarioTitle">Eliminar usuario</div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('eliminarUsuario')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="eliminarUsuarioForm" method="POST" action="">
            @csrf
            @method('DELETE')

            <p class="sw-card-body">
                ¿Seguro que quieres eliminar el usuario de <strong id="eliminarUsuarioNombre"></strong>?
                Ya no podrá entrar al sistema, pero seguirá en el personal.
            </p>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('eliminarUsuario')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-error">Eliminar</button>
            </div>
        </form>
    </div>
</div>
