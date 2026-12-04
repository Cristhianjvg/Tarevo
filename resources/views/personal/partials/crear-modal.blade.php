<div class="sw-modal-backdrop" id="crearPersonal">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="crearPersonalTitle">
        <div class="sw-modal-title">
            <div>
                <div id="crearPersonalTitle">Agregar persona</div>
                <p class="sw-card-body">Si además necesita entrar al sistema, créale un usuario en Usuarios.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('crearPersonal')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form action="{{ route('personal.store') }}" method="POST">
            @csrf

            <div class="sw-field">
                <label class="sw-label" for="nombre">Nombre</label>
                <input class="sw-input @error('nombre') sw-error @enderror"
                       id="nombre" name="nombre" maxlength="255" value="{{ old('nombre') }}" required>
                @error('nombre')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="sw-row">
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="cargo">Cargo</label>
                        <input class="sw-input @error('cargo') sw-error @enderror"
                               id="cargo" name="cargo" maxlength="255" value="{{ old('cargo') }}"
                               placeholder="Ej. Auxiliar de Mantenimiento">
                        @error('cargo')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="telefono">Teléfono</label>
                        <input class="sw-input @error('telefono') sw-error @enderror"
                               id="telefono" name="telefono" type="tel" maxlength="30" value="{{ old('telefono') }}">
                        @error('telefono')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="sw-field">
                <label class="sw-switch">
                    <input type="checkbox" class="sw-switch-input" name="activo" value="1" @checked(old('_token') === null || old('activo'))>
                    <span class="sw-switch-track" aria-hidden="true"><span class="sw-switch-thumb"></span></span>
                    <span class="sw-switch-label">Activo (se le pueden asignar tareas)</span>
                </label>
            </div>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('crearPersonal')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-primary">Guardar persona</button>
            </div>
        </form>
    </div>
</div>
