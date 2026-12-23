# Laravel Application Rules

## Query Rules

- Controllers should not build large query trees.
- Query composition belongs in Service, query scope, or dedicated query method.
- Where tenant isolation exists, filter early with trusted tenant context and business constraints. Do not invent tenancy.
- Prefer `select()` when the table is wide and the screen/report uses a subset of columns.
- Prefer `with()` for known relations to avoid N+1.
- Use `withCount()` when only counts are needed.
- Use pagination for module listings; avoid `get()` on large screens by default.
- For reports/exports, use `get()` only when the dataset is intentionally complete and bounded.
- Avoid doing per-row queries inside loops.
- If the query becomes report-oriented, isolate it in a service method with a clear name.

Good:

```php
public function getListado(array $filters, int $empresaId)
{
    return User::query()
        ->where('idempresa', $empresaId)
        ->with('rol')
        ->when($filters['search'] ?? null, function ($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        })
        ->orderBy('name')
        ->paginate(20);
}
```

Avoid:

```php
$users = User::all();

foreach ($users as $user) {
    $user->rol;
}
```

## Export Rules

- Export orchestration belongs in the controller; data preparation belongs in the service.
- PDF/Excel views follow the module ownership rule from `FRONTEND_ARCHITECTURE.md`.
- Reuse the same filter DTO/array for screen + PDF + Excel when the business dataset is the same.
- If PDF and Excel need the same dataset, resolve it once in the service.
- Do not duplicate business calculations in Blade export views.
- Use explicit service methods such as `getPdfReportData()` or `getExcelReportData()` when the shape differs from the index screen.
- Use shared export views only when multiple modules truly consume the same output.
- Excel exports must use a dedicated class in `app/Exports`.
- Excel exports should prefer `FromView` + `WithEvents`; apply styling, filters, freeze pane, and borders in `AfterSheet`.
- Default Excel layout is direct table from row `1`; only add institutional top header if the user explicitly asks for it.
- Excel header row must use Soffiweb colors, active filters, and borders in every data cell.

Good:

```php
public function exportPdf(Request $request, UserService $service)
{
    $data = $service->getPdfReportData($request->all(), auth()->user()->idempresa);

    return \PDF::loadView('user.pdf.listado', $data)->download('usuarios.pdf');
}
```

## Transaction Rules

- Use `DB::transaction()` when a use case writes to multiple rows/tables or must stay atomic.
- Do not open transactions for read-only flows.
- Do not keep external HTTP calls, PDF generation, or heavy file work inside a transaction.
- Validate first, then open the transaction only for the critical write section.
- If side effects are needed after commit, dispatch them after the transaction finishes.
- Keep transaction bodies short.

Good:

```php
public function create(array $data, int $empresaId)
{
    return DB::transaction(function () use ($data, $empresaId) {
        $user = User::create([
            'idempresa' => $empresaId,
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'phone' => $data['phone'] ?? null,
        ]);

        return $user;
    });
}
```

Avoid:

```php
return DB::transaction(function () use ($data) {
    $user = User::create($data);
    Http::post('https://external-service.test/api/users', ['id' => $user->id]);
    return \PDF::loadView('user.pdf.credenciales', compact('user'))->download('user.pdf');
});
```

## Decision Rule

- Listing screen: paginate.
- Small bounded export: `get()` is acceptable.
- Multi-write use case: transaction.
- Read-only report: no transaction.
- Module-owned export: `resources/views/{module}/pdf` or `excel`.

## Shared use cases and concurrency

- The use case owns its atomic unit; make participation in a caller transaction explicit. Do not open transactions mechanically for every single write.
- Validate input first; check invariants dependent on concurrent state inside the protected section.
- Retried callbacks must not repeat external effects. Keep HTTP, file work and document generation outside them.
- afterCommit prevents premature execution but does not guarantee delivery after a crash. Add durability mechanisms only for demonstrated requirements.
- For retryable operations define identity, repeated results and concurrent behavior; test on the target database when locking matters.
- Shared business rules belong outside FormRequest so commands and jobs apply them too. Each adapter enforces its applicable authorization and trust boundary.
