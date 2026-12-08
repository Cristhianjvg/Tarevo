---
name: soffiweb-excel
description: "Use for any Excel report generation in SoffiWeb projects. Triggers when creating or modifying XLSX exports with maatwebsite/excel and PhpSpreadsheet: simple listings, grouped reports, financial exports, institutional tables, or any spreadsheet that must follow the Soffiweb visual style. Enforces controller-driven exports through dedicated Export classes, module-owned Blade views, and Soffiweb table styling with filters and borders."
license: MIT
metadata:
    author: soffiweb
    version: "1.0"
---

# Soffiweb Excel

## Cuándo usar

Siempre que se genere un reporte Excel en proyectos SoffiWeb usando `maatwebsite/excel`.

Aplica para:

- listados simples
- reportes agrupados
- reportes contables
- exportaciones institucionales
- hojas con encabezado corporativo

## Regla base

Todo reporte Excel SoffiWeb debe cumplir:

- export class dedicada en `app/Exports`
- controller que solo orquesta
- dataset preparado en service
- vista Blade propia del módulo en `resources/views/<modulo>/excel/`
- tabla desde la fila `1` salvo que el usuario pida header institucional
- encabezado de tabla Soffiweb con filtros y bordes en todas las celdas con datos
- sin footer

Solo generar header institucional superior si el usuario lo pide explícitamente.

## Stack

El proyecto ya usa:

```bash
composer require maatwebsite/excel
```

Base recomendada:

- `FromView`
- `WithEvents`
- `ShouldAutoSize`
- `WithDrawings` solo si el usuario pide logo o header institucional

## PASO 1 — Leer el prompt antes de generar

Antes de crear el export, identificar:

| Variable en prompt | Valores posibles | Default |
| --- | --- | --- |
| orientación | `vertical` / `horizontal` | vertical |
| totales | `sí` / `no` | no |
| agrupado | `sí` / `no` + campo | no |
| jerárquico | `sí` / `no` | no |
| hoja | nombre de sheet | Reporte |
| logo/header institucional | `sí` / `no` | no |

Si el usuario no pide algo especial, generar listado simple con tabla directa y estilo Soffiweb.

## Estructura obligatoria

Crear 3 piezas:

1. controller method `exportExcel()`
2. export class dedicada en `app/Exports`
3. blade en `resources/views/<modulo>/excel/`

No meter lógica pesada en controller.

Controller:

- arma filtros
- obtiene empresa
- obtiene dataset desde service
- dispara `Excel::download()`

Service:

- prepara consulta
- devuelve colección lista para exportar

Blade:

- solo estructura tabular base

Estilos y merges:

- en `AfterSheet`

## Patrón recomendado

Usar `FromView` para imprimir la tabla y `AfterSheet` para aplicar filtros, freeze pane y estilos.

Motivo:

- mantiene Blade simple
- permite estilos robustos
- permite freeze pane
- permite auto filtro
- permite bordes reales en celdas

## Estándar por defecto

Si el usuario no pide otra cosa, el Excel debe salir así:

- la tabla empieza en `A1`
- fila `1` = cabecera
- datos desde fila `2`
- `AutoFilter` en toda la cabecera
- `freezePane('A2')`
- cabecera con fondo `28449A` y texto blanco
- bordes visibles en todas las celdas con datos
- rango de estilos calculado exactamente según las columnas reales de la tabla

No reservar filas vacías arriba.
No usar merges.
No insertar logo.
No insertar bloque de empresa/usuario/fecha.

## Header institucional opcional

Solo si el usuario lo pide explícitamente.

Layout estándar:

- logo: zona `A1:B4`
- centro: `C1:F4`
- meta: `G1:H4`

Si hay más columnas, extender el bloque central/derecho manteniendo esa proporción.

## Estilo estándar

Usar estos valores:

```php
$primary = '28449A';
$text = '303237';
$muted = '6B7280';
$border = 'CBD5E1';
$headerBg = 'EDF1FB';
$white = 'FDFDFF';
```

Reglas:

- encabezado de tabla con fondo `28449A` y texto blanco
- bordes finos `CBD5E1`
- fila de encabezado con mayor altura
- contenido en color `303237`
- filtros activos en la fila de cabecera
- freeze pane debajo de la cabecera
- bordes aplicados a todas las celdas con datos, no solo al contorno

## Implementación recomendada del Export

```php
<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ReporteBaseExport implements FromView, WithEvents, ShouldAutoSize
{
    use Exportable;

    private $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function view(): View
    {
        return view('modulo.excel.listado', $this->data);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = $sheet->getHighestColumn();
                $highestRow = $sheet->getHighestRow();
                $tableRange = 'A1:' . $lastColumn . $highestRow;

                $sheet->setAutoFilter('A1:' . $lastColumn . '1');
                $sheet->freezePane('A2');
                $sheet->getRowDimension(1)->setRowHeight(24);

                $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->getColor()->setRGB('1F2937');

                $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 10,
                        'name' => 'Calibri',
                        'color' => ['rgb' => 'FDFDFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color' => ['rgb' => '28449A'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                if ($highestRow >= 2) {
                    $sheet->getStyle('A2:' . $lastColumn . $highestRow)->applyFromArray([
                        'font' => [
                            'size' => 10,
                            'name' => 'Calibri',
                            'color' => ['rgb' => '303237'],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                }
            },
        ];
    }
}
```

## Blade base recomendada

La blade debe arrancar en la fila 1.

```blade
<table>
    <thead>
        <tr>
            <th>Empresa</th>
            <th>Descripción</th>
            <th>Inicio</th>
            <th>Fin</th>
            <th>Estado</th>
        </tr>
    </thead>
    <tbody>
        @foreach($registros as $registro)
            <tr>
                <td>{{ $registro->empresa }}</td>
                <td>{{ $registro->descripcion }}</td>
                <td>{{ $registro->fecha_inicio }}</td>
                <td>{{ $registro->fecha_fin }}</td>
                <td>{{ $registro->estado }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
```

No meter header visual en Blade.

El estilo, filtros y bordes se construyen en `AfterSheet`.

## Controller patrón

```php
public function exportExcel(Request $request)
{
    $idempresa = auth()->user()->idempresa;

    $filters = [
        'buscarTexto' => trim($request->get('buscarTexto', '')),
    ];

    $empresa = $this->empresaService->getById($idempresa);
    $rows = $this->reporteService->getExcelReportData($idempresa, $filters);

    return Excel::download(new ReporteBaseExport([
        'empresa' => $empresa,
        'registros' => $rows,
        'filters' => $filters,
        'tituloReporte' => 'Reporte de ejemplo',
        'usuarioReporte' => auth()->user()->nombre ?? auth()->user()->usuario ?? 'Sistema',
    ]), 'reporte.xlsx');
}
```

## Reglas operativas

- usar clase export por módulo, no una genérica global si el reporte cambia mucho
- el nombre del archivo debe ser claro
- si el reporte es ancho, aplicar orientación horizontal solo como layout visual de columnas, no como concepto PDF
- no usar footer
- no usar logos remotos por URL
- no meter consultas dentro del export
- no meter lógica de negocio en blade

## Casos especiales

### Si el usuario pide header institucional

- reservar filas superiores
- usar `WithDrawings` si hay logo local
- construir header en `AfterSheet`
- mover la tabla debajo del header

### Si hay totales

- poner fila final con bold
- usar fondo suave `EDF1FB`

### Si es agrupado

- insertar filas de grupo con bold
- fondo `EDF1FB`
- no repetir header completo por grupo

### Si es jerárquico

- usar indentación visual por columna
- no abusar de merges en el cuerpo

## Checklist final

Antes de entregar un Excel:

- export class dedicada
- tabla inicia en fila `1` salvo pedido explícito contrario
- fila de encabezado estilizada
- bordes aplicados en todas las celdas con datos
- `freezePane('A2')`
- autofiltro activo
- sin footer

## Decisión por defecto

Si el usuario pide “reporte Excel” sin más detalle:

- usar `FromView + WithEvents`
- tabla directa con estilo Soffiweb
- filtros por columna
- bordes en todas las celdas con datos
- sin footer
