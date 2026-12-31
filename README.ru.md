# moonshine-order-files

[English](README.md) | [Deutsch](README.de.md) | **Русский**

Файлы к заказам для магазина MoonShine (`schilinskialexander/moonshine-shop`), MoonShine v5 / Laravel 13.

Готовые файлы прикрепляются к заказу в админ-панели, а клиент скачивает их по защищенной ссылке.

![moonshine-order-files: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-order-files/main/docs/images/order-files.png)

## Возможности

- Раздел «Файлы к заказу» на странице заказа в админ-панели (загрузка, удаление, счетчик скачиваний)
- Файлы хранятся на непубличном диске (по умолчанию `local`, папка `order-files`)
- Скачивание по адресу `/download/{order key}/{file}`, только с секретным ключом заказа, с ограничением частоты запросов
- Опционально: скачивание только после поступления оплаты, максимальное количество скачиваний, истечение срока через X дней
- Ссылки для скачивания в письме «Заказ выполнен» (дизайн готов)
- Список файлов на странице заказа и в личном кабинете

Интеграция с магазином использует его точки расширения `OrderAdminExtension`, `MailSectionProvider` и `order_view_partials`. У модели заказа есть связь `designFiles()`.

## Макет на согласование

Для заказов, в которых у позиции установлен признак `proof_required` (например, вариант с доплатой «С макетом на согласование» из `moonshine-product-options`).

1. При оформлении заказа создается версия 1 со статусом «Готовится» (слушатель события `OrderPlaced`).
2. Админ-панель, страница заказа → «Макет на согласование»: загрузите PDF, PNG, JPG или SVG (можно несколько, тип определяется по содержимому) или нажмите «Создать из дизайна и отправить», при желании добавьте сообщение и отправьте. Клиент получит письмо со ссылкой.
3. Клиент открывает `korrektur/{order key}` в магазине, где сделан заказ, и утверждает макет (с подтверждением) или описывает изменения. Владелец магазина получает письмо (`proofs.notify_address`, иначе `moonshine-shop.mail.admin_address`).
4. После запроса изменений администратор отправляет новую версию. Статус «Утвержден» окончательный.

Каждый шаг записывается в заказ как примечание. Подтверждение заказа и личный кабинет показывают текущее состояние со ссылкой. Раздел админ-панели «Продажи» → «Макеты на согласование» показывает текущую версию по каждому заказу с фильтром по статусу. В пункте меню указано количество макетов, по которым владельцу магазина нужно что-то сделать.

Файлы хранятся на приватном диске (`proofs.directory`, по умолчанию `order-proofs`) и выдаются только по ключу заказа (клиенту) или после входа в MoonShine (администратору), с `nosniff` и sandbox-CSP.

Другие источники для создания макета из дизайна регистрируют `Contracts\ProofGenerator` с тегом `ProofGenerator::TAG`; `moonshine-product-designer` делает это автоматически.

## Установка

```bash
composer require schilinskialexander/moonshine-order-files
php artisan migrate
```

ServiceProvider определяется автоматически (package discovery).

### Настройка

```bash
php artisan vendor:publish --tag=moonshine-order-files-config
php artisan vendor:publish --tag=moonshine-order-files-lang
```

| Ключ | По умолчанию | Значение |
|---|---|---|
| `disk` | `local` (`ORDER_FILES_DISK`) | Место хранения, не публичное |
| `directory` | `order-files` | Папка на диске |
| `require_paid` | `true` | Скачивание только после поступления оплаты |
| `max_downloads` | `null` | Максимум скачиваний на файл |
| `expires_after_days` | `null` | Срок действия в днях с момента загрузки |
| `allowed_extensions` | zip, png, psd, … | Разрешенные расширения файлов |
| `max_size_kb` | `204800` | Максимальный размер файла (учитывайте также `upload_max_filesize` в PHP) |
| `proofs.directory` | `order-proofs` | Папка для макетов на согласование |
| `proofs.max_size_kb` | `20480` | Максимальный размер файла макета |
| `proofs.notify_address` | `null` (`ORDER_PROOFS_NOTIFY_EMAIL`) | Получатель ответов клиента, пусто = адрес магазина |

## Разработка

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Скачивание только в личном кабинете

`'account_only' => true`: скачивание только после входа и только для личного кабинета, к которому относится заказ (иначе сначала вход, затем переход к скачиванию). Письмо о готовности заказа и страница заказа без входа ведут не к файлам, а к заказу в личном кабинете (`OrderFile::accountUrl()`).

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.ru.md) | Магазин: каталог, корзина, оформление, заказы, личный кабинет | обязателен |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.ru.md) | Переводимые поля, slug и языковые префиксы | обязателен |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer/blob/main/README.ru.md) | Конструктор товаров с шаблонами и загрузкой логотипа | необязательная интеграция |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
