<?php

namespace App\Modules\Personal\PublicApi;

use App\Modules\Personal\Models\Personal;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class PersonalApi
{
    public static function reglaExiste(bool $soloActivos = false): Exists
    {
        $regla = Rule::exists('personal', 'id');
        if ($soloActivos) {
            $regla->where('activo', true);
        }

        return $regla;
    }

    /** @param list<int> $ids
     * @return array<int, PersonaData>
     */
    public static function porIds(array $ids): array
    {
        return Personal::whereIn('id', $ids)->get(['id', 'nombre', 'activo'])
            ->mapWithKeys(fn (Personal $persona): array => [$persona->id => new PersonaData($persona->id, $persona->nombre, $persona->activo)])->all();
    }

    public static function buscar(int $id): ?PersonaData
    {
        return self::porIds([$id])[$id] ?? null;
    }

    /** @return list<PersonaData> */
    public static function listado(bool $soloActivos = false): array
    {
        return Personal::query()->when($soloActivos, fn ($query) => $query->where('activo', true))
            ->orderBy('nombre')->orderBy('id')->get(['id', 'nombre', 'activo'])
            ->map(fn (Personal $persona): PersonaData => new PersonaData($persona->id, $persona->nombre, $persona->activo))->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array{ids: list<int>, total: int}
     */
    public static function paginaPorNombre(array $ids, int $porPagina, int $pagina): array
    {
        $resultado = Personal::whereIntegerInRaw('id', $ids)->orderBy('nombre')->orderBy('id')
            ->paginate($porPagina, ['id'], 'page', $pagina);

        return ['ids' => $resultado->getCollection()->modelKeys(), 'total' => $resultado->total()];
    }

    public static function crearPersona(string $nombre): int
    {
        return Personal::create(['nombre' => $nombre])->id;
    }
}
