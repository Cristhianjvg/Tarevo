@php
    $reopenTarea = old('_modal') === 'tarea';
@endphp
<div class="sw-modal-backdrop" id="tareaDeRutina">
    <div class="sw-modal" role="dialog" aria-modal="true" aria-labelledby="tareaDeRutinaTitle">
        <div class="sw-modal-title">
            <div>
                <div id="tareaDeRutinaTitle">Crear tarea</div>
                <p class="sw-card-body" id="tareaDeRutinaNombre">{{ $reopenTarea ? old('_nombre') : '' }}</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('tareaDeRutina')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="tareaDeRutinaForm" data-fecha-hoy="{{ $fechaTareaInicial }}" method="POST" action="{{ $reopenTarea ? old('_action') : '' }}">
            @csrf
            <input type="hidden" name="_modal" value="tarea">
            <input type="hidden" name="_action" id="tarea_rutina_action" value="{{ $reopenTarea ? old('_action') : '' }}">
            <input type="hidden" name="_nombre" id="tarea_rutina_nombre" value="{{ $reopenTarea ? old('_nombre') : '' }}">

            <div class="sw-row">
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="tarea_rutina_fecha">Fecha</label>
                        <input class="sw-input @error('fecha') sw-error @enderror" id="tarea_rutina_fecha" name="fecha" type="date" value="{{ old('fecha', $fechaTareaInicial) }}" required>
                        @error('fecha')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="sw-col-6">
                    <div class="sw-field">
                        <label class="sw-label" for="tarea_rutina_hora">Hora (opcional)</label>
                        <input class="sw-input @error('hora') sw-error @enderror" id="tarea_rutina_hora" name="hora" type="time" value="{{ old('hora') }}">
                        @error('hora')
                            <span class="sw-hint-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('tareaDeRutina')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-primary">Crear tarea</button>
            </div>
        </form>
    </div>
</div>
