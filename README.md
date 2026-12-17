# LocalGallery

Локальная галерея на Laravel, Vue и Inertia. Пины и теги хранятся в SQLite, оригиналы фотографий — на диске. Поиск по заголовкам работает через Laravel Scout и TNTSearch.

| Задача | С чего начать |
| --- | --- |
| Установить готовое приложение на Windows x64 | [Установщик Windows](#установка-на-windows) |
| Открыть галерею в браузере | [Docker Compose](#запуск-в-docker) |
| Разрабатывать приложение в окне Electron | [NativePHP из исходников](#запуск-nativephp-из-исходников) |
| Выпустить Windows-версию | [Сборка в Docker](nativephp/README.md) |

## Установка на Windows

Для обычной установки передайте пользователю один файл `LocalGallery-<версия>-setup.exe`. Он устанавливает приложение для текущего пользователя и создаёт ярлык. PHP, SQLite, Electron и фронтенд уже входят в комплект. Устанавливать Docker, создавать `.env` или редактировать `php.ini` не нужно.

На странице **Gallery location** выберите локальную папку для базы и фотографий. По умолчанию мастер предлагает папку `LocalGallery` в документах пользователя.

- Для новой галереи выберите пустую папку. При переходе с 0.1.0 в неё будут скопированы база и фотографии из старого профиля. Оригиналы останутся на месте.
- Чтобы подключить готовую галерею, выберите папку с `database.sqlite` и `images`. Содержимое двух галерей не объединяется.
- Дождитесь первого запуска приложения. При последующих обновлениях установщик использует сохранённый путь. Если `database.sqlite` отсутствует или недоступна для записи, приложение покажет ошибку и остановится. Проверьте подключение диска и права доступа, затем запустите приложение снова. Не создавайте пустой файл вместо пропавшей базы.

Текущая сборка без цифровой подписи. Windows может показать предупреждение о неизвестном издателе. Автообновления отключены.

## Настройка окружения

Все команды выполняйте из корня проекта. Для разработки один раз скопируйте [`.env.example`](.env.example) в `.env`. В Bash используйте `cp .env.example .env`, в PowerShell — `Copy-Item .env.example .env`. Существующий файл сохраните. Если нужна только сборка EXE, переходите к [настройкам выпуска](nativephp/README.md).

Для локальной работы без отдельного обработчика очереди проверьте значения в `.env`. Изменяйте существующие строки, чтобы каждый ключ встречался один раз.

```dotenv
APP_NAME=LocalGallery
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8080
NGINX_PORT=8080
APP_LOCALE=ru
APP_FALLBACK_LOCALE=ru
VITE_APP_NAME="${APP_NAME}"

DB_CONNECTION=sqlite
FILESYSTEM_DISK=public
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync

SCOUT_DRIVER=tntsearch
SCOUT_QUEUE=false
TNTSEARCH_FUZZINESS=true
TNTSEARCH_MAX_DOCS=1000
PIN_IMAGE_LIMIT=10
```

- Оставьте `APP_KEY` пустым только при первом запуске. Команда `key:generate` ниже заполнит его. Сохраните действующий ключ при обновлении проекта.
- По умолчанию Nginx использует порт `8080` внутри контейнера и на хосте. Чтобы изменить внешний порт, обновите `NGINX_PORT` и `APP_URL` вместе. NativePHP сам выбирает адрес локального сервера.
- Оставьте `DB_DATABASE` закомментированным, чтобы Laravel использовал `database/database.sqlite`. Для этого режима MySQL, Redis, SMTP и S3 не требуются.
- При `SCOUT_QUEUE=false` индекс обновляется сразу. Если оставляете `SCOUT_QUEUE=true` и `QUEUE_CONNECTION=database`, запустите в отдельном терминале `docker compose exec php php artisan queue:work`. В Compose нет отдельного сервиса обработчика.

## Запуск в Docker

Нужны Docker с Linux-контейнерами и Compose v2. PHP, Composer, Node.js и npm входят в образ сервиса `php`. Подготовьте [`.env`](#настройка-окружения) и выполните команды для новой установки.

```sh
docker compose up -d --build php
docker compose exec php composer install
docker compose exec php php artisan key:generate
docker compose exec php touch database/database.sqlite
docker compose exec php php artisan migrate
docker compose exec php npm ci
docker compose exec php npm run build
docker compose up -d nginx
```

Откройте [галерею](http://localhost:8080) или [проверьте доступность Laravel](http://localhost:8080/up). Это окружение для локальной разработки. Галерея доступна без авторизации. Не публикуйте порты Nginx, PHP-FPM (`9000`) и Vite (`5173`) в открытый интернет.

| Действие | Команда |
| --- | --- |
| Повторный запуск | `docker compose up -d php nginx` |
| Разработка с горячей перезагрузкой | `docker compose exec php npm run dev` в отдельном терминале |
| Пересобрать фронтенд без Vite-сервера | Остановите `npm run dev` и выполните `docker compose exec php npm run build` |
| Применить новые миграции | `docker compose exec php php artisan migrate` |
| Сбросить кеш конфигурации после правок `.env` | `docker compose exec php php artisan config:clear` |
| Посмотреть журналы | `docker compose logs -f nginx php` |
| Остановить сервисы | `docker compose down` |

При смене порта примените конфигурацию заново через `docker compose up -d nginx`. Для запуска другой копии проекта учитывайте, что в [Compose](docker-compose.yml) задано общее имя `gallery`. Две копии с одинаковым именем управляют одними контейнерами.

## Запуск NativePHP из исходников

Для окна Electron запускайте команды на компьютере с графической сессией. Подходящее окружение для этого проекта — PHP 8.5, Composer 2, Node.js 24 и npm. Проверьте `php --ini` и `php -m`. Для SQLite и поиска нужны `pdo_sqlite` и `sqlite3`. Для обработки файлов и установки зависимостей включите `fileinfo`, `mbstring`, `openssl` и `zip`.

Подготовьте [общий `.env`](#настройка-окружения), добавьте [параметры NativePHP](nativephp/README.md#параметры-приложения) и выполните команды. Пропустите `key:generate`, если ключ уже задан.

```sh
composer install
composer check-platform-reqs
php artisan key:generate
npm ci
php artisan native:migrate
composer native:dev
```

`composer native:dev` запускает `php artisan native:run` вместе с Vite. Для последующих запусков достаточно этой команды. Чтобы работать с готовыми ресурсами без горячей перезагрузки, выполните `npm run build`, затем `php artisan native:run`. При первом запуске NativePHP скачивает зависимости Electron. После добавления миграций повторите `php artisan native:migrate`.

На Windows используйте отдельную копию проекта для работы вне Docker. Пакеты `node_modules` с нативными бинарниками для Linux и Windows различаются. Остановите другие экземпляры Vite перед запуском. Для [сборки EXE через Compose](nativephp/README.md) локальные PHP и Node.js не требуются.

## Где хранятся данные

| Режим | База | Фотографии | Индекс поиска |
| --- | --- | --- | --- |
| Docker, от корня проекта | `database/database.sqlite` | `storage/app/public` | `storage/tntsearch` |
| NativePHP в разработке, от корня проекта | `database/nativephp.sqlite` | `storage/app/public` | `storage/tntsearch` |
| Windows, от выбранной папки | `database.sqlite` | `images` | `%APPDATA%\LocalGallery\storage\tntsearch` |

В Windows выбранный путь хранится в `%APPDATA%\LocalGallery\settings.json`. Для резервной копии закройте приложение и скопируйте выбранную папку целиком, включая файлы SQLite с суффиксами `-wal` и `-shm`, если они остались. При установке на другом компьютере укажите папку с копией. Индекс поиска приложение создаст заново. Для веб-версии остановите запись в галерею, сохраните базу и `storage/app/public`, а действующий `.env` держите в защищённом месте.

**У Docker и NativePHP в одной рабочей копии разные базы, но общая папка `storage`.** При совпадении идентификаторов пинов режимы могут перезаписывать записи одного поискового индекса. Для независимых галерей используйте разные каталоги проекта.

Изображения отдаются по относительному маршруту `/images/{image}` с диска `public`. Для галереи не нужен `php artisan storage:link`. После переноса существующей веб-базы можно заново проиндексировать пины командой `docker compose exec php php artisan scout:import 'App\Models\Pin'`.

## PHP и загрузка фотографий

[Лимиты галереи](config/gallery.php) действуют на фронтенде и в Laravel. По умолчанию разрешены 10 фотографий на пин по 20 МиБ каждая. Количество задаёт `PIN_IMAGE_LIMIT`, размер одного файла — `max_image_size_kb` в КиБ.

### Docker и Nginx

[PHP-FPM](docker/php/php.ini) ограничивает весь POST-запрос до `64M`. Такой же предел задан в [Nginx](docker/nginx/default.conf). Поэтому несколько допустимых по размеру фотографий вместе могут превысить лимит. Чтобы принять все 10 файлов по 20 МиБ за один раз, оставьте запас на данные формы.

В `docker/php/php.ini` для такой конфигурации подойдут следующие значения.

```ini
memory_limit = 512M
upload_max_filesize = 20M
post_max_size = 210M
max_file_uploads = 11
max_execution_time = 120
```

В блоке `server` файла `docker/nginx/default.conf` установите `client_max_body_size 210M;`. После правок выполните `docker compose restart php nginx`. Проверить подключённые файлы можно через `docker compose exec php php --ini` и `docker compose exec nginx nginx -t`.

### Встроенный PHP в NativePHP

[NativeAppServiceProvider::phpIni()](app/Providers/NativeAppServiceProvider.php) рассчитывает лимиты из настроек галереи. При стандартных значениях получается `upload_max_filesize=20480K`, `post_max_size=205824K` и `max_file_uploads=11`. Лишний слот позволяет Laravel увидеть одиннадцатый файл и вернуть ошибку валидации. На поля формы выделен дополнительный 1 МиБ.

Docker-файл `php.ini` влияет только на веб-версию. После изменения провайдера перезапустите NativePHP. Для готовой версии потребуется новая сборка. Сборщик не переносит `PIN_IMAGE_LIMIT` из локального `.env`, поэтому для изменения лимита в релизе обновите значение по умолчанию в `config/gallery.php` либо явно передайте параметр через [Compose](docker-compose.yml) и [скрипт сборки](docker/nativephp/build.sh).

## Проверки и диагностика

```sh
docker compose exec php composer ci:check
docker compose exec php npm test
```

Первая команда выполняет проверки стиля, типов, PHPStan и PHP-тесты. Вторая запускает тесты фронтенда и работы с каталогом NativePHP на Node.js 24.

| Симптом | Что проверить |
| --- | --- |
| В WSL не найдена команда `docker` | Проверьте запуск Docker Desktop и интеграцию с нужным дистрибутивом WSL. Если проект лежит на Windows, команды Compose можно выполнить из PowerShell в той же папке. |
| Nginx отвечает `404`, в журнале `Permission denied` | У процесса Nginx должен быть доступ на проход в каталог проекта и чтение `public`. Пользователю PHP с UID `1000` нужна запись в `database`, `storage` и `bootstrap/cache`. |
| Ошибка `413` или пропали файлы в запросе | Сверьте общий размер с лимитами Nginx и PHP, затем проверьте лимит одного файла в Laravel. |
| Нет стилей, браузер обращается к порту `5173` | Запустите Vite или остановите его, уберите оставшийся после сбоя `public/hot` и пересоберите фронтенд. |
| Новый пин не находится | Проверьте `SCOUT_QUEUE`, обработчик очереди и права записи в `storage/tntsearch`. |
| Ошибка упаковки Windows или пустое окно | См. [диагностику NativePHP](nativephp/README.md#диагностика). |
