SHELL := /bin/bash
.DEFAULT_GOAL := help

BUILDX_CONFIG ?= $(CURDIR)/.docker-buildx
DOCKER_CONFIG ?= $(CURDIR)/.docker
export BUILDX_CONFIG DOCKER_CONFIG

.PHONY: help init env up down build restart seed fresh demo-reset test lint stan shell logs

help:
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

init: env ## Поднять проект одной командой (Docker + миграции + демо-данные)
	mkdir -p $(BUILDX_CONFIG) $(DOCKER_CONFIG)
	docker compose up -d --build
	docker compose restart nginx
	@echo ""
	@echo "Полка запущена:"
	@echo "  Лендинг:  http://localhost:8080"
	@echo "  Кабинет:  http://localhost:8080/seller/0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f"
	@echo "  Админка:  http://localhost:8080/admin"
	@echo "  Демо:     http://localhost:8080/demo"

env: ## Создать .env из .env.example
	@test -f .env || cp .env.example .env

up: ## Запустить контейнеры
	docker compose up -d

down: ## Остановить контейнеры
	docker compose down

build: ## Пересобрать образы
	mkdir -p $(BUILDX_CONFIG) $(DOCKER_CONFIG)
	docker compose build

restart: ## Перезапустить приложение
	docker compose restart app nginx

seed: ## Запустить сидеры
	docker compose run --rm -e RUN_MIGRATIONS=false -e APP_SEED=false app php artisan db:seed --force

fresh: ## Пересоздать базу и демо-данные
	docker compose run --rm -e RUN_MIGRATIONS=false -e APP_SEED=false app php artisan migrate:fresh --seed --force

test: ## Запустить PHPUnit
	@docker compose exec -T db psql -U polka -d postgres -tc "SELECT 1 FROM pg_database WHERE datname='polka_test'" | grep -q 1 || docker compose exec -T db createdb -U polka polka_test
	docker compose run --rm --no-deps -e RUN_MIGRATIONS=false -e APP_SEED=false -e APP_ENV=testing -e DB_DATABASE=polka_test -e CACHE_STORE=array -e SESSION_DRIVER=array -e QUEUE_CONNECTION=sync app php artisan test --compact
	@docker compose exec -T app sh -c 'chown -R www-data:www-data storage bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache && php artisan view:clear' >/dev/null 2>&1 || true

backup: ## Сделать дамп базы в backups/
	@bash scripts/backup-db.sh

restore: ## Восстановить базу: make restore FILE=backups/polka_....sql.gz
	@bash scripts/restore-db.sh "$(FILE)"

lint: ## Форматирование Pint
	docker compose run --rm --no-deps -e RUN_MIGRATIONS=false -e APP_SEED=false app vendor/bin/pint --dirty

shell: ## Shell в контейнере приложения
	docker compose exec app sh

logs: ## Логи приложения
	docker compose logs -f app
