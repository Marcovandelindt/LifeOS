.PHONY: build install up down bash

build:
	docker-compose build

install: build
	docker-compose run --rm --no-deps app \
		composer create-project laravel/laravel . --prefer-dist --no-interaction
	@echo ""
	@echo "Laravel aangemaakt. Volgende stap: .env configureren en 'make up' draaien."

up:
	docker-compose up -d

down:
	docker-compose down

bash:
	docker-compose exec app bash
