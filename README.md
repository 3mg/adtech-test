Проект сделан на основе laravel/vue-starter-kit (```laravel new adtech-test --using=laravel/vue-starter-kit```)

Фронтенд прокси находится в resources/pages/proxies , подключается через Inertia, остальной код это шаблон из starter-kit.

Инфраструктура – docker-compose, команды для запуска добавлены в Makefile.

## Запуск (должен быть установлен docker)

```
cp .env.example .env
make all
```

По умолчанию сайт будет доступен тут http://localhost:8080
Для добавления / удаления / редактирования прокси нужно быть залогиненным под админом.
При загрузке фикстур добавляется админ admin@example.com / password

