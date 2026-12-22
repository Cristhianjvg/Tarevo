# Frontend Architecture

## Core Rule

Organize views by business module, not by output format.

This file defines structure and ownership.

UI/UX, visual system, components, and styling rules belong to the `soffi-ui`
skill published by `soffiweb/soffi-ui`, not here.

Good:

```txt
resources/views/
├── user/
│   ├── index.blade.php
│   ├── form.blade.php
│   ├── profile.blade.php
│   ├── pdf/
│   │   ├── listado.blade.php
│   │   └── credenciales.blade.php
│   └── excel/
│       └── listado.blade.php
├── socio/
│   ├── index.blade.php
│   ├── form.blade.php
│   ├── pdf/
│   │   ├── listado.blade.php
│   │   └── por-categoria.blade.php
│   └── excel/
│       └── listado.blade.php
└── reportes/
    ├── pdf/
    │   └── shared/
    └── excel/
        └── shared/
```

Avoid:

```txt
resources/views/pdf/*
resources/views/excel/*
```

That structure mixes modules, grows badly, and makes maintenance harder.

## Practical Rule

- Standard CRUD/module screens stay inside their module folder.
- PDF views also stay inside that same module folder in `pdf/`.
- Excel views also stay inside that same module folder in `excel/`.
- Only use `reportes/pdf/shared` or `reportes/excel/shared` when the export is truly cross-module or reusable by several controllers.

## View Naming

Use explicit names by use case, not suffix-only names.

Good:

- `user.pdf.listado`
- `user.pdf.credenciales`
- `socio.pdf.por-categoria`
- `cuenta.pdf.estado-cuenta`
- `deposito.pdf.comprobante`
- `user.excel.listado`

Avoid:

- `pdf.listarsociospdf`
- `pdf.reporte1`
- `excel.usuarios`

## Controller Usage

Good:

```php
return \PDF::loadView('user.pdf.listado', $data)->download('usuarios.pdf');
```

```php
return Excel::download(new UsersExport($filters), 'usuarios.xlsx');
```

If an Excel package needs a Blade view, keep it in:

```php
view('user.excel.listado', $data)
```

## Frontend Layer Rules

- Blade module folders mirror controller/domain names.
- Shared partials go in `resources/views/components` or `resources/views/{module}/partials`.
- Layout-level reusable pieces go in `resources/views/layouts` or `resources/views/components`.
- Keep page-specific scripts/styles scoped to the owning module when possible.
- Do not put business rules in Blade.
- Do not calculate official totals in JS/Blade.
- Filters, tables, cards, and export buttons belong to the module screen that owns the data.

## Laravel Frontend Rules

- Each module should own its screens, partials, exports, and page-level JS hooks.
- Use `index`, `form`, `show`, `partials/*`, `pdf/*`, `excel/*` inside the module folder.
- Reusable fragments used only by one module go in `resources/views/{module}/partials`.
- Global fragments used by many modules go in `resources/views/components`.
- Do not create giant shared blades with many `@if` branches for unrelated modules.
- Frontend state can improve UX, but server state remains the source of truth.

## Migration Rule For Legacy Projects

If the project already has `resources/views/pdf`, do not move everything in one massive refactor.

Apply this incrementally:

1. New reports go to `resources/views/{module}/pdf`.
2. New Excel views go to `resources/views/{module}/excel`.
3. When touching an old report, move only that report to its module if the change is already being made.
4. Leave a compatibility transition only if moving the view would break too many call sites in the same task.

## Decision Rule

Ask:

- Which module owns this data?
- Is this export only for that module?

If the answer is one module, save the view there.

Only if ownership is genuinely shared, use `reportes/.../shared`.
