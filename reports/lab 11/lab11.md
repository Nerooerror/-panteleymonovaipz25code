# Лабораторна робота №11

## Фрагменти коду 

## TaskStorageInterface.php
```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/Task.php';

interface TaskStorageInterface
{
    /** Повертає список усіх наявних завдань. @return Task[] */
    public function findAll(): array;

    /** Знаходить завдання за його ідентифікатором. */
    public function findById(int $id): ?Task;

    /** Додає нове завдання до сховища. @throws ValidationException якщо назва або дедлайн не проходять валідацію */
    public function add(string $title, ?string $deadline = null): Task;

    /** Позначає завдання як виконане. @throws TaskNotFoundException якщо завдання з таким id не існує */
    public function complete(int $id): bool;

    /** Видаляє завдання зі сховища. @throws TaskNotFoundException якщо завдання з таким id не існує */
    public function delete(int $id): bool;

    /** Повертає кількість виконаних завдань. */
    public function countCompleted(): int;

    /** Повертає кількість прострочених завдань. */
    public function countOverdue(): int;
}
```

## TimestampableTrait.php
```php
<?php
declare(strict_types=1);

trait TimestampableTrait
{
    private string $createdAt;
    private ?string $updatedAt = null;

    /** Ініціалізує початкові значення дат створення та оновлення. */
    public function initTimestamps(?string $createdAt = null, ?string $updatedAt = null): void
    {
        $this->createdAt = $createdAt ?? date('Y-m-d H:i:s');
        $this->updatedAt = $updatedAt;
    }

    /** Оновлює мітку часу останньої модифікації на поточний момент. */
    public function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }
}
```

## Exceptions.php
```php
<?php
declare(strict_types=1);

/** Базовий клас для всіх доменних помилок у системі управління завданнями. */
class TaskManagerException extends RuntimeException {}

/** Виняток, що виникає при зверненні до завдання за неіснуючим ID. */
class TaskNotFoundException extends TaskManagerException
{
    public function __construct(int $taskId)
    {
        parent::__construct("Завдання з ідентифікатором #{$taskId} не знайдено.", 404);
    }
}

/** Виняток валідації вхідних даних (може містити перелік із кількох помилок). */
class ValidationException extends TaskManagerException
{
    /** @var string[] */
    private array $errors;

    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct('Помилка валідації даних форми: ' . implode(', ', $errors), 422);
    }

    /** Повертає масив текстових повідомлень про помилки. @return string[] */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
```

## Task.php
```php
use TimestampableTrait;

public function complete(): void
{
    $this->isCompleted = true;
    $this->touch(); // Оновлюємо мітку часу модифікації
}

public function toArray(): array
{
    return [
        'id'          => $this->id,
        'title'       => $this->title,
        'isCompleted' => $this->isCompleted,
        'deadline'    => $this->deadline,
        'createdAt'   => $this->getCreatedAt(),
        'updatedAt'   => $this->getUpdatedAt(),
    ];
}
```

## TaskRepository.php
```php
class TaskRepository implements TaskStorageInterface
{
    // У add() при помилках кидає ValidationException
    // У complete() і delete() при відсутності ID кидає TaskNotFoundException
}
```

## index.php
```php
try {
    // add, complete, delete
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
}
```

![Валідація](lab11_validation_error.png)
![Створено](lab11_created_at.png)
![Оновлено](lab11_updt_status.png)
![Запис](lab11_json.png)

## Відповіді на контрольні запитання

* **різниця між інтерфейсом та абстрактним класом - у чому полягає відмінність між interface та abstract class, і чому для сховища TaskStorageInterface обрано саме інтерфейс**
  Інтерфейс задає лише контракт без стану й реалізується в кількох класах, а абстрактний клас може мати поля й готовий код, але наслідується лише раз. Для TaskStorageInterface взяли інтерфейс, щоб зафіксувати єдиний контракт для JSON або БД

* **переваги слабого зв’язку (Loose Coupling) - як саме підключення репозиторію через контракт TaskStorageInterface полегшить майбутній перехід від JSON-файлів до бази даних MySQL за допомогою PDO**
  index.php спирається на контракт TaskStorageInterface, а не на роботу з tasks.json. Для переходу на PDO достатньо створити новий клас-реалізацію і підставити його замість файлового репозиторію без переписування логіки контролера.

* **горизонтальне перевикористання через трейти - яку проблему розв’язує TimestampableTrait в умовах відсутності множинного наслідування класів у PHP**
  Вирішує проблему дублювання коду аудиту дат (createdAt, updatedAt, initTimestamps(), touch()) у кількох класах, коли PHP не дозволяє множинне спадкування класів.

* **черговість перехоплення у блоках catch - чому блок catch (ValidationException $e) обов’язково повинен розміщуватися перед catch (TaskManagerException $e) та catch (Throwable $e)**
  ValidationException наслідує TaskManagerException (а той — RuntimeException / Throwable), тому якщо поставити загальний catch вище, він перехопить помилку першим і не дасть викликати $e->getErrors().

* **призначення секції finally - за яких обставин виконується код всередині блоку finally, і які завдання з вивільнення системних ресурсів доцільно в ньому розташовувати**
  return чи повторному викиданні винятку). У ньому доцільно закривати файли, з'єднання, блокування або писати технічний лог/аудит.
