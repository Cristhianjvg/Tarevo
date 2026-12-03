@php
    $reopenEdit = old('_modal') === 'editar';
@endphp
<div class="sw-modal-backdrop" id="editarTipoTarea">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="editarTipoTareaTitle">
        <div class="sw-modal-title">
            <div>
                <div id="editarTipoTareaTitle">Editar tipo de tarea</div>
                <p class="sw-card-body">Actualiza los datos del tipo de tarea.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('editarTipoTarea')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="editarTipoTareaForm" method="POST"
              action="{{ $reopenEdit ? route('tipos-tarea.update', old('_tipo_tarea_id')) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal" value="editar">
            <input type="hidden" name="_tipo_tarea_id" id="edit_tipo_id" value="{{ $reopenEdit ? old('_tipo_tarea_id') : '' }}">

            <div class="sw-field">
                <label class="sw-label" for="edit_tipo_nombre">Nombre</label>
                <input class="sw-input @if ($reopenEdit) @error('nombre') sw-error @enderror @endif"
                       id="edit_tipo_nombre" name="nombre" value="{{ $reopenEdit ? old('nombre') : '' }}" required>
                @if ($reopenEdit) @error('nombre')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror @endif
            </div>

            <div class="sw-field">
                <label class="sw-label" for="edit_tipo_descripcion">Descripción</label>
                <textarea class="sw-input @if ($reopenEdit) @error('descripcion') sw-error @enderror @endif"
                          id="edit_tipo_descripcion" name="descripcion" rows="3">{{ $reopenEdit ? old('descripcion') : '' }}</textarea>
                @if ($reopenEdit) @error('descripcion')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror @endif
            </div>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('editarTipoTarea')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
