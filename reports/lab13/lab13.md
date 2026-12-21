# Лабораторна робота №13
 
## Фрагменти коду
 
## TaskRepository.php
 
### add()
 
```php
  public function add(int $userId, string $title, ?string $deadline = null): Task
  {
    $errors = [];
    $trimmedTitle = trim($title);
 
      if (empty($trimmedTitle)) {
          $errors['title'] = 'Назва завдання є обов\'язковою для заповнення.';
      } elseif (mb_strlen($trimmedTitle) < 3) {
          $errors['title'] = 'Назва завдання має містити щонайменше 3 символи.';
      }
 
      if (!empty($deadline) && strtotime($deadline) === false) {
          $errors['deadline'] = 'Вказано некоректний формат дати дедлайну.';
      }
 
      if (!empty($errors)) {
          throw new ValidationException($errors);
      }
 
      $sql = '
        INSERT INTO tasks (user_id, title, is_completed, deadline, created_at)
           VALUES (:user_id, :title, 0, :deadline, NOW())
      ';
 
      $stmt = $this->pdo->prepare($sql);
      $stmt->execute([
          ':user_id' => $userId,
          ':title' => $trimmedTitle,
          ':deadline' => !empty($deadline) ? $deadline : null,
      ]);
 
      $newId = (int) $this->pdo->lastInsertId();
 
    $createdTask = $this->findByIdAndUser($newId, $userId);
    if ($createdTask === null) {
        throw new RuntimeException('Не вдалося отримати створене завдання з бази даних.');
    }
 
      return $createdTask;
  }
```
 
### findAllByUser()
 
```php
     public function findAllByUser(int $userId, int $page = 1, int $perPage = 5): array
  {
      $offset = ($page - 1) * $perPage;
 
      $sql = '
         SELECT id, user_id, title, is_completed, deadline, created_at, updated_at
         FROM tasks
         WHERE user_id = :user_id
         ORDER BY id DESC
         LIMIT :limit OFFSET :offset
      ';
 
      $stmt = $this->pdo->prepare($sql);
 
    // При вимкненій емуляції параметри LIMIT та OFFSET мають бути строго цілими числами
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
 
      $stmt->execute();
 
      $rows = $stmt->fetchAll();
      return array_map(fn(array $row) => Task::fromArray($row), $rows);
  }
```
 
### complete()
 
```php
  public function complete(int $id, int $userId): bool
  {
    $stmt = $this->pdo->prepare('
        UPDATE tasks
        SET is_completed = 1, updated_at = NOW()
        WHERE id = :id AND user_id = :user_id
    ');
 
      $stmt->execute([
          ':id'   => $id,
          ':user_id' => $userId,
      ]);
 
    if ($stmt->rowCount() === 0) {
        // Перевіряємо, чи взагалі існує завдання
        if ($this->findByIdAndUser($id, $userId) === null) {
            throw new TaskNotFoundException($id);
        }
    }
 
      return true;
  }
```
 
### delete()
 
```php
    public function delete(int $id, int $userId): bool
    {
      $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :user_id');
      $stmt->execute([
          ':id'   => $id,
          ':user_id' => $userId,
      ]);
 
      if ($stmt->rowCount() === 0) {
          throw new TaskNotFoundException($id);
      }
 
         return true;
     }
```
 
![Пагінація — сторінка 1](lab13_page1.png)
![Пагінація — сторінка 2](lab13_page2.png)
![Записи в MySQL](lab13_tasks_browse.png)
![Перевірка введення тексту](lab13_prepared_statement.png)
![Виконане завдання](lab13_completed.png)
![Видалене завдання](lab13_deleted.png)
 
## Відповіді на контрольні запитання
 
* **Що таке PDO та які переваги воно надає порівняно із mysql_* та процедурним mysqli?**
  PDO — об’єктний інтерфейс роботи з різними СКБД через відповідні драйвери. Він має узгоджений API, підтримує підготовлені вирази, винятки, транзакції та режими вибірки. mysql_* більше немає, а mysqli працює саме з MySQL і також підтримує підготовлені вирази
 
* **Як підготовлені вирази захищають від SQL-ін’єкцій і чому конкатенація змінних у SQL вразлива?**
  Спочатку готується SQL-команда з плейсхолдерами, потім змінні передаються окремими параметрами. Їхній вміст обробляється як дані, а не частина SQL-синтаксису. Конкатенація неперевіреного вводу дозволяє користувачу змінити структуру запиту
 
* **Чому для LIMIT та OFFSET використовують bindValue() із PDO::PARAM_INT, а не масив execute()?**
  LIMIT та OFFSET повинні отримувати цілі числа. Явне прив’язування PDO::PARAM_INT забезпечує правильний тип, а параметри масиву execute() зазвичай трактуються як рядки, що може спричинити проблеми в SQL
 
* **Для чого призначений PDO::lastInsertId(), коли його викликати і що він повертає?**
  Метод повертає ідентифікатор останнього вставленого запису, зокрема AUTO_INCREMENT у MySQL, як рядок або false у разі невдачі. Його викликають на тому самому з’єднанні одразу після успішного INSERT та до наступної вставки; у репозиторії результат перетворено на int
 
* **Як реалізується пагінація? Поясніть offset = (page - 1) * perPage.**
  COUNT(*) визначає загальну кількість записів, LIMIT — розмір сторінки, OFFSET — кількість рядків, які пропускають. Для першої сторінки offset = 0, для другої при perPage = 5 — 5. ORDER BY задає стабільний порядок, а загальна кількість сторінок обчислюється через ceil(total / perPage)