# Трассировка сценариев

Картинка DFD: `dfd.drawio` + `dfd-0.png` (контекстная) + `dfd-1.png` (уровень 1). Нотация Гейна–Сарсона.

Проверено на коммите `8d99e38` (ветка `main` форка), запуск: PHP 8.3.37 (встроенный сервер `php -S`), MariaDB 10.11.20, база из `database/schema.sql` + `database/seed.sql`.

## Элементы DFD

| Тип | Название | Описание |
|---|---|---|
| Внешняя сущность | Читатель | гость, студент или преподаватель (`users.role = 'reader'`, `category` = `student` / `teacher`); ищет книги, регистрируется, пишет отзывы, бронирует |
| Внешняя сущность | Библиотекарь | `role = 'librarian'`: выдача и приём книг, бронирования, должники, добавление книг и обложек |
| Внешняя сущность | Администратор | `role = 'admin'`: роли и блокировка пользователей, плюс всё, что может библиотекарь |
| Процесс | 1. Аутентифицировать пользователя | `public/index.php` — `login`, `register`, `logout`; `src/Auth.php` (`attempt`, `register`, `check`, `hasRole`) |
| Процесс | 2. Найти и показать книги | `index.php?page=catalog`, `page=book`; `api.php?action=books.search`, `book.get`; `src/BookRepository.php` |
| Процесс | 3. Принять и показать отзывы | `api.php?action=reviews.list`, `reviews.add`; `src/ReviewRepository.php`; клиент `public/assets/js/book.js` |
| Процесс | 4. Забронировать книгу | `api.php?action=reserve`, `loans.my`; `index.php?page=profile`; `LoanService::reserve`, `ReservationRepository::forUser` |
| Процесс | 5. Выдать и принять книгу | `api.php?action=loan.issue`, `loan.return`, `reservation.cancel`, `readers`; `index.php?page=librarian`; `src/LoanService.php` |
| Процесс | 6. Сформировать отчёты | `index.php?page=debtors` (+ `&export` — CSV), `page=reservations`, статистика на `page=librarian`; `src/ReportService.php`, `BookRepository::popular` |
| Процесс | 7. Пополнить каталог, загрузить обложку | `index.php?page=admin_books` (POST), `api.php?action=cover.upload`; `BookRepository::create`, `addCopy`, `setCover` |
| Процесс | 8. Управлять пользователями | `index.php?page=admin_users`, `api.php?action=user.role`, `user.block`; `src/UserRepository.php` |
| Хранилище | D1 Пользователи | таблица `users` (ФИО, email, md5-пароль, роль, категория, группа, телефон, блокировка) |
| Хранилище | D2 Книги и жанры | таблицы `books`, `genres` |
| Хранилище | D3 Экземпляры | таблица `copies` (инвентарный номер, статус `available` / `issued` / `lost` / `repair`) |
| Хранилище | D4 Выдачи | таблица `loans` (даты выдачи, срок, возврат, штраф) |
| Хранилище | D5 Бронирования | таблица `reservations` (статус `active` / `done` / `cancelled`) |
| Хранилище | D6 Отзывы | таблица `reviews` (оценка, текст) |
| Хранилище | D7 Обложки | файлы в `public/uploads/` (имя хранится в `books.cover`) |
| Хранилище | D8 Сессии PHP | файлы сессий PHP, ключ `$_SESSION['user_id']`, `$_SESSION['flash']`; cookie `PHPSESSID` |

Внешних сервисов (почта, платёжные системы, внешние API) в проекте нет. Клиентское хранилище (`localStorage`, `sessionStorage`) не используется.

## Сценарий 1: Регистрация читателя

| Шаг | Где (файл:строка) | Функция / endpoint | Какие данные передаются |
|---|---|---|---|
| 1. Пользователь заполняет форму | `templates/register.php:3` (форма), поля `:5` ФИО, `:9` email, `:13` пароль, `:17` категория, `:23` группа, `:26` телефон, кнопка `:28` | HTML-форма `method="post" action="index.php?page=register"`, без JavaScript | `full_name`, `email`, `password`, `category` (`student` / `teacher`), `group_name`, `phone`. Проверки в браузере: `required`, `type="email"`, `maxlength="150"`, `minlength="6"`, `pattern` для группы |
| 2. Клиент отправляет запрос | браузер (обычная отправка формы) | `POST /index.php?page=register`, `Content-Type: application/x-www-form-urlencoded` | те же 6 полей + cookie `PHPSESSID` |
| 3. Сервер обрабатывает | `public/index.php:38–45` → `src/Validator.php:17` (`required`), `:33` (`minLength`) | `case 'register'`: `required('full_name')`, `required('email')`, `required('password')`, `minLength('password', 6)` | при ошибке — массив `$errors` и повторный показ формы (`index.php:52`) |
| 4. Запись в БД | `public/index.php:46` → `src/Auth.php:47–62` → `src/Database.php:45–50` | `Auth::register($_POST)` → `INSERT INTO users (full_name, email, password, role, category, group_name, phone, created_at)` | `password` → `md5()` (`Auth.php:55`), `role = 'reader'` (`:56`), `category` — **прямо из запроса** (`:57`) |
| 5. Ответ клиенту | `public/index.php:47–49`, `src/helpers.php:8–13` | `$_SESSION['user_id'] = $id`, `flash(...)`, `redirect('catalog')` | `302 Found`, `Location: index.php?page=catalog`; затем `GET index.php?page=catalog` показывает «Добро пожаловать в библиотеку!» (`helpers.php:38–47`) |

Запрос из HAR (`scenario1.har`, запись № 5): `POST http://127.0.0.1:8081/index.php?page=register` → **302 Found**, `Location: index.php?page=catalog`, тело ответа пустое, время 37 мс. Тело запроса (форма): `full_name=Тестов Тест Тестович`, `email=testov@student.kait20.ru`, `password=***`, `category=student`, `group_name=ИСПО332`, `phone=+7 900 000-00-09`. Нового `Set-Cookie` в ответе нет — после регистрации/входа используется тот же `PHPSESSID`, что был до неё.

Скриншоты: `scenario1-form.jpg` (заполненная форма), `scenario1-request.jpg` (запрос в HAR), `scenario1-result.jpg` (каталог после регистрации).

## Сценарий 2: Выдача книги библиотекарем

| Шаг | Где (файл:строка) | Функция / endpoint | Какие данные передаются |
|---|---|---|---|
| 1. Библиотекарь заполняет форму | `templates/librarian.php:13–18` (форма `#issue-form`), поле email `:14` (+ подсказки `datalist` из `api.php?action=readers`, `librarian.js:5–12`), инв. номер `:16` | форма без `action`, отправку перехватывает JS | email читателя, инвентарный номер. Проверки в браузере: `required`, `type="email"`, `pattern="INV-[0-9]{4}(-[0-9]+)?"` |
| 2. Клиент отправляет запрос | `public/assets/js/librarian.js:14–18` → `public/assets/js/api.js:4–13` | `api('loan.issue', {method: 'POST', body: {email, inventory}})` → `fetch('api.php?action=loan.issue')`, `Content-Type: application/json` | `{"email": "...", "inventory": "INV-0005"}`; номер приводится к верхнему регистру на клиенте (`librarian.js:17`) |
| 3. Сервер обрабатывает | `public/api.php:73–79`, `src/helpers.php:78–83` (`request_json`) | `case 'loan.issue'`: проверка только `Auth::check()` (`api.php:74`) — **роль не проверяется**; затем `LoanService::issue($email, $inventory, $librarianId)` (`src/LoanService.php:12`) | JSON-тело → массив `$data` |
| 4. Запись в БД | `src/LoanService.php`: читатель по email `:16`, экземпляр по номеру `:24`, лимит `:39–50`, просрочки `:53–63`, очередь брони `:66–84`, срок возврата `:87–103`; запись `:105–112` | `SELECT users / copies / loans / reservations`; `INSERT INTO loans (copy_id, user_id, librarian_id, issued_at, due_at)`; `UPDATE copies SET status = 'issued'`; `UPDATE reservations SET status = 'done'` (если была своя бронь) | чтение D1, D3, D4, D5; запись D4, D3, D5 |
| 5. Ответ клиенту | `src/LoanService.php:114–119` → `public/api.php:79` (`json_response`, `helpers.php:15–21`) → `librarian.js:19–29` | `200` при успехе, `422` при отказе | `{"ok": true, "message": "Книга выдана до 21.12.2026", "due_at": "2026-12-21", "warnings": []}`; клиент выводит сообщение (`showMessage`, `api.js:38`) и через 1,5 с перезагружает страницу (`librarian.js:26`) |

Запрос из HAR (`scenario2.har`, запись № 25): `POST http://127.0.0.1:8081/api.php?action=loan.issue` → **200 OK**, `Content-Type: application/json; charset=utf-8`, тело запроса `{"email":"testov@student.kait20.ru","inventory":"INV-0005"}`, ответ — как в шаге 5, время 37 мс.

Скриншоты: `scenario2-result.jpg` (сообщение «Книга выдана до 21.12.2026»), `scenario2-request.jpg` (запрос в HAR).

## Расхождения

Что в коде не совпало с тем, что ожидалось по интерфейсу:

1. **Выдать книгу может любой вошедший читатель.** Страница `page=librarian` закрыта ролью (`index.php:71`), а её API `loan.issue` проверяет только факт входа (`api.php:74`), в отличие от соседнего `loan.return` (`api.php:83`). Проверено: читатель `volkova@student.kait20.ru` запросом в обход интерфейса выдал себе `INV-0005` — ответ `200 {"ok":true,"message":"Книга выдана до 21.12.2026"}`, при этом сама страница выдачи для него — `403`. В `loans.librarian_id` записывается id читателя.
2. **Категория читателя берётся из формы.** Сервер не проверяет `category` (`Auth.php:57`): студент может выбрать «Преподаватель» и получить лимит 10 книг, срок 30 дней и отсутствие штрафов.
3. **Сервер не проверяет формат email и его уникальность.** Метод `Validator::email()` есть (`Validator.php:25`), но в регистрации не вызывается. Повторный email приводит к необработанному `PDOException` — пользователю выводится `Fatal error` со стеком вызовов и путями к файлам (`APP_DEBUG=true` по умолчанию, `config.php:30`).
4. **Сессия не пересоздаётся после входа и регистрации.** `session_regenerate_id()` в проекте нет; в HAR видно, что `PHPSESSID` до и после регистрации один и тот же (риск фиксации сессии).
5. **Пароль хранится как `md5` без соли** (`Auth.php:37`, `:55`) — на DFD поток «новый читатель (md5-пароль)».
6. На диаграмме уровня 1 пришлось добавить хранилища, которые «не видны» из интерфейса: D7 «Обложки» (файлы на диске, а не таблица) и D8 «Сессии PHP». Отправки писем, логирования и внешних сервисов в коде нет.
