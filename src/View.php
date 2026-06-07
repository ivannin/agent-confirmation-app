<?php

declare(strict_types=1);

namespace App;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = [], ?string $layout = 'base'): string
    {
        $templatePath = dirname(__DIR__) . '/templates/' . $template . '.php';

        if (!is_readable($templatePath)) {
            throw new \RuntimeException('Template not found: ' . $template);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        include $templatePath;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            return $content;
        }

        $layoutPath = dirname(__DIR__) . '/templates/layouts/' . $layout . '.php';

        if (!is_readable($layoutPath)) {
            return $content;
        }

        ob_start();
        include $layoutPath;
        return (string) ob_get_clean();
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
