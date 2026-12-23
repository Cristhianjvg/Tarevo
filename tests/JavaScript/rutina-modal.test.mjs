import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../../resources/views/rutinas/index.blade.php', import.meta.url), 'utf8');
const start = source.indexOf('function abrirCrearTareaDeRutina(');
const end = source.indexOf('function abrirEliminarRutina(', start);

test('opening the routine task modal defaults to today and keeps the routine hour', () => {
    const fields = {};
    const form = { dataset: { fechaHoy: '2026-12-22' }, querySelectorAll: () => [] };
    let opened;
    const context = {
        document: { getElementById: (id) => id === 'tareaDeRutinaForm' ? form : (fields[id] ??= {}) },
        swOpenModal: (id) => { opened = id; },
    };
    vm.runInNewContext(source.slice(start, end), context);
    const button = { dataset: { action: '/rutinas/1/tarea', nombre: 'Limpieza', hora: '08:00' } };

    context.abrirCrearTareaDeRutina(button);
    assert.equal(fields.tarea_rutina_fecha.value, '2026-12-22');
    assert.equal(fields.tarea_rutina_hora.value, '08:00');
    assert.equal(opened, 'tareaDeRutina');
    fields.tarea_rutina_fecha.value = '2026-12-25';
    context.abrirCrearTareaDeRutina(button);
    assert.equal(fields.tarea_rutina_fecha.value, '2026-12-22');
});
