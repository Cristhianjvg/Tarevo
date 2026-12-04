@php
    $reopenCreate = old('_modal') !== 'editar';
@endphp
<div class="sw-modal-backdrop" id="crearUsuario">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="crearUsuarioTitle">
        <div class="sw-modal-title">
            <div>
                <div id="crearUsuarioTitle">Agregar usuario</div>
                <p class="sw-card-body">Dale acceso al sistema a una persona del personal.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('crearUsuario')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        @if ($personalSinUsuario->isEmpty())
            <p class="sw-card-body">
                Todas las personas activas del personal ya tienen usuario.
                Agrega primero a la persona en <a href="{{ route('personal.index') }}">Personal</a>.
            </p>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('crearUsuario')">Cerrar</button>
            </div>
        @else
            <form action="{{ route('usuarios.store') }}" method="POST">
                @csrf

                <div class="sw-field">
                    <label class="sw-label" for="usuario_personal_id">Persona</label>
                    <select class="sw-select @error('personal_id') sw-error @enderror" id="usuario_personal_id" name="personal_id" required>
                        <option value="">Selecciona una persona del personal</option>
                        @foreach ($personalSinUsuario as $persona)
                            <option value="{{ $persona->id }}" @selected(old('personal_id') == $persona->id)>{{ $persona->nombre }}</option>
                        @endforeach
                    </select>
                    @error('personal_id')
                        <span class="sw-hint-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sw-row">
                    <div class="sw-col-6">
                        <div class="sw-field">
                            <label class="sw-label" for="username">Usuario</label>
                            <input class="sw-input @error('username') sw-error @enderror"
                                   id="username" name="username" value="{{ old('username') }}" autocomplete="off" required>
                            @error('username')
                                <span class="sw-hint-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="sw-col-6">
                        <div class="sw-field">
                            <label class="sw-label" for="email">Correo</label>
                            <input class="sw-input @error('email') sw-error @enderror"
                                   id="email" name="email" type="email" value="{{ old('email') }}" required>
                            @error('email')
                                <span class="sw-hint-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="sw-col-6">
                        <div class="sw-field">
                            <label class="sw-label" for="password">Contraseña</label>
                            <input class="sw-input @error('password') sw-error @enderror"
                                   id="password" name="password" type="password" autocomplete="new-password" required>
                            @error('password')
                                <span class="sw-hint-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="sw-col-6">
                        <div class="sw-field">
                            <label class="sw-label" for="password_confirmation">Confirmar contraseña</label>
                            <input class="sw-input" id="password_confirmation" name="password_confirmation"
                                   type="password" autocomplete="new-password" required>
                        </div>
                    </div>
                </div>

                <div class="sw-field">
                    <span class="sw-label">Roles</span>
                    <div class="sw-d-flex sw-flex-wrap sw-gap-3">
                        @foreach ($roles as $rol)
                            <label>
                                <input type="checkbox" class="sw-checkbox-input" name="roles[]" value="{{ $rol->id }}"
                                       @checked($reopenCreate && in_array($rol->id, old('roles', [])))>
                                {{ $rol->nombre }}
                            </label>
                        @endforeach
                    </div>
                    @error('roles')
                        <span class="sw-hint-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sw-form-actions">
                    <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('crearUsuario')">Cancelar</button>
                    <button type="submit" class="sw-btn sw-btn-primary">Guardar usuario</button>
                </div>
            </form>
        @endif
    </div>
</div>
