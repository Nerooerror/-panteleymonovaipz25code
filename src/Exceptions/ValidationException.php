<?php
declare(strict_types=1);

require_once __DIR__ . '/TaskManagerException.php';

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