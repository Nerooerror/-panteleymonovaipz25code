<?php // http://localhost/panteleymonovaipz25code/index.php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Task.php';
require_once __DIR__ . '/TaskStorageInterface.php';
require_once __DIR__ . '/TaskRepository.php';
require_once __DIR__ . '/Exceptions.php';

// Перевірка авторизації
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Залежність оголошена через інтерфейс
// Емуляція сесії користувача (якщо модуль автентифікації ще не налаштовано)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'Студент';
}

$currentUserId = (int) $_SESSION['user_id'];
$pdo = Database::getConnection();
$repo = new TaskRepository($pdo);
$formErrors = [];

$feedbackMessage = $_SESSION['feedback'] ?? null;
unset($_SESSION['feedback']);

// Обробка дій користувача
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $title = $_POST['title'] ?? '';
            $deadline = trim($_POST['deadline'] ?? '') ?: null;
            $repo->add($currentUserId, $title, $deadline);
            $_SESSION['feedback'] = 'Завдання успішно збережено в базі даних!';
            header('Location: index.php');
            exit;
        }
        if ($action === 'complete') {
            $id = (int) ($_POST['id'] ?? 0);
            $repo->complete($id, $currentUserId);
            $_SESSION['feedback'] = 'Статус завдання змінено на "Виконано"!';
            header('Location: index.php');
            exit;
        }
        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $repo->delete($id, $currentUserId);
            $_SESSION['feedback'] = 'Завдання видалено з бази даних!';
            header('Location: index.php');
            exit;
        }
        
    } catch (ValidationException $e) {
        // Перехоплюємо помилки валідації форми
        $formErrors = $e->getErrors();
    } catch (TaskNotFoundException $e) {
        // Перехоплюємо спробу маніпуляції неіснуючим завданням
        $formErrors = [$e->getMessage()];
    } catch (TaskManagerException $e) {
        // Загальний доменний виняток
        $formErrors = ['Помилка програми: ' . $e->getMessage()];
    } catch (Throwable $e) {
        // Непередбачена системна помилка
        $formErrors = ['Критичний збій обробки запиту. Зверніться до техпідтримки.'];
    } finally {
        // Код у finally виконується незалежно від наявності чи відсутності винятку
        // Наприклад, запис системного аудиту або закриття додаткових ресурсів
    }
}

// Розрахунок параметрів пагінації
$perPage = 5;
$page = max(1, (int) ($_GET['page'] ?? 1));
$totalTasks = $repo->countByUser($currentUserId);
$totalPages = max(1, (int) ceil($totalTasks / $perPage));

if ($page > $totalPages && $totalTasks > 0) {
    $page = $totalPages;
}

$tasks = $repo->findAllByUser($currentUserId, $page, $perPage);
$completedCount = $repo->countCompletedByUser($currentUserId);
$overdueCount = $repo->countOverdueByUser($currentUserId);


function formatTitle($text, $maxLength = 20) {
    if (mb_strlen($text) > $maxLength) {
        return mb_substr($text, 0, $maxLength, 'UTF-8') . '...';
    }
    return $text;
}

function getCurrentGreeting() {
    $hour = (int)date('H');

    if ($hour >= 6 && $hour < 12) {
        return "Доброго ранку";
    } elseif ($hour >= 12 && $hour < 18) {
        return "Добрий день";
    } elseif ($hour >= 18 && $hour < 24) {
        return "Добрий вечір";
    } else {
        return "Доброї ночі";
    }
}

$appName = "Task Manager";
$taskTitle = "Вивчити основи PHP";
$taskTimeEstimate = 3;
$isCompleted = false;
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title><?= $appName ?></title>
    <style>
        .alert-error { background: #ffe3e3; border: 1px solid #ffa8a8; color: #c92a2a; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; }
        .alert-error ul { margin: 6px 0 0 20px; padding: 0; }
        .alert-success { background: #d3f9d8; border: 1px solid #8ce99a; color: #2b8a3e; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; }
        .task-done { color: green; }
        .task-pending { color: gray; }
        .pagination { display: flex; gap: 8px; margin-top: 20px; align-items: center; }
        .pagination a, .pagination span { padding: 6px 12px; border: 1px solid #ccc; text-decoration: none; border-radius: 4px; color: #333; }
        .pagination .active { background-color: #007bff; color: white; border-color: #007bff; font-weight: bold; }
    </style>
</head>
<body>
    <header>
        <div style="background: #f4f4f4; padding: 8px; margin-bottom: 10px;">
            <?php if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true): ?>
                Привіт, <?= htmlspecialchars((string) $_SESSION['user_name']) ?>! (ID: <?= $currentUserId ?>) <a href="test_db.php">            <?php else: ?>
                Ви увійшли як Гість. <a href="login.php">[Увійти]</a>
            <?php endif; ?>
        </div>

        <h1><?= getCurrentGreeting() ?>, вітаємо у <?= $appName ?>!</h1>
    </header>
    <main>
        <?php if ($feedbackMessage): ?>
            <div class="alert-success"><?= htmlspecialchars($feedbackMessage) ?></div>
        <?php endif; ?>

        <?php if (!empty($formErrors)): ?>
            <div class="alert-error">
                <strong>Увага! Виявлено помилки під час виконання операції:</strong>
                <ul>
                    <?php foreach ($formErrors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php" style="margin-bottom: 20px;">
            <input type="hidden" name="action" value="add">
            <input type="text" name="title" placeholder="Що потрібно зробити (мінімум 3 символи)?" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
            <input type="date" name="deadline" value="<?= htmlspecialchars($_POST['deadline'] ?? '') ?>">
            <button type="submit">Додати</button>
        </form>

        <div class="stats">
            Всього: <?= $totalTasks ?> |
            Виконано: <?= $completedCount ?> |
            Прострочено: <?= $overdueCount ?>
        </div>

        <h2>Список завдань (Сторінка <?= $page ?> з <?= $totalPages ?>)</h2>
        <?php if (empty($tasks)): ?>
            <p>На цій сторінці завдань немає.</p>
        <?php else: ?>
        <ul>
            <?php foreach ($tasks as $task): ?>
                <li class="<?= $task->isCompleted() ? 'task-done' : 'task-pending' ?>">
                    Завдання: <?= formatTitle(htmlspecialchars($task->getTitle())) ?> —
                    <strong><?= $task->getStatusLabel() ?></strong>
                    <small>Дедлайн: <?= htmlspecialchars($task->getDeadline() ?? 'Не встановлено') ?></small>
                    <small>

                        (Створено: <?= htmlspecialchars($task->getCreatedAt()) ?>
                        <?php if ($task->getUpdatedAt()): ?>
                            | Оновлено: <?= htmlspecialchars($task->getUpdatedAt()) ?>
                        <?php endif; ?>)
                    </small>

                    <?php if (!$task->isCompleted()): ?>
                        <form method="POST" style="display:inline; margin-left: 10px;">
                            <input type="hidden" name="action" value="complete">
                            <input type="hidden" name="id" value="<?= $task->getId() ?>">
                            <button type="submit">✓</button>
                        </form>
                    <?php endif; ?>

                    <form method="POST" style="display:inline; margin-left: 5px;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $task->getId() ?>">
                        <button type="submit" style="color:red;">✕</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>

        <!-- Блок пагінації -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>">« Назад</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>">Вперед »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>