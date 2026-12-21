# Лабораторна робота №14
 
## Фрагменти коду
 
## Router.php
 
```php
  public function dispatch(string $method, string $uri): void
  {
      // Відокремлюємо шлях від GET-параметрів (/tasks?page=2 -> /tasks)
      $path = parse_url($uri, PHP_URL_PATH) ?? '/';
      // Нормалізуємо шлях: видаляємо зайвий слеш у кінці, крім кореня
      if ($path !== '/' && str_ends_with($path, '/')) {
          $path = rtrim($path, '/');
      }
 
      $method = strtoupper($method);
 
      // Перевіряємо наявність маршруту в таблиці
      if (!isset($this->routes[$method][$path])) {
          $this->handleNotFound($method, $path);
          return;
      }
 
      [$controllerClass, $actionMethod] = $this->routes[$method][$path];
 
    if (!class_exists($controllerClass)) {
        throw new RuntimeException("Клас контролера '{$controllerClass}' не знайдено.");
    }
 
      $controller = new $controllerClass();
 
     if (!method_exists($controller, $actionMethod)) {
         throw new RuntimeException("Метод '{$actionMethod}' не знайдено в класі '{$controllerClass}'.");
     }
 
      // Викликаємо відповідну дію контролера
      $controller->$actionMethod();
  }
```
 
## BaseController.php
 
```php
    protected function render(string $view, array $data = []): void
    {
        // Перетворюємо ключі асоціативного масиву на окремі локальні змінні
        extract($data);
 
        $viewFile = __DIR__ . '/../../views/' . $view . '.php';
 
        if (!file_exists($viewFile)) {
            throw new RuntimeException("Файл представлення не знайдено: {$viewFile}");
        }
 
     // Запускаємо буферизацію виводу для отримання згенерованого HTML сторінки
     ob_start();
     require $viewFile;
     $content = ob_get_clean();
 
        // Підключаємо загальний макет, куди підставляється змінна $content
        $layoutFile = __DIR__ . '/../../views/layouts/main.php';
 
        if (!file_exists($layoutFile)) {
            throw new RuntimeException("Файл макета не знайдено: {$layoutFile}");
        }
 
        require $layoutFile;
    }
```
 
![Структура](lab14_structure.png)
![Список завдань після входу](lab14_tasks.png)
![Сторінка 404](lab14_404.png)
 
## Відповіді на контрольні запитання
 
* **Опишіть три складові MVC та їхню взаємодію в обробці HTTP-запиту.**
  Model представляє дані й правила роботи з ними; View відповідає за відображення; Controller приймає запит, викликає модель/репозиторій і передає отримані дані у View. Router визначає потрібний контролер за методом і шляхом запиту
 
* **Що таке Front Controller і які його переваги?**
  Це єдина точка входу для запитів застосунку — public/index.php. Вона централізує запуск сесії, завантаження класів та маршрутизацію, зменшуючи дублювання коду в різних PHP-файлах
 
* **Чому DocumentRoot має вказувати виключно на public/, а src/ і views/ бути за його межами?**
  Через браузер доступними мають бути тільки публічна точка входу та статичні ресурси. Файли моделей, контролерів, конфігурації та шаблонів поза DocumentRoot не можна безпосередньо запросити URL-адресою; це зменшує ризик розкриття серверного коду
 
* **Як працює Router і навіщо parse_url($uri, PHP_URL_PATH)?**
  Router зіставляє HTTP-метод і шлях з парою клас контролера — метод. parse_url() виділяє лише шлях, відкидаючи query string: /?page=2 має використовувати той самий маршрут /, а параметр page обробляється окремо
 
* **Поясніть render(), extract($data) та буферизацію ob_start()/ob_get_clean(). Чому шаблони залишаються чистими від бізнес-логіки?** 
  extract($data) створює локальні змінні з ключів переданого масиву. ob_start() починає накопичувати HTML, require підключає шаблон, ob_get_clean() повертає отриманий вивід у $content. Макет підставляє $content; обробку даних і запитів виконує контролер, а шаблон відображає результат
 