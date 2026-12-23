---
name: soffiweb-laravel-architecture
description: "Laravel architecture for technical proposals, endpoint design, backend implementation and architectural review. Use when evaluating controllers, services, DTOs, use cases or module boundaries, including read-only design tasks."
license: MIT
metadata:
    author: soffiweb
    version: "1.0"
---

# Laravel Architecture

## Core Rule

Use a modular monolith with progressive adoption. Define business capabilities, data ownership and explicit dependencies. Apply Clean Architecture and DDD where they protect real rules and boundaries; preserve simple CRUD without empty layers.

HTTP: route/middleware → FormRequest → Controller → use case → persistence → response.
Laravel resolves FormRequest before invoking the controller. Commands and jobs are other adapters to the same use case and must not depend on FormRequest. A use case may live in a Service or Action; chaining both is not required. Models may express entity behavior as well as persistence.

## Responsibilities

### Controller

Responsible for:

- Receive request
- Receive input validated by FormRequest
- Call Service
- Return response

Never:

- Heavy logic
- Large queries
- Transactions
- Business calculations
- Complex loops

Example:

```php
public function store(StoreFacturaRequest $request, FacturaService $service)
{
    $factura = $service->crear($request->validated());

    return redirect()->route('facturas.show', $factura);
}
```

---

### FormRequest

Responsible for validation and authorization.

Rules:

- Use FormRequest for store/update actions.
- Do not validate inside controllers.

Example:

```php
class StorePeriodoRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'descripcion' => 'required|string|max:255',
            'fecha_inicio' => 'required|date|date_format:Y-m-d',
            'fecha_fin' => 'required|date|date_format:Y-m-d|after_or_equal:fecha_inicio',
        ];
    }

    public function messages()
    {
        return [
            'descripcion.required' => 'Descripción requerida',
            'fecha_fin.after_or_equal' => 'Fecha fin debe ser igual o posterior a fecha inicio',
        ];
    }
}
```

---

### Form Validation & Error Display

When FormRequest validation fails:

1. Laravel automatically redirects with `$errors` in session
2. Use `$errors` in Blade to display field errors
3. Combine server-side + client-side validation for better UX

**Server-side (FormRequest)**: Always validate. Prevents invalid data.

**Client-side (JavaScript)**: Same rules. Prevents unnecessary requests, shows errors immediately.

Example in Blade form:

```blade
<div class="sw-field">
    <label class="sw-label" for="descripcion">Descripción</label>
    <input
        type="text"
        name="descripcion"
        id="descripcion"
        class="sw-input @error('descripcion') sw-error @enderror"
        value="{{ old('descripcion') }}"
        required>
    @error('descripcion')
        <small class="sw-hint-error">{{ $message }}</small>
    @enderror
</div>
```

Classes:

- `@error('field')` - checks if field has error
- `{{ old('field') }}` - retrieves submitted value
- `sw-error` - red border + error styling
- `sw-hint-error` - error message text (red)

Client validation (JavaScript):

```javascript
function validaCampos(form) {
    limpiarErrores(form);
    let esValido = true;

    const descripcion = form
        .querySelector('input[name="descripcion"]')
        .value.trim();
    if (!descripcion) {
        mostrarError(form, "descripcion", "Descripción es requerida");
        esValido = false;
    }

    return esValido;
}

function mostrarError(form, fieldName, mensaje) {
    const field = form.querySelector(`[name="${fieldName}"]`);
    field.classList.add("sw-error");

    const errorElement = document.createElement("small");
    errorElement.className = "sw-hint-error";
    errorElement.textContent = mensaje;
    field.parentElement.appendChild(errorElement);
}
```

If validation errors exist on page load:

```javascript
if ({{ $errors->any() ? 'true' : 'false' }}) {
    // Re-open form modal/section to show errors
    swOpenModal('form-modal');
}
```

---

### Service

Business logic lives here.

Use Services when:

- Multiple business steps
- Transactions
- Multiple models involved
- Reusable logic

Example:

```php
class FacturaService
{
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            return Factura::create($data);
        });
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $factura = Factura::findOrFail($id);
            $factura->update($data);
            return $factura;
        });
    }

    public function delete($id)
    {
        $factura = Factura::findOrFail($id);
        $factura->delete();
        return $factura;
    }
}
```

### Service Method Naming

**Differentiate Service responsibilities from Controller REST methods:**

The names below are examples, not an English-only vocabulary. Prefer descriptive business verbs in the project's established language. Existing names such as `listar` and `cambiarEstado` are valid. Do not rename working methods merely to match these examples.

| Purpose     | Controller  | Service                             |
| ----------- | ----------- | ----------------------------------- |
| List all    | `index()`   | `getAll()`, `list()`, `get()`       |
| Show one    | `show()`    | `getById()`, `findById()`, `find()` |
| Create form | `create()`  | — (not needed in service)           |
| Save new    | `store()`   | `create()`                          |
| Edit form   | `edit()`    | — (not needed in service)           |
| Update      | `update()`  | `update()`                          |
| Delete      | `destroy()` | `delete()`                          |

**Rules:**

- Services use descriptive business verbs; examples include `create`, `update`, `delete`, `get`, `find` and their domain-appropriate equivalents.
- Controllers use REST verbs: `index`, `show`, `store`, `update`, `destroy`
- Avoid: `index`, `show`, `edit`, `destroy` in services; `create` is valid
- Avoid: `get`, `find`, `delete` in controllers (use REST names instead)

**Example mapping:**

```php
// Controller
class PeriodoController {
    public function index() {
        $periodos = $this->periodoService->getAll();
        return view('periodo.index', ['periodos' => $periodos]);
    }

    public function store(StorePeriodoRequest $request) {
        $periodo = $this->periodoService->create($request->validated());
        return redirect()->route('periodo.show', $periodo);
    }

    public function update(UpdatePeriodoRequest $request) {
        $this->periodoService->update($request->id, $request->validated());
        return redirect()->route('periodo.index');
    }

    public function destroy(Request $request) {
        $this->periodoService->delete($request->id);
        return redirect()->route('periodo.index');
    }
}

// Service
class PeriodoService {
    public function getAll($filters = []) {
        return Periodo::query()->filter($filters)->paginate();
    }

    public function getById($id) {
        return Periodo::findOrFail($id);
    }

    public function create(array $data) {
        return DB::transaction(fn() => Periodo::create($data));
    }

    public function update($id, array $data) {
        return DB::transaction(function() use ($id, $data) {
            $periodo = $this->getById($id);
            $periodo->update($data);
            return $periodo;
        });
    }

    public function delete($id) {
        return DB::transaction(fn() => $this->getById($id)->delete());
    }
}
```

---

### Action (Optional)

Single reusable task.

Examples:

- GenerarNumeroFacturaAction
- ActualizarStockAction
- EnviarSriAction

Do not create Actions for everything.

---

### Model

Responsible for:

- Relationships
- Scopes
- Casts
- Persistence
- Entity behavior and local invariants, such as recurrence eligibility

Never:

- Heavy workflows
- External APIs
- Complex business processes

---

### Views / Blade / React

UI only.

Can:

- Render data
- Forms (with error display)
- Tables
- UI state
- Display validation errors (`$errors`)
- Client-side validation for UX (mirrors server rules)

Never:

- Query DB
- Business logic
- Official calculations
- Critical decisions
- Bypass FormRequest validation

Frontend is presentation + UX enhancement.

Backend is source of truth for business logic and data validation.

For frontend structure, naming, and report/export view organization, read `FRONTEND_ARCHITECTURE.md` in this same skill folder before creating or refactoring Blade views.

For query rules, export rules, and transaction rules, read `LARAVEL_APPLICATION_RULES.md` in this same skill folder before implementing backend flows.

## Suggested Structure

```txt
app/
├── Http/
│   ├── Controllers/
│   ├── Requests/
├── Services/
├── Actions/
├── Models/
├── DTOs/
├── Enums/
├── Support/
```

## Naming

Use business-oriented names:

- FacturaService
- StoreFacturaRequest
- EstadoFactura
- ActualizarStockAction

Avoid:

- Manager
- Helper
- Processor
- GeneralService

### Naming Consistency (cross-cutting)

The same concept must have exactly one name across every layer that
touches it — the controller, the service, the FormRequest, the Blade
`name=` attribute, the query-string key. A codebase that grew for
years without this discipline ends up with three spellings of "date
range" and four ways to read "the current tenant." Sort every naming
inconsistency into one of three tiers before touching anything —
mixing tiers in one pass is how a "safe" cleanup breaks a saved
bookmark:

| Tier | What the name touches | Fix |
|---|---|---|
| **Mechanical** | Only PHP internals — a local var, a private method, a class-internal helper. Nothing outside the file has to change in lockstep. | Rename within the authorized scope; lint and test as appropriate. |
| **Field-coupled** | Also a wire format — an HTML `name=`, a query-string key, a DB column. Every view/route/migration that speaks that string must change together, in the same commit. | Coordinated rename, not a blind find-replace — grep every layer first (controller, service, FormRequest, every Blade view, every test payload) and change them all at once. |
| **Domain call** | Two genuinely different concepts wearing similar clothes, or a deliberate split (an internal term next to the audience-facing one). | Don't rename. Document which term belongs to which audience instead. |

Concrete rules that came out of applying this to a real 47-item audit
(SoffCaja):

- **Tenant/current-company access**: where tenant isolation exists, use trusted context consistently. Do not infer tenancy from a creator user id. Evaluate shared accessors before introducing inheritance.
- **PDF generation**: always the framework's PDF facade
  (`\PDF::loadView(...)`), never instantiate the underlying PDF engine
  directly. Page footer / pagination stamping goes through one shared
  helper on the base Controller, never redrawn by hand per-controller
  — a hardcoded footer coordinate is a bug waiting for the next page
  size change.
- **Date-range filters**: pick one pair of names (e.g.
  `fechaDesde`/`fechaHasta`) and use it in the query string, the
  FormRequest rule keys (including cross-field rules like
  `after_or_equal:fechaDesde`), the Blade `name=`/`id=` attributes,
  the `$filters` array keys, and every service method signature that
  receives them. This is field-coupled — rename it everywhere in one
  change, verified by grepping controllers + services + views + tests
  for every old spelling before starting.
- **The mutated entity's id in a request body**: prefer an explicit
  `id_{entidad}` (`id_socio`, `id_deposito`) over a bare `id` when
  legibility matters more than REST convention — a bare `id` is
  ambiguous without checking which endpoint it's posted to. Whichever
  you choose, it's field-coupled: the FormRequest rule key, the
  controller's `$request->id_x`, and the hidden `<input name="id_x">`
  in the Blade form must all agree.
- **A field name that lies about what it holds** (e.g. `idtipo`
  actually meaning `idtipotransaccion`) outranks a merely-inconsistent
  one — propose a scoped correction and check compatibility before changing it.
- **Person/role terminology**: before unifying two names for what
  looks like the same person, check whether they're actually
  addressing two different audiences (staff-facing vs.
  self-service-portal-facing, internal vs. API-facing) rather than
  being sloppy duplication. If so, that's not an inconsistency to
  fix — document which term belongs to which audience so the next dev
  doesn't "fix" it either. A genuine duplication (the same cashier
  called `tesorero` in one layer and `recaudador`/`iduser` in
  another) *should* collapse to one term.
- **Flag/enum-like columns**: respect domain values and the existing schema; strings and integers can both be valid. Value/type changes are not naming cleanups. Verify data and migration rollback in isolation first.
- **Class / table / controller naming**: a Model is singular
  PascalCase, its Controller is `{Model}Controller`, its table is the
  snake_case plural of the model. When an existing codebase already
  diverges from this (a `Tipoahorros` model with no `$table` pointing
  at a `tipocuentas` table via a `TipoahorroController`) — renaming
  the **PHP class** is mechanical (git tracks it, tests catch a miss);
  renaming the **DB table** is a real migration with real risk (every
  environment that already ran the old migration needs the rename
  applied in order, and anything outside the app querying the table
  directly breaks silently). Price them separately, and default to
  **not** renaming code that already works correctly just to satisfy
  the convention — apply this naming scheme to new code from day one
  instead of retrofitting stable legacy code, unless the current name
  is actively causing bugs.

## UI examples

Use the Soffi UI skill for forms, validation feedback and modal markup. Do not duplicate Bootstrap/jQuery examples or custom component validation here. Backend validation remains authoritative.

## Final Rule

If code answers:

"What does the business do?"
→ Service or Action

"How is data validated?"
→ FormRequest

"How is data stored?"
→ Model

"How does the UI look?"
→ Blade / React

"How are errors shown?"
→ View with `$errors` + client JS for UX

## DTO and use-case decisions

- Use a typed DTO for shared structured input when a stable contract adds value, complex input, or structured data crossing module boundaries. Prefer immutability where appropriate; no new dependency without approval.
- DTOs do not receive Request, query storage or decide permissions. Contextual validation and domain invariants remain at their appropriate boundaries.
- Small CRUD within one capability may use validated arrays with documented shapes. Do not add DTOs solely to wrap trivial fields.
- Services group cohesive operations. Extract an Action when a specific use case benefits from its own identity and coordination. Never duplicate the use-case implementation between them.
- Interfaces require a real boundary or substitution need. Do not wrap every Eloquent model in a repository.

## Module boundaries

- Each datum has one owning module. Other modules call public operations instead of writing its tables or accessing internal implementations.
- Public operations may be concrete classes; interfaces need an additional reason.
- At boundaries expose identifiers, values or DTOs rather than Eloquent models, builders or loadable relationships.
- Define allowed dependencies and prohibit direct and indirect cycles. Check source and architecture controls; a graph alone is insufficient.
- Prefer synchronous in-process calls for immediate results. Events require justified independent reactions; do not add remote transport, messaging or outbox preemptively.
- Define ownership first and move files incrementally within approved use cases. Future microservice extraction still requires work on data, transactions, identity and operations.

## Verifiable changes

Adapted from [UB-Mode](https://github.com/unclebob/ub-mode/blob/master/SKILL.md): reproduce failures where feasible, change small verifiable units and preserve behavior during refactoring. Pure domain logic is useful where it fits; do not detach every Eloquent operation mechanically.
Use [soffiweb-verification](../soffiweb-verification/SKILL.md) for proportional checks. External guidance does not authorize dependencies, hooks, delegation, cleanup, commits or publication.

## External consumers and HTTP APIs

An internal module PublicApi is a PHP contract, not an Internet endpoint. Expose an operation externally only through an explicit adapter with its own authorization and response contract.

- Keep use cases independent of Request, redirects, session state and HTTP responses. Blade, API controllers, commands and jobs reuse the same business operation without duplicating invariants.
- Before an endpoint, identify its consumer (native mobile, browser frontend or server integration), allowed operations, record visibility and whether offline use or retries are required. Do not invent tenant isolation, offline synchronization or authentication requirements.
- Choose authentication for the actual consumer using installed versions and framework documentation. Do not install a package or implement custom authentication by default. Browser cookie sessions and native mobile credentials have different requirements.
- At each adapter establish a trusted actor and authorize the operation. Never trust client-provided author, role or company identifiers as proof of authority. Preserve the existing Blade permission policy or obtain an explicit decision when it is unclear.
- Map validated external input into a use-case DTO where appropriate. Internal DTOs are not automatically external schemas; response fields are explicitly allowlisted and must not expose model internals or credentials.
- Define pagination bounds, ordering, date/time convention, error responses and compatibility policy. Follow project API versioning conventions; a namespace alone does not provide compatibility.
- In Laravel prefer API Resources for HTTP representations where they fit. Business operations must not depend on Resources. Keep controllers and Resources in their owning module and register only approved routes.
- For retryable writes define idempotency and conflict behavior before enabling mobile retries. Add synchronization or durable delivery only for a real requirement.
- Validate one small authenticated end-to-end operation before expanding the endpoint surface. Do not generate an API for every CRUD automatically.

This extends the local ECC/UB-Mode adaptation: explicit boundaries, scoped security review and small behavior-verified increments. It does not replace the modular monolith or authorize packages, hooks or external publication.
