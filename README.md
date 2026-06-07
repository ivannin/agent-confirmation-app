# Agent Confirmation App

Двухфакторное подтверждение команд AI-агента через Passkeys.

## Назначение

Приложение позволяет пользователям явно подтверждать команды, которые AI-агент получает по различным каналам связи (e-mail и др.). Агент обращается к приложению по REST API, получает уникальную ссылку и короткий код, передаёт их пользователю. Пользователь переходит по ссылке, выбирает корректный код из предложенных вариантов и подтверждает операцию через Passkey. При успехе приложение вызывает веб-хук агента.

## Основные возможности

- **Двухфакторное подтверждение**: выбор кода + Passkey аутентификация
- **WebAuthn / Passkeys**: собственная реализация без внешних сервисов
- **Личный кабинет**: управление ключами безопасности
- **REST API**: интеграция с AI-агентом через Bearer-авторизацию
- **Веб-хуки**: уведомление агента при успешном подтверждении

## Tech Stack

| Компонент | Технология |
|-----------|-----------|
| Язык | PHP 8 |
| Веб-сервер | Nginx |
| База данных | SQLite |
| Фронтенд | Серверный рендеринг (PHP + HTML + vanilla JS) |
| Аутентификация | WebAuthn / Passkeys |
| Контейнеризация | Docker + docker-compose |

## Быстрый старт

### Требования

- Docker Desktop
- Docker Compose

### Запуск

```bash
# Клонирование репозитория
git clone https://github.com/ivannin/agent-confirmation-app.git
cd agent-confirmation-app

# Копирование конфигурации
cp .env.example .env

# Запуск через Docker Compose
docker-compose up -d

# Приложение доступно по адресу
open http://localhost:8080
```

### Конфигурация

Отредактируйте `.env` файл:

```env
# REST API ключ (Bearer-токен для агента)
REST_API_KEY=your-secret-key

# Домен приложения
APP_URL=https://my.app

# WebAuthn RP ID (домен без протокола)
WEBAUTHN_RP_ID=my.app
```

Настройте пользователей в `config/users.json`:

```json
[
  {
    "email": "user@example.com",
    "webhook_url": "https://agent.webhook/endpoint",
    "webhook_key": "secret-key"
  }
]
```

## API Endpoints

### Создать запрос подтверждения

```bash
curl -X POST http://localhost:8080/api/confirm \
  -H "Authorization: Bearer your-secret-key" \
  -H "Content-Type: application/json" \
  -d '{
    "request_id": "ABC-123",
    "session_id": "user-session-456",
    "user_email": "user@example.com"
  }'
```

**Ответ:**
```json
{
  "short_code": "ABCD",
  "confirm_url": "https://my.app/confirm/abc123def456",
  "expires_at": "2026-06-07T12:30:00Z"
}
```

### Создать ссылку авторизации ЛК

```bash
curl -X POST http://localhost:8080/api/auth \
  -H "Authorization: Bearer your-secret-key" \
  -H "Content-Type: application/json" \
  -d '{"user_email": "user@example.com"}'
```

## Структура проекта

```
agent-confirmation-app/
├── docker/                  # Docker конфигурация
├── public/                  # Document root для Nginx
│   ├── index.php            # Точка входа
│   └── assets/              # CSS, JS
├── src/                     # PHP исходный код
│   ├── Controllers/         # API и Web контроллеры
│   ├── Services/            # Бизнес-логика
│   ├── Models/              # Модели данных
│   └── Middleware/         # Промежуточное ПО
├── templates/               # HTML шаблоны
├── config/                  # Конфигурация пользователей
├── storage/                 # SQLite БД, логи
├── docs/                    # Документация
├── .env.example             # Пример переменных окружения
└── docker-compose.yml       # Docker Compose конфигурация
```

## Документация

- [Техническое задание](docs/TZ.md)
- [Дизайн-спецификация](docs/DESIGN.md)

## Лицензия

MIT
