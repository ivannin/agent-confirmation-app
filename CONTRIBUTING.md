# Contributing to Agent Confirmation App

Спасибо за интерес к проекту!

## Как внести вклад

1. Fork репозитория
2. Создайте ветку для вашей функциональности (`git checkout -b feature/amazing-feature`)
3. Commit ваши изменения (`git commit -m 'Add amazing feature'`)
4. Push в ветку (`git push origin feature/amazing-feature`)
5. Откройте Pull Request

## Стандарты кода

- PHP遵循 PSR-12 Coding Standard
- Все публичные методы должны иметь docblock
- Используйте осмысленные имена переменных
- Твой код должен быть понятен без комментариев

## Тестирование

```bash
# Запуск тестов через Docker
docker-compose exec php ./vendor/bin/phpunit

# Или напрямую
./vendor/bin/phpunit
```

## Паттерны

### Коммиты

Используйте [Conventional Commits](https://www.conventionalcommits.org/):

- `feat:` новая функциональность
- `fix:` исправление бага
- `docs:` документация
- `refactor:` рефакторинг
- `test:` добавление тестов
- `chore:` обновление зависимостей, CI и т.д.

### Пример

```
feat: add passkey registration flow

- add registration endpoint
- implement WebAuthn attestation verification
- add UI for passkey management

Closes #12
```

## Вопросы?

Откройте issue для обсуждения новых фич или изменений.
