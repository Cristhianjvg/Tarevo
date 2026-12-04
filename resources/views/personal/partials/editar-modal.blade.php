@php
    $reopenEdit = old('_modal') === 'editar';
@endphp
<div class="sw-modal-backdrop" id="editarPersonal">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="editarPersonalTitle">
        <div class="sw-modal-title">
            <div>
                <div id="editarPersonalTitle">Editar persona</div>
                <p class="sw-card-body">Una persona inactiva deja de aparecer al asignar tareas y rutinas.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('editarPersonal')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="editarPersonalForm" method="POST"
              action="{{ $reopenEdit ? route('personal.update', old('_personal_id')) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal" value="editar">
            <input type="hidden" name="_personal_id" id="edit_personal_id" value="{{ $reopenEdit ? old('_personal_id') : '' }}">

            <div class="sw-field">
                <label class="sw-label" for="edit_nombre">Nombre</label>
                <input class="sw-input @if ($reopenEdit) @error('nombre') sw-error @enderror @endif"
                       id="edit_nombre" name="nombre" maxlength="255" value="{{ $reopenEdit ? old('nombre') : '' }}" required>
                @if ($reopenEdit) @error('nombre')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror @endif
            </div>

            <div class="sw-row">
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="edit_cargo">Cargo</label>
                        <input class="sw-input @if ($reopenEdit) @error('cargo') sw-error @enderror @endif"
                               id="edit_cargo" name="cargo" maxlength="255" value="{{ $reopenEdit ? old('cargo') : '' }}">
                        @if ($reopenEdit) @error('cargo')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror @endif
                    </div>
                </div>
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="edit_telefono">Teléfono</label>
                        <input class="sw-input @if ($reopenEdit) @error('telefono') sw-error @enderror @endif"
                               id="edit_telefono" name="telefono" type="tel" maxlength="30" value="{{ $reopenEdit ? old('telefono') : '' }}">
                        @if ($reopenEdit) @error('telefono')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror @endif
                    </div>
                </div>
            </div>

            <div class="sw-field">
                <label class="sw-switch">
                    <input type="checkbox" class="sw-switch-input" id="edit_activo" name="activo" value="1" @checked($reopenEdit && old('activo'))>
                    <span class="sw-switch-track" aria-hidden="true"><span class="sw-switch-thumb"></span></span>
                    <span class="sw-switch-label">Activo (se le pueden asignar tareas)</span>
                </label>
                @if ($reopenEdit) @error('activo')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror @endif
            </div>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('editarPersonal')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
