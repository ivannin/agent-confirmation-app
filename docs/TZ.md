# Техническое задание: Приложение подтверждения команд AI-агента

## 1. Общее описание

Приложение обеспечивает двухфакторное подтверждение команд, которые AI-агент получает по различным каналам связи (e-mail и др.). Агент обращается к приложению по REST API, получает уникальную ссылку и короткий код, передаёт их пользователю. Пользователь переходит по ссылке, выбирает корректный код из предложенных вариантов и подтверждает операцию через Passkey. При успехе приложение вызывает веб-хук агента.

## 2. Технологический стек

| Компонент | Технология |
|-----------|-----------|
| Язык | PHP 8 (без фреймворка) |
| Веб-сервер | Nginx |
| PHP-обработчик | PHP-FPM |
| База данных | SQLite |
| Фронтенд | Серверный рендеринг (PHP + HTML + vanilla JS) |
| Аутентификация | WebAuthn / Passkeys (собственная реализация) |
| Контейнеризация | Docker + docker-compose |
| Отладка | Xdebug в Docker |

## 3. Структура проекта

```
agent-confirmation-app/
├── docker-compose.yml
├── docker/
│   ├── php/
│   │   ├── Dockerfile
│   │   └── php.ini
│   └── nginx/
│       ├── Dockerfile
│       └── default.conf
├── public/                  # Document root для Nginx
│   ├── index.php            # Точка входа, фронт-контроллер
│   └── assets/
│       ├── css/
│       └── js/
├── src/
│   ├── Router.php           # Простой роутер
│   ├── Request.php          # Обёртка над HTTP-запросом
│   ├── Response.php         # Обёртка над HTTP-ответом
│   ├── Database.php         # Обёртка над SQLite (PDO)
│   ├── Config.php           # Загрузка .env и конфигурации
│   ├── Controllers/
│   │   ├── Api/
│   │   │   ├── ConfirmController.php    # API: создание запроса подтверждения
│   │   │   └── AuthController.php       # API: создание ссылки авторизации ЛК
│   │   └── Web/
│   │       ├── ConfirmPageController.php  # Страница подтверждения
│   │       ├── AccountController.php      # Личный кабинет
│   │       └── PasskeyController.php      # WebAuthn challenge/verify
│   ├── Services/
│   │   ├── ConfirmationService.php   # Логика подтверждения команд
│   │   ├── SessionService.php        # Управление сессиями
│   │   ├── WebhookService.php        # Вызов веб-хуков
│   │   ├── PasskeyService.php        # WebAuthn логика
│   │   └── CodeGenerator.php         # Генерация коротких кодов
│   ├── Models/
│   │   ├── User.php
│   │   ├── ConfirmationSession.php
│   │   ├── AccountSession.php
│   │   └── PasskeyCredential.php
│   └── Middleware/
│       ├── BearerAuth.php            # Проверка Bearer-токена для API
│       └── AccountSessionAuth.php    # Проверка сессии ЛК
├── config/
│   └── users.json           # Конфигурация пользователей (веб-хуки)
├── templates/
│   ├── confirm.php          # Шаблон страницы подтверждения
│   ├── account.php          # Шаблон личного кабинета
│   └── layouts/
│       └── base.php         # Базовый HTML-шаблон
├── webhooks/
│   └── success.json         # Шаблон тела веб-хука при успехе
├── storage/
│   └── .db.sqlite           # Файл БД (создаётся автоматически)
├── .env                     # Переменные окружения
└── .env.example             # Пример переменных окружения
```

## 4. Конфигурация

### 4.1 Файл `.env`

```env
# Путь к конфигу пользователей
USERS_CONFIG_PATH=config/users.json

# Ключ REST API (Bearer-токен для агента)
REST_API_KEY=abcd-1234-efda

# Путь к SQLite базе данных
DB_PATH=storage/.db.sqlite

# TTL ссылки подтверждения (секунды)
CONFIRM_LINK_TTL=600

# TTL ссылки авторизации ЛК (секунды)
ACCOUNT_LINK_TTL=1800

# Домен приложения (для генерации ссылок)
APP_URL=https://my.app

# WebAuthn RP ID (домен без протокола)
WEBAUTHN_RP_ID=my.app

# WebAuthn RP Name
WEBAUTHN_RP_NAME=OpenClaw Confirmation

# Режим отладки (подробные ошибки)
APP_DEBUG=false
```

### 4.2 Файл `config/users.json`

```json
[
  {
    "email": "user@example.com",
    "webhook_url": "https://openclaw.app/webhook",
    "webhook_key": "abc-123-dfe"
  }
]
```

### 4.3 Файл `webhooks/success.json`

```json
{
  "action": "create_flow",
  "goal": "Accepted %XXX% for %YYY%",
  "status": "queued",
  "notifyPolicy": "done_only"
}
```

Переменные `%XXX%` и `%YYY%` подставляются из запроса подтверждения.

## 5. Сущности данных

### 5.1 ConfirmationSession (сессия подтверждения)

| Поле | Тип | Описание |
|------|-----|----------|
| id | int | Автоинкрементный ID |
| token | string | Случайная строка для URL (уникальная) |
| agent_request_id | string | Код запроса XXX от агента |
| agent_session_id | string | Сессия YYY агента |
| user_email | string | E-mail пользователя |
| short_code | string | Сгенерированный короткий код (4 символа) |
| fake_codes | string (JSON) | Массив фейковых кодов |
| status | string | pending / confirmed / failed / expired |
| attempts | int | Счётчик неудачных попыток (макс. 2) |
| created_at | datetime | Время создания |
| expires_at | datetime | Время истечения (created_at + CONFIRM_LINK_TTL) |

### 5.2 AccountSession (сессия личного кабинета)

| Поле | Тип | Описание |
|------|-----|----------|
| id | int | Автоинкрементный ID |
| token | string | Случайная строка для URL (уникальная) |
| user_email | string | E-mail пользователя |
| status | string | active / expired / closed |
| created_at | datetime | Время создания |
| expires_at | datetime | Время истечения (created_at + ACCOUNT_LINK_TTL) |

### 5.3 PasskeyCredential (зарегистрированный Passkey)

| Поле | Тип | Описание |
|------|-----|----------|
| id | int | Автоинкрементный ID |
| user_email | string | E-mail владельца |
| credential_id | string | ID креденшала (base64url) |
| public_key | string | Публичный ключ (PEM или binary) |
| sign_count | int | Счётчик подписей |
| created_at | datetime | Время регистрации |
| name | string | Человекочитаемое имя ключа (необязательное) |

### 5.4 User (пользователь)

Не хранится в БД. Загружается из `config/users.json`.

| Поле | Тип | Описание |
|------|-----|----------|
| email | string | E-mail пользователя (ID) |
| webhook_url | string | URL веб-хука агента |
| webhook_key | string | Bearer-ключ для вызова веб-хука |

## 6. REST API

Все API-эндпоинты требуют заголовок `Authorization: Bearer <REST_API_KEY>`.
Формат запросов и ответов: JSON (`Content-Type: application/json`).

### 6.1 POST /api/confirm — Создать запрос подтверждения

**Запрос:**

```json
{
  "request_id": "XXX",
  "session_id": "YYY",
  "user_email": "user@example.com"
}
```

| Поле | Обязательное | Описание |
|------|:---:|----------|
| request_id | да | Уникальный код запроса агента |
| session_id | да | Сессия пользователя в агенте |
| user_email | да | E-mail пользователя |

**Ответ (201):**

```json
{
  "short_code": "ABCD",
  "confirm_url": "https://my.app/confirm/abcdef122345",
  "expires_at": "2026-06-07T12:30:00Z"
}
```

**Ошибки:**

| Код | Условие |
|-----|---------|
| 400 | Отсутствуют обязательные поля |
| 401 | Неверный Bearer-токен |
| 404 | Пользователь не найден в config/users.json |

### 6.2 POST /api/auth — Создать ссылку авторизации ЛК

**Запрос:**

```json
{
  "user_email": "user@example.com"
}
```

**Ответ (201):**

```json
{
  "account_url": "https://my.app/account/abcdef122345",
  "expires_at": "2026-06-07T12:30:00Z"
}
```

**Ошибки:**

| Код | Условие |
|-----|---------|
| 400 | Отсутствует user_email |
| 401 | Неверный Bearer-токен |
| 404 | Пользователь не найден |

### 6.3 GET /api/confirm/{token} — Статус подтверждения

**Ответ (200):**

```json
{
  "status": "pending",
  "short_code": "ABCD",
  "expires_at": "2026-06-07T12:30:00Z"
}
```

Используется агентом для опроса статуса (polling).

## 7. Веб-страницы (серверный рендеринг)

### 7.1 Страница подтверждения — GET /confirm/{token}

**Логика:**

1. Найти `ConfirmationSession` по `token`.
2. Если не найдена, `status != pending` или `expires_at < now` — показать страницу «Ссылка недействительна или истекла».
3. Показать пользователю **три кода** в случайном порядке: один настоящий (`short_code`) и два фейковых (`fake_codes`). Порядок перемешивается при каждой загрузке, но фейковые коды генерируются один раз при создании сессии и не меняются.
4. Пользователь тапает на код.

**После выбора кода:**

1. Вызвать WebAuthn-аутентификацию (Passkey).
2. При успешной аутентификации проверить выбранный код:
   - **Код верный** → `status = confirmed`, показать «Подтверждено», вызвать веб-хук агента.
   - **Код неверный** → инкрементировать `attempts`:
     - `attempts == 1` → показать «Подтверждение не выполнено», кнопка «Попробовать снова».
     - `attempts >= 2` → показать «НЕВЕРНО, попросите агента выслать повторный запрос», `status = failed`, закрыть сессию.

### 7.2 Страница авторизации ЛК — GET /account/{token}

**Логика:**

1. Найти `AccountSession` по `token`.
2. Если не найдена, `status != active` или `expires_at < now` — показать «Ссылка недействительна или истекла».
3. Отобразить личный кабинет.

### 7.3 Личный кабинет

**Разделы:**

- **Список ключей Passkey**: таблица с именем ключа, датой регистрации, кнопкой «Удалить».
- **Добавление ключа**: кнопка «Добавить Passkey», запускающая WebAuthn-регистрацию через JS.
- **Удаление ключа**: POST-запрос с подтверждением, удаляет `PasskeyCredential` из БД.

## 8. WebAuthn / Passkeys (собственная реализация)

### 8.1 Регистрация ключа (ЛК)

**Эндпоинты:**

- `POST /passkey/register/options` — генерация `PublicKeyCredentialCreationOptions`
- `POST /passkey/register/verify` — верификация ответа аутентификатора

**Поток:**

1. Сервер генерирует challenge (случайные 32 байта, base64url), сохраняет в `AccountSession`.
2. JS вызывает `navigator.credentials.create()` с полученными options.
3. JS отправляет результат на `/passkey/register/verify`.
4. Сервер верифицирует attestation:
   - Проверяет signature, rpId, origin.
   - Извлекает `credential_id` и `public_key`.
   - Сохраняет `PasskeyCredential` в БД.

### 8.2 Аутентификация (подтверждение команды)

**Эндпоинты:**

- `POST /passkey/auth/options` — генерация `PublicKeyCredentialRequestOptions`
- `POST /passkey/auth/verify` — верификация ответа аутентификатора

**Поток:**

1. Сервер ищет все `PasskeyCredential` для `user_email` из текущей `ConfirmationSession`.
2. Генерирует challenge, список `allowCredentials` из найденных ключей.
3. JS вызывает `navigator.credentials.get()`.
4. JS отправляет результат + выбранный код на `/passkey/auth/verify`.
5. Сервер верифицирует assertion:
   - Находит `PasskeyCredential` по `credential_id`.
   - Проверяет signature с помощью `public_key`.
   - Проверяет `sign_count` (защита от клонирования).
   - Проверяет выбранный код.
   - При успехе: `status = confirmed`, вызов веб-хука.

### 8.3 Требования к реализации WebAuthn

- Использовать PHP-расширение `openssl` для проверки ECDSA/RSA-подписей.
- Поддержка алгоритмов: ES256 (ECDSA P-256) — обязательно, RS256 — желательно.
- Attestation format: `none` (для Passkeys большинства платформ).
- Хранить `credential_id` в формате base64url.
- Хранить `public_key` в PEM-формате.
- Проверять `rpId`, `origin`, `userPresent`, `userVerified` флаги из authenticator data.

## 9. Веб-хуки

### 9.1 Вызов веб-хука при успешном подтверждении

**Процесс:**

1. Загрузить шаблон `webhooks/success.json`.
2. Заменить `%XXX%` на `agent_request_id`, `%YYY%` на `agent_session_id`.
3. Отправить `POST`-запрос на `webhook_url` пользователя с заголовком `Authorization: Bearer <webhook_key>`.
4. Тело запроса — JSON из шаблона с подставленными переменными.
5. Таймаут запроса: 10 секунд.
6. При ошибке — логировать в `storage/webhook_errors.log` (не повторять).

## 10. Генерация коротких кодов

**Требования к `CodeGenerator`:**

- Длина кода: 4 символа.
- Алфавит: заглавные латинские буквы `A-Z` (26 символов).
- Код не должен совпадать с уже существующими активными кодами в БД.
- Фейковые коды генерируются по тем же правилам, не должны совпадать с настоящим кодом и друг с другом.
- Исключить визуально похожие символы: `O`/`0`, `I`/`1` (опционально, по согласованию).

## 11. Роутинг

| Метод | Путь | Контроллер | Описание |
|-------|------|-----------|----------|
| POST | `/api/confirm` | `Api\ConfirmController::create` | Создать подтверждение |
| GET | `/api/confirm/{token}` | `Api\ConfirmController::status` | Статус подтверждения |
| POST | `/api/auth` | `Api\AuthController::create` | Создать ссылку ЛК |
| GET | `/confirm/{token}` | `Web\ConfirmPageController::show` | Страница подтверждения |
| POST | `/confirm/{token}/submit` | `Web\ConfirmPageController::submit` | Отправка выбора кода |
| GET | `/account/{token}` | `Web\AccountController::show` | Личный кабинет |
| POST | `/passkey/register/options` | `Web\PasskeyController::registerOptions` | Options для регистрации |
| POST | `/passkey/register/verify` | `Web\PasskeyController::registerVerify` | Верификация регистрации |
| POST | `/passkey/auth/options` | `Web\PasskeyController::authOptions` | Options для аутентификации |
| POST | `/passkey/auth/verify` | `Web\PasskeyController::authVerify` | Верификация аутентификации |
| POST | `/account/{token}/passkey/delete` | `Web\AccountController::deletePasskey` | Удаление ключа |

## 12. Middleware

### 12.1 BearerAuth (для /api/*)

- Извлекает токен из заголовка `Authorization: Bearer <token>`.
- Сравнивает с `REST_API_KEY` из `.env`.
- При несовпадении возвращает `401 Unauthorized` (JSON).

### 12.2 AccountSessionAuth (для /account/* и /passkey/*)

- Извлекает `token` из URL.
- Проверяет существование `AccountSession` со `status = active` и `expires_at > now`.
- При невалидности — редирект на страницу ошибки.

## 13. Docker-окружение

### 13.1 `docker-compose.yml`

**Сервисы:**

| Сервис | Образ | Порты | Описание |
|--------|-------|-------|----------|
| nginx | nginx:1.25-alpine | 8080:80 | Веб-сервер |
| php | php:8.3-fpm-alpine | — | PHP-FPM обработчик |

**Тома:**

- `./:/var/www/html` — код приложения (bind mount)
- `./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf`
- `./docker/php/php.ini:/usr/local/etc/php/conf.d/custom.ini`

**Переменные окружения:** передаются из `.env` файла через `env_file`.

### 13.2 `docker/php/Dockerfile`

- Базовый образ: `php:8.3-fpm-alpine`
- Установить расширения: `pdo_sqlite`, `openssl`, `mbstring`, `xdebug`
- Установить Composer
- Скопировать `php.ini`

### 13.3 `docker/nginx/default.conf`

```nginx
server {
    listen 80;
    server_name _;
    root /var/www/html/public;
    index index.php;

    location / {
        try_files $uri /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass php:9000;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\. {
        deny all;
    }
}
```

### 13.4 Отладка (Xdebug)

- Xdebug включается переменной `XDEBUG_MODE=debug` в docker-compose.
- Настройка `xdebug.client_host=host.docker.internal`.
- Порт: `9003`.
- В `docker-compose.yml` добавить:
  ```yaml
  environment:
    XDEBUG_MODE: debug
    XDEBUG_CONFIG: client_host=host.docker.internal client_port=9003
  extra_hosts:
    - "host.docker.internal:host-gateway"
  ```

## 14. Безопасность

| Угроза | Мера защиты |
|--------|-------------|
| Перебор API-ключей | Bearer-токен, HTTPS (на проде) |
| XSS на страницах | Экранирование вывода (`htmlspecialchars`) |
| CSRF в формах | CSRF-токен в сессии |
| Перебор ссылок | Случайные токены (32+ байта, hex/base64url) |
| Клонирование Passkey | Проверка `sign_count` |
| Replay-атаки | Одноразовые challenge, TTL сессий |
| Утечка .env / .db.sqlite | Nginx `deny all` для скрытых файлов |

## 15. Обработка ошибок

- Все необработанные исключения перехватываются глобальным обработчиком.
- В режиме `APP_DEBUG=true` — подробный стек-трейс в ответе.
- В режиме `APP_DEBUG=false` — общая страница «500 Internal Server Error».
- Все ошибки логируются в `storage/app.log` (уровни: ERROR, WARNING, INFO).

## 16. Порядок разработки (рекомендуемый)

1. **Этап 1 — Инфраструктура**: Docker-окружение, роутер, Config, Database, автозагрузка (PSR-4 через Composer).
2. **Этап 2 — API**: BearerAuth middleware, `POST /api/confirm`, `POST /api/auth`, `GET /api/confirm/{token}`.
3. **Этап 3 — Страница подтверждения**: шаблон, отображение кодов, логика выбора и попыток.
4. **Этап 4 — WebAuthn**: регистрация, аутентификация, интеграция со страницей подтверждения.
5. **Этап 5 — Личный кабинет**: список/добавление/удаление ключей.
6. **Этап 6 — Веб-хуки**: вызов, шаблоны, логирование ошибок.
7. **Этап 7 — Тестирование и отладка**: интеграционные тесты, проверка в Docker.
