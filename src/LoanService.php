<?php

/**
 * Выдача и возврат книг.
 */
class LoanService
{
    /**
     * Выдать экземпляр книги читателю.
     * Возвращает ['ok' => bool, 'message' => string, 'due_at' => date, 'warnings' => []]
     */
    public static function issue($readerEmail, $inventoryNumber, $librarianId)
    {
        $reader = Database::fetchOne('SELECT * FROM users WHERE email = ?', [$readerEmail]);
        if (!$reader) {
            return ['ok' => false, 'message' => 'Читатель не найден'];
        }
        if ($reader['is_blocked'] == 1) {
            return ['ok' => false, 'message' => 'Читатель заблокирован'];
        }

        $copy = Database::fetchOne('SELECT * FROM copies WHERE inventory_number = ?', [$inventoryNumber]);
        if (!$copy) {
            return ['ok' => false, 'message' => 'Экземпляр не найден'];
        }
        $unavailableMessage = self::copyUnavailableMessage($copy);
        if ($unavailableMessage !== null) {
            return ['ok' => false, 'message' => $unavailableMessage];
        }

        // лимит книг на руках и просроченные книги
        $loansCheck = self::checkReaderLoans($reader);
        if ($loansCheck['error'] !== null) {
            return ['ok' => false, 'message' => $loansCheck['error']];
        }
        $warnings = $loansCheck['warnings'];

        // бронирования: свободный экземпляр нельзя выдать, если его ждут другие
        $queue = self::reservationQueue($copy['book_id'], $reader['id']);
        if ($queue['blocked']) {
            return ['ok' => false, 'message' => 'Все свободные экземпляры забронированы другими читателями'];
        }

        $dueAt = self::dueDate($reader['category']);

        self::saveLoan($copy['id'], $reader['id'], $librarianId, $dueAt, $queue['own']);

        return [
            'ok' => true,
            'message' => 'Книга выдана до ' . format_date($dueAt),
            'due_at' => $dueAt,
            'warnings' => $warnings,
        ];
    }

    /**
     * Проверка книг на руках у читателя: лимит и просрочки.
     * Возвращает ['error' => текст отказа или null, 'warnings' => []].
     */
    private static function checkReaderLoans($reader)
    {
        $warnings = [];

        // лимит книг на руках
        $active = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM loans WHERE user_id = ? AND returned_at IS NULL',
            [$reader['id']]
        );
        $limit = self::loanLimit($reader['category']);
        if ($active['cnt'] > $limit) {
            return ['error' => 'Превышен лимит книг на руках (' . $limit . ')', 'warnings' => []];
        }

        // просроченные книги
        $overdue = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM loans WHERE user_id = ? AND returned_at IS NULL AND due_at < ?',
            [$reader['id'], date('Y-m-d')]
        );
        if ($overdue['cnt'] > 0) {
            if ($reader['category'] == 'student') {
                return ['error' => 'У читателя есть просроченные книги', 'warnings' => []];
            } else {
                $warnings[] = 'У читателя есть просроченные книги (' . $overdue['cnt'] . ')';
            }
        }
        return ['error' => null, 'warnings' => $warnings];
    }

    /**
     * Почему экземпляр нельзя выдать; null — экземпляр свободен.
     */
    private static function copyUnavailableMessage($copy)
    {
        if ($copy['status'] == 'available') {
            return null;
        }
        if ($copy['status'] == 'issued') {
            return 'Экземпляр уже выдан';
        } elseif ($copy['status'] == 'repair') {
            return 'Экземпляр на ремонте';
        }
        return 'Экземпляр списан или утерян';
    }

    /**
     * Сколько книг одновременно может быть на руках у читателя этой категории.
     */
    private static function loanLimit($category)
    {
        if ($category == 'student') {
            return MAX_BOOKS_STUDENT;
        }
        return MAX_BOOKS_TEACHER;
    }

    /**
     * Разбор очереди активных бронирований книги для читателя.
     * Возвращает ['own' => бронь читателя или null,
     *             'blocked' => true, если все свободные экземпляры ждут читатели раньше него].
     */
    private static function reservationQueue($bookId, $readerId)
    {
        $reservations = Database::fetchAll(
            "SELECT * FROM reservations WHERE book_id = ? AND status = 'active' ORDER BY created_at",
            [$bookId]
        );
        $ownReservation = null;
        $othersBefore = 0;
        foreach ($reservations as $reservation) {
            if ($reservation['user_id'] == $readerId) {
                $ownReservation = $reservation;
                break;
            }
            $othersBefore++;
        }
        $blocked = false;
        if ($othersBefore > 0) {
            $available = BookRepository::availableCount($bookId);
            $blocked = $available <= $othersBefore;
        }
        return ['own' => $ownReservation, 'blocked' => $blocked];
    }

    /**
     * Срок возврата (Y-m-d): студентам летом срок вдвое длиннее,
     * выходной день переносится на понедельник.
     */
    private static function dueDate($category)
    {
        if ($category == 'student') {
            $days = LOAN_DAYS_STUDENT;
            $month = (int)date('n');
            if ($month >= 6 && $month <= 8) {
                $days = $days * 2;
            }
        } else {
            $days = LOAN_DAYS_TEACHER;
        }
        $due = strtotime('+' . $days . ' days');
        $weekday = (int)date('w', $due);
        if ($weekday == 0) {
            $due = strtotime('+1 day', $due);
        } elseif ($weekday == 6) {
            $due = strtotime('+2 days', $due);
        }
        return date('Y-m-d', $due);
    }

    /**
     * Записать выдачу: строка в loans, экземпляр — «выдан»,
     * собственная бронь читателя (если была) — «выполнена».
     */
    private static function saveLoan($copyId, $readerId, $librarianId, $dueAt, $ownReservation)
    {
        Database::insert(
            'INSERT INTO loans (copy_id, user_id, librarian_id, issued_at, due_at) VALUES (?, ?, ?, ?, ?)',
            [$copyId, $readerId, $librarianId, date('Y-m-d'), $dueAt]
        );
        Database::execute("UPDATE copies SET status = 'issued' WHERE id = ?", [$copyId]);
        if ($ownReservation) {
            Database::execute("UPDATE reservations SET status = 'done' WHERE id = ?", [$ownReservation['id']]);
        }
    }

    /**
     * Принять книгу обратно, начислить штраф за просрочку.
     */
    public static function returnBook($loanId)
    {
        $loan = Database::fetchOne(
            'SELECT l.*, u.category FROM loans l JOIN users u ON u.id = l.user_id WHERE l.id = ?',
            [$loanId]
        );
        if (!$loan) {
            return ['ok' => false, 'message' => 'Выдача не найдена'];
        }
        if ($loan['returned_at']) {
            return ['ok' => false, 'message' => 'Книга уже возвращена'];
        }

        $fine = 0;
        $today = strtotime(date('Y-m-d'));
        $due = strtotime($loan['due_at']);
        if ($today > $due && $loan['category'] == 'student') {
            $daysLate = floor(($today - $due) / 86400);
            $fine = $daysLate * FINE_PER_DAY;
        }

        Database::execute(
            'UPDATE loans SET returned_at = ?, fine = ? WHERE id = ?',
            [date('Y-m-d'), $fine, $loanId]
        );
        Database::execute("UPDATE copies SET status = 'available' WHERE id = ?", [$loan['copy_id']]);

        $msg = 'Книга принята';
        if ($fine > 0) {
            $msg .= '. Штраф: ' . $fine . ' руб.';
        }
        return ['ok' => true, 'message' => $msg, 'fine' => $fine];
    }

    public static function reserve($bookId, $userId)
    {
        $exists = Database::fetchOne(
            "SELECT id FROM reservations WHERE book_id = ? AND user_id = ? AND status = 'active'",
            [$bookId, $userId]
        );
        if ($exists) {
            return ['ok' => false, 'message' => 'Вы уже забронировали эту книгу'];
        }
        Database::insert(
            "INSERT INTO reservations (book_id, user_id, created_at, status) VALUES (?, ?, ?, 'active')",
            [$bookId, $userId, date('Y-m-d H:i:s')]
        );
        return ['ok' => true, 'message' => 'Книга забронирована'];
    }

    public static function activeLoans()
    {
        return Database::fetchAll(
            'SELECT l.*, u.full_name, u.email, b.title, c.inventory_number
             FROM loans l
             JOIN users u ON u.id = l.user_id
             JOIN copies c ON c.id = l.copy_id
             JOIN books b ON b.id = c.book_id
             WHERE l.returned_at IS NULL
             ORDER BY l.due_at'
        );
    }

    public static function userLoans($userId)
    {
        return Database::fetchAll(
            'SELECT l.*, b.title, b.author, c.inventory_number
             FROM loans l
             JOIN copies c ON c.id = l.copy_id
             JOIN books b ON b.id = c.book_id
             WHERE l.user_id = ?
             ORDER BY l.issued_at DESC',
            [$userId]
        );
    }
}
