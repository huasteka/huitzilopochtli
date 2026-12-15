# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Huitzilopochtli is a purchases and sales management REST API built on **Lumen 11** (PHP 8.3), returning **JSON:API** documents via `neomerx/json-api` v4. This repo is a git submodule of the parent `ometeotl` repository (`.git` is a gitdir pointer).

## Commands

```sh
composer install                      # install PHP deps
cp .env.example .env                  # then set DB_* (CI and production use pgsql)
php artisan migrate                   # run migrations
php -S localhost:9701 -t public       # serve locally (Docker image uses port 9704)

vendor/bin/phpunit                    # run all tests (PHPUnit 12)
vendor/bin/phpunit tests/ProductTest.php                       # one test file
vendor/bin/phpunit --filter testShouldCreateProductRequest     # one test method
composer test                         # tests + clover coverage (needs Xdebug, XDEBUG_MODE=coverage)

npm install                           # also runs `npm run apidoc` (postinstall)
npm run apidoc                        # regenerate API docs into public/ from @api annotations
```

Tests are HTTP-level feature tests that use `DatabaseMigrations` + `DatabaseTransactions`, so they need a real database reachable via `.env` (CI uses PostgreSQL 19 with database `huitzilopochtli_test`). There is no linter configured.

When PHP isn't installed locally, use `bash .claude/scripts/phpunit.sh [phpunit args]`: it runs the suite in Docker (PHP 8.3 + a throwaway Postgres 19, like CI) and falls back to local `vendor/bin/phpunit` when PHP, `vendor/` and `.env` exist. `bash .claude/scripts/phpunit.sh --down` removes the test database container. Project hooks in `.claude/` block edits to existing files in `database/migrations/` (add a new migration instead) and syntax-check PHP files after each edit.

## Architecture

**Routing** (`routes/web.php`): all endpoints live under `/api`. A `$createRestResource` closure registers the five standard routes (`index/store/show/update/destroy`) for each controller; `$createContactableResource` adds nested `/{resource}/{id}/contacts` routes (`storeContact/updateContact/destroyContact`) for suppliers and clients. `GET /` serves the generated apidoc `public/index.html`.

**Authentication**: every `/api` route requires `Authorization: Bearer <JWT>` as issued by the `zacatzontli` auth service (HS256, `user_id` and `exp` claims). `AuthServiceProvider` verifies it with `JWT_SECRET_KEY`, which is required and must match zacatzontli's. `GET /` is public. Each route also requires a permission (`can:<permission>`, see `routes/web.php`), read from the `auth::<user_id>` key that zacatzontli writes to Redis (`REDIS_URL`): no key is 401, a missing permission 403. Records are not scoped per user. Tests send a valid token automatically (`TestCase::call`).

**Request flow per resource** — Controller → Service → Repository → RequestReader, with a Validator alongside:
- `app/Http/Controllers/*Controller` extend `RestController`, which provides `createEncoder()` (JSON:API encoder from a `Model::class => Schema::class` map), `withJsonApi()`, `withStatus()`, and overrides `buildFailedValidationResponse()` to emit `{errors: [{status, messageKey, message}]}` with 422. Controllers query Eloquent directly for reads (`index` uses `Util\Pagination`, which reads the `page_size` query param) and delegate writes to the service. Update/destroy return 204; missing records return 404.
- `app/Services/<Domain>/` holds per-domain classes: `*Service` (extends `AbstractService`, exposes `validateOnCreate/validateOnUpdate` returning Laravel validation rule arrays, plus `create/update`), `*Validator` (implements `ValidatorInterface`), `*Repository` (extends `AbstractRepository`; persists models and nested relations), `*RequestReader` (maps request input to model attribute arrays via `readAttributes($request, Model::class)`, switching on the target class).
- Domain traits `*PropertyBuilder` (builds dotted nested input keys like `merchandise.retail_price`, via base `Services\PropertyBuilder`) and `*RequestChecker` (`has*()` checks for optional nested payloads) are shared between the Validator, Repository and RequestReader of a domain.
- Dependencies are resolved by Lumen's container through constructor type-hints; there are no explicit bindings.

**Shared abstractions** — two abstract Eloquent bases with matching service-layer bases:
- `App\Contactable` (polymorphic `contacts` morphMany) ← `Supplier`, `Client`, `DeliveryAddress`; service logic in `Services/Contactable/` (`ContactableController` is the shared controller base).
- `App\Deliverable` (soft-deleted, polymorphic `delivery` morphOne, abstract `merchandises()` belongsToMany) ← `Purchase`, `Sale`; `Services/Deliverable/DeliverableRepository` handles creating a `Delivery` with either an existing `delivery_address_id` or a new inline `DeliveryAddress` + contact. Pivot models are `MerchandisePurchase` / `MerchandiseSale`.
- `Product` has many `Merchandise` (prices); a product can be created/updated with a nested `merchandise` payload.

**Conventions**:
- Models (in `app/`, not `app/Models`) declare attribute names and relationship names as class constants (`Product::NAME`, `Deliverable::RELATIONSHIP_DELIVERY`); use these constants rather than string literals in readers, validators, schemas and tests.
- Every model has a JSON:API schema in `app/Schemas/` (extends `Neomerx\JsonApi\Schema\BaseSchema`).
- Controller and schema docblocks carry apidoc annotations (`@api`, `@apiDefine`, `@apiUse`); keep them updated when changing endpoints or payloads, since `public/` docs are generated from them.
- Test data comes from class factories in `database/factories/` (`Database\Factories\XFactory`, one per model, used as `App\X::factory()`; models opt in with `HasFactory` and factories set `$model`).
- Model timestamps serialise as ISO-8601 when a model is JSON-encoded directly (e.g. nested `contacts` on delivery addresses).
