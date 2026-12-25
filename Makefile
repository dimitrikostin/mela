# Короткие команды для локальной разработки
up:        ## запустить (http://localhost:8080)
	docker compose up -d --build
	@echo "→ http://localhost:8080"
up-s3:     ## запустить с MinIO (локальный S3). В .env: MEDIA_DISK=s3 + блок MinIO
	docker compose --profile s3 up -d --build
seed:      ## демо-данные: города, категории, 240 объявлений с фото
	docker compose exec app php artisan db:seed --force
fresh:     ## пересоздать БД с демо-данными
	docker compose exec app php artisan migrate:fresh --seed --force
down:
	docker compose down
logs:
	docker compose logs -f app queue nginx
sh:
	docker compose exec app sh
restart-queue: ## после правок кода воркер очереди нужно перезапустить
	docker compose restart queue
optimize:  ## «боевые» кэши Laravel (конфиг, маршруты, шаблоны, события)
	docker compose exec app php artisan optimize
	docker compose exec app php artisan view:cache
.PHONY: up up-s3 seed fresh down logs sh restart-queue optimize
