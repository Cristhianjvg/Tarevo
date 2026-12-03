<div class="sw-modal-backdrop" id="crearTipoTarea">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="crearTipoTareaTitle">
        <div class="sw-modal-title">
            <div>
                <div id="crearTipoTareaTitle">Agregar tipo de tarea</div>
                <p class="sw-card-body">Completa los datos del nuevo tipo de tarea.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('crearTipoTarea')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form action="{{ route('tipos-tarea.store') }}" method="POST" class="needs-validation" novalidate>
            @csrf

            <div class="sw-field">
                <label class="sw-label" for="tipo_nombre">Nombre</label>
                <input class="sw-input @error('nombre') sw-error @enderror"
                       id="tipo_nombre" name="nombre" value="{{ old('nombre') }}" required>
                @error('nombre')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="sw-field">
                <label class="sw-label" for="tipo_descripcion">Descripción</label>
                <textarea class="sw-input @error('descripcion') sw-error @enderror"
                          id="tipo_descripcion" name="descripcion" rows="3">{{ old('descripcion') }}</textarea>
                @error('descripcion')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('crearTipoTarea')">
                    Cancelar
                </button>
                <button type="submit" class="sw-btn sw-btn-primary">Guardar tipo de tarea</button>
            </div>
        </form>
    </div>
</div>
