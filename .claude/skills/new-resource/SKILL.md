---
name: new-resource
description: Use when adding a new REST resource (entity + endpoints) to huitzilopochtli, or adding fields/nested payloads to an existing one. Covers migration, model, JSON:API schema, service layer, controller, apidoc, route, factory and tests.
---

# Adding or changing a REST resource

Reference implementation: **Product** — `app/Product.php`, `app/Schemas/ProductSchema.php`, `app/Services/Product/*`, `app/Http/Controllers/ProductController.php`, `tests/ProductTest.php`. Mirror its style. Below, `X` is the PascalCase model name and `xs` its plural route/table name.

Pick the right base first:
- Resource with contacts (`/xs/{id}/contacts`)? Follow **Supplier**/**Client**: model extends `App\Contactable`, service extends `Services\Contactable\ContactableService`, controller extends `ContactableController`, route uses `$createContactableResource`.
- Purchase/sale-like document with merchandise items and an optional delivery? Follow **Purchase**/**Sale**: model extends `App\Deliverable`, repository extends `Services\Deliverable\DeliverableRepository`, plus a pivot model like `MerchandisePurchase`.
- Otherwise: plain `Model`, `AbstractService`, `RestController`, like Product.

Work through each step that applies:

1. **Migration** — a **new** file `database/migrations/YYYY_MM_DD_HHMMSS_<description>.php` (never edit an existing migration; a hook blocks it). Use `increments('id')`, `timestamps()`, and `softDeletes()` if the model uses `SoftDeletes`. Foreign keys are `<relation>_id`.
2. **Model** (`app/X.php`, not `app/Models/`) — `final class`, a `const` for every attribute (`const NAME = 'name';`) and relationship (`const RELATIONSHIP_FOO = 'foo';`), `$fillable` built from those constants, and relation/helper methods (`createFoo(array $attributes)`) the repository can call.
3. **JSON:API schema** (`app/Schemas/XSchema.php`) — extends `Neomerx\JsonApi\Schema\BaseSchema`; `getType()` returns the plural type, `getAttributes()` uses the model constants, `getRelationships()` returns related models if the response includes them. Add the `@apiDefine ResponseXJson` block above the class.
4. **Service layer** (`app/Services/X/`), wired only by constructor type-hints (no container bindings):
   - `XRequestReader` extends `AbstractRequestReader`; `readAttributes($request, $type)` switches on the target model class and maps request input to attribute arrays using the constants.
   - `XValidator` implements `ValidatorInterface`; `getValidationRulesOnCreate` usually extends the update rules with create-only rules (e.g. `unique:xs`).
   - `XRepository` extends `AbstractRepository`; `create`/`update` read attributes through the request reader and persist the model and any nested relations.
   - `XService` extends `AbstractService` (`final`, constructor takes `XValidator`, `XRepository`); `create`/`update` delegate to the repository.
   - Nested payloads (like Product's `merchandise`): add `XPropertyBuilder` (uses `Services\PropertyBuilder`, builds dotted keys such as `merchandise.retail_price`) and `XRequestChecker` (`hasFoo($request)`) traits, shared by the validator, repository and reader.
5. **Controller** (`app/Http/Controllers/XController.php`) — extends `RestController` (or `ContactableController`), receives `XService` in the constructor, and implements `index` (`Pagination::getInstance($request)->getPageSize()` + `paginate`), `store` (validate, create, **201** with the encoded model), `show`, `update` (**204**), `destroy` (**204**), returning **404** via a `findXAndExecuteCallback` helper. Uniqueness rules on update must exclude the record's own id, as in `ProductController::update`. The encoder map (`createEncoder([...])`) must list every model class the response includes. Each action gets an `@api` block (`@apiVersion 1.0.0`, `@apiGroup`, `@apiName`, `@apiUse RequestPagination` for index, `@apiUse ResponseXJson`, `@apiUse ResponseErrorJson`), and the request body gets an `@apiDefine RequestXJson` block.
6. **Route** — one line in `routes/web.php` inside the `/api` group: `$createRestResource($router, 'XController', 'xs', 'xId');`, with the contactable callback if needed. Extra endpoints go right after it, like `products.find-by-code`.
7. **Factory** — `database/factories/XFactory.php` (namespace `Database\Factories`, extends `Illuminate\Database\Eloquent\Factories\Factory`, sets `protected $model = X::class;`, `definition()` uses the model constants and `$this->faker->...()` method calls), and add `use HasFactory;` to the model. Tests use `App\X::factory()->make()`, `->create()` and `->count($n)`.
8. **Tests** (`tests/XTest.php`, extends `TestCase`) — follow `tests/ProductTest.php`: `testShouldFindAllXsRequest`, `testShouldFindOneXRequest`, `testShouldCreateXRequest`, `testShouldUpdateXRequest`, `testShouldDestroyXRequest`, plus nested-payload variants. Use `$this->json(...)`, `seeStatusCode(Illuminate\Http\Response::HTTP_...)`, `seeJsonStructure`/`seeJson` on `data.attributes`, and `seeInDatabase`. Cover a 404 and a 422 (validation) case for new resources.
9. **Verify** — run the `run-tests` skill (`bash .claude/scripts/phpunit.sh tests/XTest.php`, then the whole suite). If Node is set up, `npm run apidoc` regenerates the docs in `public/` (gitignored).
