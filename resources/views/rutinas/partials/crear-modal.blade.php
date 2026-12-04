<div class="sw-modal-backdrop" id="crearRutina">
    <div class="sw-modal sw-modal-lg" role="dialog" aria-modal="true" aria-labelledby="crearRutinaTitle">
        <div class="sw-modal-title">
            <div>
                <div id="crearRutinaTitle">Agregar rutina</div>
                <p class="sw-card-body">Las tareas se crean cada día a partir de la rutina, a nombre del responsable.</p>
            </div>

            <button type="button" class="sw-modal-close" onclick="swCloseModal('crearRutina')" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <form action="{{ route('rutinas.store') }}" method="POST" class="rutina-form">
            @csrf

            @include('rutinas.partials.campos', ['p' => 'crear_rutina_', 'reabrir' => old('_modal') !== 'editar'])

            <div class="sw-form-actions">
                <button type="button" class="sw-btn sw-btn-ghost" onclick="swCloseModal('crearRutina')">Cancelar</button>
                <button type="submit" class="sw-btn sw-btn-primary">Guardar rutina</button>
            </div>
        </form>
    </div>
</div>
