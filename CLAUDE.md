# FacturacionLoop — Project Context

Sistema de facturación electrónica CFDI 4.0 (SAT México) para empresa única, sobre Laravel 13 + Filament v5 + PostgreSQL 18 + PHP 8.5, corriendo en Sail.

**Core value:** crear una factura CFDI 4.0 en Filament, timbrarla con Finkok (PAC) y obtener un XML timbrado con UUID válido ante el SAT.

## Stack específico del dominio

Librerías fiscales (ya en `composer.json`, no agregar alternativas sin aprobación):

- `eclipxe/cfdiutils` — generación y validación de XML CFDI 4.0.
- `phpcfdi/credentials` — lectura y operación con CSD (.cer, .key).
- `phpcfdi/finkok` — cliente SOAP del PAC Finkok.
- `phpcfdi/cfdi-cleaner` — limpieza previa al timbrado.
- `spatie/laravel-data` v4 — DTOs (ver convención abajo).
- `brick/math` / `bcmath` — aritmética exacta para Complemento Pagos 2.0.
- `typesense/typesense-php` + `laravel/scout` v11 — búsqueda full-text.

## Arquitectura

Layout estándar del proyecto — apégate a él; no introduzcas nuevas carpetas base sin aprobación:

- `app/Actions/` — casos de uso invocables (single-purpose). Subcarpetas por dominio:
  - `app/Actions/Cfdi/` — lifecycle CFDI: `CreateCfdiDraftAction`, `UpdateCfdiDraftAction`, `AssignFolioAction`, `BuildCfdiXmlAction`, `ValidateCfdiXsdAction`, `SealCfdiAction`, `StampCfdiAction`, `MarkCfdiFailedAction`.
  - `app/Actions/Calculations/` — cálculos fiscales con `brick/math`: `CalculateTaxesAction`, `CalculateTotalAction`, `CalculateCfdiTotalsAction`.
  - Raíz `app/Actions/` — acciones de Emisor/Receptor/Producto/CSD (`UploadCsdAction`, `ActivateCsdAction`, `DeactivateCsdAction`, `ValidateCsdExpiryAction`, `Update/Create*Action`).
- `app/Data/` — DTOs de Spatie Laravel Data. **Obligatorio** para pasar datos estructurados entre capas (Filament → Actions → Services). No uses arrays tipados con PHPDoc.
  - DTOs CFDI: `CfdiData`, `CfdiConceptoData`, `CfdiConceptoImpuestoData`, `CfdiRelacionadoData`, `CfdiTimbreData`, `CfdiDataMapper`.
  - DTOs cálculo: `TaxLineData`, `TaxResultData`, `TotalResultData`.
  - DTOs PAC: `app/Data/Pac/` — `PacStampRequest`, `PacStampResult`, `PacCancelRequest`, `PacCancelResult`, `PacStatus`.
- `app/Builders/` — Eloquent builders personalizados con `#[UseEloquentBuilder]` (ver `CfdiBuilder`, `CsdBuilder`).
- `app/Services/Pac/` — abstracción de PAC organizada en subcarpetas:
  - `Contracts/PacServiceInterface.php` — contrato. Nuevos PACs implementan esta interfaz sin tocar la pipeline de timbrado.
  - `Finkok/` — adapter v1: `FinkokPacService`, `FinkokFaultMapper`, `FinkokSettingsFactory`.
  - `Support/IdempotencyHash.php` — utilidades cross-PAC.
- `app/Enums/` — enums de estado (`CfdiStatus`, `CsdStatus`, `FinkokFaultCode`, `TipoDeComprobanteEnum`).
- `app/Jobs/` — `StampCfdiJob` orquesta la llamada al PAC. **Nunca** llames al PAC sincrónicamente desde una acción de Filament.
- `app/Filament/` — `Resources/`, `Pages/`, `Widgets/`. `EmisorSettings` es un singleton settings page; `CsdExpiryWarningWidget` muestra alerta de vencimiento.

## Convenciones locales

- **DTOs sobre arrays.** Usa o reusa un DTO en `app/Data/` antes de crear uno nuevo. Revisa existentes primero (`CfdiData`, `CfdiConceptoData`, `CfdiConceptoImpuestoData`, `CfdiRelacionadoData`, `CfdiTimbreData`, `EmisorData`, `ReceptorData`, `ProductoData`, `ProductoAduanaData`, `CsdData`, `UploadCsdData`, `TaxLineData`, `TaxResultData`, `TotalResultData`, `Pac/*`). Usa `CfdiDataMapper` para mapear entre `CfdiData` y la representación que consume `eclipxe/cfdiutils`.
- **Nombres de relación explícitos.** En Eloquent, DTOs anidados y `->relationship()` de Filament usa el nombre completo del modelo relacionado en camelCase (`productoAduana()`, no `aduana()`). Evita abreviaciones que confundan a quien lea el código sin contexto.
- **CSD cifrado siempre.** La `.key` y su passphrase nunca se almacenan en texto plano: `Crypt::encryptString` para los bytes de la .key + cast `'encrypted'` Eloquent para el passphrase. La `.cer` sí se guarda sin cifrar (se necesita cruda al firmar cada factura).
- **Activación explícita de CSD.** Subir un CSD nunca lo activa: requiere `ActivateCsdAction` aparte. Regla de negocio en la capa de dominio.
- **Tablas con pluralización española.** Modelos SAT con nombres en español necesitan `protected $table` explícito (Laravel auto-pluraliza en inglés). Ver `TipoDeComprobante::$table = 'tipos_comprobante'`.
- **ValidaRfc requiere flag `/u`.** La regla `app/Rules/ValidaRfc.php` usa regex con flag Unicode — sin `/u`, Ñ (2 bytes UTF-8) rompe RFCs mexicanos válidos. No es `ImplicitRule`: combínala con `required` si la presencia importa.
- **Precisión decimal CFDI.** `precio_unitario` y campos monetarios usan `decimal(12,6)` (6 decimales requeridos por CFDI 4.0 para ValorUnitario). Cálculos de Pagos 2.0 con `brick/math` o `bcmath`, nunca floats.
- **Filament v5 `deferLoading()`** en Resources que leen catálogos grandes (`ClaveProdServ` ~53K, `ClaveUnidad` ~2K). Selects de esos catálogos usan `getSearchResultsUsing()` con límite de 50 — no cargues todas las opciones.
- **Filament v5 row actions** viven en la tabla vía `recordActions()`, no en `ListRecords`. Actions se importan de `Filament\Actions\*`, nunca de `Filament\Tables\Actions\*` ni `Filament\Forms\Actions\*`.
- **Filament v5 property types** al sobrescribir: `$navigationIcon: string|BackedEnum|null`, `$navigationGroup: string|UnitEnum|null`, `$view: string` (instance, no static) en `Page`/`Widget`.

## Planificación GSD

El proyecto usa GSD (Get Shit Done) para planificación spec-driven. No edites artefactos de `.planning/` a mano sin usar los comandos `/gsd:*`:

- `.planning/PROJECT.md` — requirements y decisiones clave.
- `.planning/ROADMAP.md` — fases 1–9 + Phase 3.1 (insertada) + Phase 10 (ProductoAduana maestro para CCE 2.0).
- `.planning/STATE.md` — posición actual; fuente de verdad del progreso.
- `.planning/phases/<NN-slug>/` — cada fase con `PLAN.md`, `CONTEXT.md`, verificaciones.

Estado actual (verifica con `STATE.md` — puede haber avanzado): milestone v1.0 `executing`, Phase 04 (CFDI base y timbrado) en ejecución (plan 1 de 14); Phases 1, 2, 3, 3.1, 10 completadas; Phases 5–9 aún no iniciadas.

## Comandos útiles

- `vendor/bin/sail artisan sat:export-csv` — convierte XLS del SAT a CSV para seeders (reemplaza exportación manual).
- Pipeline de tests: `vendor/bin/sail artisan test --compact --filter=<name>` — nunca corras toda la suite sin filtro.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `vendor/bin/sail composer show --direct` to list direct dependencies with versions, or `vendor/bin/sail composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `vendor/bin/sail artisan route:list`). Use `vendor/bin/sail artisan list` to discover available commands and `vendor/bin/sail artisan [command] --help` to check parameters.
- Inspect routes with `vendor/bin/sail artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `vendor/bin/sail artisan config:show app.name`, `vendor/bin/sail artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `vendor/bin/sail artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `vendor/bin/sail artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== sail rules ===

# Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands with `vendor/bin/sail`. Examples:
    - Run Artisan Commands: `vendor/bin/sail artisan migrate`
    - Install Composer packages: `vendor/bin/sail composer install`
    - Execute Node commands: `vendor/bin/sail npm run dev`
    - Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `vendor/bin/sail artisan list` and check their parameters with `vendor/bin/sail artisan [command] --help`.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `vendor/bin/sail artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/sail bin pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test --format agent`, simply run `vendor/bin/sail bin pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `vendor/bin/sail artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `vendor/bin/sail artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/sail bin pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
