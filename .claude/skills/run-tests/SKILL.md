---
name: run-tests
description: Run the huitzilopochtli PHPUnit suite, a single test file, or a single test method. Works without a local PHP install by running PHP 7.4 and PostgreSQL 9.6 in Docker, like CI.
---

# Running the tests

Argument (optional): a test file path (`tests/ProductTest.php`) or a test method name. No argument = whole suite.

1. **Run** through the project script, which picks the environment for you:
   ```sh
   bash .claude/scripts/phpunit.sh                                   # whole suite
   bash .claude/scripts/phpunit.sh tests/ProductTest.php             # one file
   bash .claude/scripts/phpunit.sh --filter testShouldCreateProductRequest   # one test
   ```
   Any extra arguments go straight to phpunit.
   - **Local mode** is used when `php`, `vendor/bin/phpunit` and `.env` all exist; the database comes from `.env`.
   - **Docker mode** otherwise: it builds `huitzilopochtli-test:php7.4` from `.claude/docker/php-test.Dockerfile`, starts or reuses the container `huitzilopochtli-test-db` (`postgres:9.6-alpine`, database `huitzilopochtli_test`), and runs `composer install` + phpunit with the repo mounted. `vendor/` lives in the Docker volume `huitzilopochtli-vendor`, not on the host.
   - The first Docker run builds the image and pulls Postgres, so it takes a few minutes; give the command a long timeout (10 minutes). Later runs take seconds plus the suite time.

2. **Report** the phpunit summary line (`OK (N tests, M assertions)` or `Tests: N, Assertions: M, Failures: F`) and, for each failure or error, the test name, expected vs actual, and `file:line`. Don't paraphrase a failure into a pass.

3. **Troubleshooting**
   - Every test migrates the schema (`DatabaseMigrations`). If failures mention existing tables or odd leftover data, reset the database with `bash .claude/scripts/phpunit.sh --down` and run again.
   - "Docker daemon is not available": ask the user to start Docker Desktop.
   - After changing `composer.json`, the next run's `composer install` picks it up. If the vendor volume seems broken, `docker volume rm huitzilopochtli-vendor`.
   - Coverage (`composer test`) needs Xdebug, which the Docker image doesn't include; only mention coverage if the user asks.

4. When finished with tests for the session, `bash .claude/scripts/phpunit.sh --down` removes the database container and network (the image and vendor volume stay cached).
