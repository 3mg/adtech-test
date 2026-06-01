DC := $(shell docker compose version >/dev/null 2>&1 && echo "docker compose" || echo "docker-compose")
APP = $(DC) exec -T app
TEST_ENV = -e APP_ENV=testing -e CACHE_STORE=array -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e QUEUE_CONNECTION=sync -e SESSION_DRIVER=array

.PHONY: all up down install migrate seed fresh artisan check test test-unit test-style build ensure-deps

all: down up install fresh build

up:
	cp -n .env.example .env || true
	test ! -f wallet-service.config.example.json || cp -n wallet-service.config.example.json wallet-service.config.json
	$(DC) up -d --build --wait --scale worker=4

install:
	$(APP) composer install
	$(APP) npm ci
	$(APP) sh -c 'if [ -z "$$APP_KEY" ]; then unset APP_KEY; php artisan key:generate; fi'

migrate:
	$(APP) php artisan migrate --force

seed:
	$(APP) php artisan db:seed --force

fresh:
	$(APP) php artisan migrate:fresh --seed --force

artisan:
	$(APP) php artisan $(cmd)

check:
	$(APP) php artisan proxies:check --wait

down:
	$(DC) down

build:
	$(APP) npm run build

ensure-deps:
	$(DC) run --rm app sh -c "test -x vendor/bin/pint || composer install; node -e \"require('./node_modules/eslint/package.json')\" >/dev/null 2>&1 || npm ci"

test-unit: ensure-deps
	$(DC) run --rm $(TEST_ENV) app php artisan test --testsuite=Unit

test-style: ensure-deps
	$(DC) run --rm app sh -c "vendor/bin/pint --test && npm run lint:check && npm run format:check && npm run types:check"

test: test-unit test-style
