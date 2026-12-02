<?php
declare(strict_types=1);
namespace App\Core;

final class View
{
    /** Set by portal/_nav.php while a page renders: the layout then wraps the page in the admin shell (left sidebar). */
    public static ?array $shell = null;

    /** Include views/<name>.php in place (no layout); used for reusable fragments. */
    public static function partial(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require APP_PATH . '/views/' . $name . '.php';
    }

    /** Render views/<name>.php inside views/layout.php. */
    public static function render(string $name, array $data = [], bool $layout = true): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_PATH . '/views/' . $name . '.php';
        $content = ob_get_clean();
        if ($layout) {
            $pageTitle = $data['title'] ?? null;
            require APP_PATH . '/views/layout.php';
        } else {
            echo $content;
        }
    }
}
