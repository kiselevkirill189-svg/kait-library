# Как работать с проектом

Инструкция для нового участника: от `git clone` до первого коммита. Если что-то пришлось угадывать —
исправьте этот файл в том же Pull Request.

## 1. Что установить

| Программа | Версия | Зачем |
|---|---|---|
| Git | 2.40+ | клонирование, ветки, коммиты |
| PHP | 8.1+ (проверено на 8.2), расширения `pdo_mysql`, `mbstring` | запуск приложения и линтера |
| MySQL или MariaDB | MySQL 8 / MariaDB 10.6+ (проверено на MariaDB 10.11) | база данных |
| VS Code | 1.90+ | основная среда; расширения предложит сам проект (см. п. 3) |
| PHP_CodeSniffer | 4.0 (`phpcs.phar`, `phpcbf.phar`) | проверка и исправление стиля (см. п. 4) |
| Apache NetBeans (необязательно) | 21+ (проверено на 32) | вторая среда; настройки форматирования лежат в `nbproject/` |

Удобнее всего поставить XAMPP — в нём уже есть PHP, MariaDB и phpMyAdmin.

## 2. Как запустить проект

1. Клонировать форк и перейти в папку:
   ```
   git clone https://github.com/kiselevkirill189-svg/kait-library.git
   cd kait-library
   ```
   Нужна другая ветка — клонируйте сразу её: `git clone -b ИМЯ_ВЕТКИ ссылка`. Если вы переключились
   (`git switch`) с ветки без `.gitattributes` на ветку с ним, часть файлов останется с CRLF —
   извлеките их заново: `git rm -r --cached -q .` и `git reset --hard` (только когда нет своих изменений).
2. Создать базу данных и загрузить **по порядку** структуру и тестовые данные
   (в XAMPP: `C:\xampp\mysql\bin\mysql.exe`; если у `root` есть пароль — добавьте `-p`):
   ```
   mysql -u root -e "CREATE DATABASE kait_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root kait_library < database/schema.sql
   mysql -u root kait_library < database/seed.sql
   ```
   Имя базы можно выбрать любое (например, `kait_check` для отдельной проверки) — тогда укажите его в `.env`.
3. Создать файл настроек из примера и поправить подключение к базе:
   ```
   copy .env.example .env
   ```
   В `.env` проверьте `DB_HOST`, `DB_PORT` (XAMPP — 3306), `DB_NAME`, `DB_USER`, `DB_PASS`.
   `APP_URL` должен совпадать с адресом, по которому вы открываете сайт.
4. Запустить встроенный сервер PHP из корня проекта и открыть `http://127.0.0.1:8080/`:
   ```
   php -S 127.0.0.1:8080 -t public
   ```
   В этом случае в `.env` укажите `APP_URL=http://127.0.0.1:8080`.
   С Apache (XAMPP) — положить проект в `htdocs` и открыть `http://localhost/kait-library/public/`.
5. Войти тестовым пользователем. Пароль у всех — `password` (только для локальной разработки):

   | Email | Роль |
   |---|---|
   | admin@kait20.ru | администратор |
   | librarian@kait20.ru | библиотекарь |
   | ivanov@student.kait20.ru | читатель (студент) |
   | kuznetsov@kait20.ru | читатель (преподаватель) |

## 3. Настройки редактора

- `.editorconfig` — общие правила для всех редакторов: UTF-8, окончания строк LF, отступ 4 пробела,
  пустая строка в конце файла, без пробелов в конце строк (кроме `*.md` и `*.diff`).
- `.gitattributes` — в репозитории все текстовые файлы хранятся с LF, при любом `core.autocrlf`.
- `.vscode/settings.json` — те же правила для VS Code, форматтер PHP — Intelephense в стиле PSR-12,
  **форматирование при сохранении** включено для PHP. `.vscode/extensions.json` — рекомендованные расширения.
  После открытия папки в VS Code: нажмите «Доверять» (Trust) и согласитесь установить рекомендованные
  расширения (уведомление справа внизу, или раздел *Recommended* в панели Extensions). Больше ничего
  настраивать не нужно. Предупреждение «Cannot validate since a PHP installation could not be found»
  на форматирование не влияет; путь к своему `php.exe` указывайте в **пользовательских** настройках
  (`php.validate.executablePath`), а не в `.vscode/settings.json` — на другом компьютере он другой.
- NetBeans: File → Open Project → папка проекта. Настройки форматирования PHP хранятся в
  `nbproject/project.properties` (Properties → Formatting → *Use project specific options*): 4 пробела,
  скобки класса и метода на новой строке, без пробела после приведения типа. NetBeans **не читает**
  `.editorconfig` и сдвигает многострочные вызовы функций после `return` на лишние 4 пробела —
  после форматирования в NetBeans обязательно запустите `phpcbf` (п. 4).

## 4. Проверка стиля кода

Правила — в `phpcs.xml` (PSR-12 с исключениями для шаблонов). `phpcs.phar` и `phpcbf.phar` возьмите
из репозитория практики (`PP03/tools/php/`) или скачайте со страницы релизов
https://github.com/PHPCSStandards/PHP_CodeSniffer/releases. Запуск из корня проекта:

```
php ПУТЬ\phpcs.phar --report=summary
php ПУТЬ\phpcbf.phar
```

Перед каждым коммитом: `phpcs` должен выдать 0 ошибок. Если есть ошибки — запустите `phpcbf`,
остальное исправьте вручную. Отключать правило можно только в `phpcs.xml` с комментарием «почему».

## 5. Ветки и коммиты

- Ветки: от `main`, по смыслу задачи — `practice/m04`, `fix/loan-limit`, `feature/export-pdf`.
  В `main` — только через Pull Request.
- Сообщения коммитов: `тип: что сделано` по-русски, тип — `feat`, `fix`, `refactor`, `style`, `docs`, `chore`
  (пример: `fix: лимит выдачи считается с учётом текущей книги`).
- Изменения форматирования и изменения логики — **в разных коммитах**: сначала `style: …`, потом
  `fix:`/`refactor: …`. Так ревьюер видит, где менялось поведение.

## 6. Чего не коммитить

- `.env` — пароли от базы и личные адреса (уже в `.gitignore`); в репозитории только `.env.example`.
- `nbproject/private/`, `.idea/` — личные настройки IDE: пути к программам, открытые файлы.
- Экспорт личных настроек IDE (`*.code-profile`, `netbeans-settings.zip`) — только в `practice/`, не в корень.
- Загруженные обложки `public/uploads/*`, логи `*.log`, дампы реальной базы.
