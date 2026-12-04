@php
    $reopenEdit = old('_modal') === 'editar';
@endphp
<div class="sw-modal-backdrop" id="editarUsuario">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="editarUsuarioTitle">
        <div class="sw-modal-title">
            <div>
                <div id="editarUsuarioTitle">Editar usuario de <span id="edit_usuario_persona">{{ $reopenEdit ? old('_nombre') : '' }}</span></div>
                <p class="sw-card-body">Deja la contraseña vacía para conservar la actual.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('editarUsuario')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="editarUsuarioForm" method="POST"
              action="{{ $reopenEdit ? route('usuarios.update', old('_usuario_id')) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal" value="editar">
            <input type="hidden" name="_usuario_id" id="edit_usuario_id" value="{{ $reopenEdit ? old('_usuario_id') : '' }}">
            <input type="hidden" name="_nombre" id="edit_usuario_nombre" value="{{ $reopenEdit ? old('_nombre') : '' }}">

            <div class="sw-row">
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="edit_username">Usuario</label>
                        <input class="sw-input @if ($reopenEdit) @error('username') sw-error @enderror @endif"
                               id="edit_username" name="username" value="{{ $reopenEdit ? old('username') : '' }}" autocomplete="off" required>
                        @if ($reopenEdit) @error('username')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror @endif
                    </div>
                </div>
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="edit_email">Correo</label>
                        <input class="sw-input @if ($reopenEdit) @error('email') sw-error @enderror @endif"
                               id="edit_email" name="email" type="email" value="{{ $reopenEdit ? old('email') : '' }}" required>
                        @if ($reopenEdit) @error('email')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror @endif
                    </div>
                </div>
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="edit_password">Nueva contraseña</label>
                        <input class="sw-input @if ($reopenEdit) @error('password') sw-error @enderror @endif"
                               id="edit_password" name="password" type="password" autocomplete="new-password">
                        @if ($reopenEdit) @error('password')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror @endif
                    </div>
                </div>
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="edit_password_confirmation">Confirmar nueva contraseña</label>
                        <input class="sw-input" id="edit_password_confirmation" name="password_confirmation"
                               type="password" autocomplete="new-password">
                    </div>
                </div>
            </div>

            <div class="sw-field">
                <span class="sw-label">Roles</span>
                <div class="sw-d-flex sw-flex-wrap sw-gap-3">
                    @foreach ($roles as $rol)
                        <label>
                            <input type="checkbox" class="sw-checkbox-input" name="roles[]" value="{{ $rol->id }}"
                                   @checked($reopenEdit && in_array($rol->id, old('roles', [])))>
                            {{ $rol->nombre }}
                        </label>
                    @endforeach
                </div>
                @if ($reopenEdit) @error('roles')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror @endif
            </div>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('editarUsuario')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
