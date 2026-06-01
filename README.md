# Adtech

Проект сделан на основе `laravel/vue-starter-kit`:

```bash
laravel new adtech-test --using=laravel/vue-starter-kit
```

Фронтенд для прокси находится в `resources/js/pages/proxies` и подключается через Inertia. Остальной код в основном оставлен из starter kit.

Инфраструктура описана в `docker-compose.yml`, основные команды запуска вынесены в `Makefile`.

## Запуск

Нужен установленный Docker.

```bash
cp .env.example .env
make all
```

После запуска:

- приложение: http://localhost:8080
- OpenAPI UI: http://localhost:8081
- OpenAPI spec: http://localhost:8081/openapi.yaml

## Доступы

При загрузке фикстур создаются пользователи:

- админ: `admin@example.com` / `password`
- API-пользователь: `api_user@example.com` / `password`

API закрыт bearer-токенами:

- админ: `admin-api-token`
- API-пользователь: `api-user-token`

Для добавления, удаления и редактирования прокси в веб-интерфейсе нужно войти под админом.

## Прокси

Логика проверки прокси лежит в `app/Proxy` и изолирована для дальнейшего масштабирования.

В зависимости от типа прокси выбирается подходящий `ProxyChecker`, то есть реализация `ProxyCheckerInterface`. Сейчас поддерживаются:

- `http`
- `socks4`
- `socks5`
- `mtproxy`

## Периодическая проверка

Команда `proxies:check` добавлена в Laravel Schedule с интервалом 5 минут.

Команда только добавляет асинхронные jobs в очередь и завершает работу, поэтому стандартного `withoutOverlapping` недостаточно. Чтобы не запускать пересекающиеся проверки, команда сама контролирует, что предыдущие jobs уже выполнены.

Jobs исполняются четырьмя воркерами. Количество задаётся через `docker compose up --scale worker=4` в `Makefile`.
