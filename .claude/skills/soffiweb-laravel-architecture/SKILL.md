---
name: soffiweb-laravel-architecture
description: "Use for Laravel projects to enforce clean monolithic architecture, separation of responsibilities, and backend-first business logic. Applies to Blade, Laravel legacy, and Inertia projects. Triggers when refactoring controllers, creating services, implementing features with business logic, or reviewing architectural structure."
license: MIT
metadata:
    author: soffiweb
    version: "1.0"
---

# Laravel Architecture

## Core Rule

Always enforce clean Laravel architecture.

Flow:

Request
→ Controller
→ FormRequest
→ Service
→ Action (optional)
→ Model / DB
→ Response

Controllers coordinate.

Services process business logic.

Models store and relate data.

Views only render UI.

## Responsibilities

### Controller

Responsible for:

- Receive request
- Call FormRequest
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
    $('#form-modal').modal('show');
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

**Differentiate Service methods from Controller REST methods:**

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

- Services use business-oriented verbs: `create`, `update`, `delete`, `get`, `find`
- Controllers use REST verbs: `index`, `show`, `store`, `update`, `destroy`
- Avoid: `index`, `show`, `create`, `edit`, `destroy` in services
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

## Complete Example: Modal Form with Real-time Error Display

Scenario: Create periodo (accounting period) in a modal.

**1. FormRequest** (`StorePeriodoRequest.php`):

```php
public function rules()
{
    return [
        'descripcion' => 'required|string|max:255',
        'fecha_inicio' => 'required|date|date_format:Y-m-d',
        'fecha_fin' => 'required|date|date_format:Y-m-d|after_or_equal:fecha_inicio',
    ];
}
```

**2. Controller** (`PeriodoController.php`):

```php
public function store(StorePeriodoRequest $request, PeriodoService $service)
{
    $service->store($request->validated(), auth()->user()->idempresa);
    return redirect('periodo');
}
```

**3. Service** (`PeriodoService.php`):

```php
public function store(array $data, $idempresa)
{
    return DB::transaction(function () use ($data, $idempresa) {
        return Periodo::create([...$data, 'idempresa' => $idempresa]);
    });
}
```

**4. Blade Form** (`periodo/form.blade.php`):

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

**5. View Index** (`index.blade.php`):

```blade
<!-- Modal -->
<div class="modal fade" id="form-modal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('periodo.store') }}" method="post" onsubmit="return validaCampos(this)">
                @csrf
                @include('periodo.form')
            </form>
        </div>
    </div>
</div>

<script>
// Show modal if validation errors exist
if ({{ $errors->any() ? 'true' : 'false' }}) {
    $('#form-modal').modal('show');
}

// Client-side validation
function validaCampos(form) {
    limpiarErrores(form);
    let esValido = true;

    const descripcion = form.querySelector('input[name="descripcion"]').value.trim();
    if (!descripcion) {
        mostrarError(form, 'descripcion', 'Descripción requerida');
        esValido = false;
    }

    return esValido;
}

function mostrarError(form, fieldName, mensaje) {
    const field = form.querySelector(`[name="${fieldName}"]`);
    field.classList.add('sw-error');
    const err = document.createElement('small');
    err.className = 'sw-hint-error';
    err.textContent = mensaje;
    field.parentElement.appendChild(err);
}

function limpiarErrores(form) {
    form.querySelectorAll('.sw-input').forEach(f => {
        f.classList.remove('sw-error');
        const msg = f.parentElement.querySelector('.sw-hint-error');
        if (msg) msg.remove();
    });
}
</script>
```

Flow:

1. User submits form with invalid data
2. Client validation runs → shows error in field (red border + message)
3. If user ignores or bypasses client validation → server validates via FormRequest
4. FormRequest fails → redirects with `$errors` in session
5. JavaScript detects errors → reopens modal
6. User sees server-validated errors in fields

---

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
