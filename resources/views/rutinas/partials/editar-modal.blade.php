@php
    $reopenEdit = old('_modal') === 'editar';
@endphp
<div class="sw-modal-backdrop" id="editarRutina">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="editarRutinaTitle">
        <div class="sw-modal-title">
            <div>
                <div id="editarRutinaTitle">Editar rutina</div>
                <p class="sw-card-body">Los cambios se aplican a las tareas que se generen desde ahora; las ya creadas no cambian.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('editarRutina')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form id="editarRutinaForm" method="POST" class="rutina-form"
              action="{{ $reopenEdit ? route('rutinas.update', old('_rutina_id')) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal" value="editar">
            <input type="hidden" name="_rutina_id" id="edit_rutina_id" value="{{ $reopenEdit ? old('_rutina_id') : '' }}">

            @include('rutinas.partials.campos', ['p' => 'edit_rutina_', 'reabrir' => $reopenEdit])

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('editarRutina')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
