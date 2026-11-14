<?php

/*
|--------------------------------------------------------------------------
| Laravel 13 runway (comment only, no refactor)
|--------------------------------------------------------------------------
|
| This is the Laravel 10/11-era bootstrap file. Laravel 11+ expects
| bootstrap/app.php to return Application::configure(basePath: dirname(__DIR__))
| with ->withRouting(), ->withMiddleware() and ->withExceptions() instead of the
| three container singletons below. Laravel 12 still supports this form, so the
| migration is deferred to the Laravel 13 upgrade, where:
|
|   - Http Kernel + $middleware / $middlewareGroups / $routeMiddleware
|     (App\Http\Kernel) move into ->withMiddleware(), and the legacy
|     $routeMiddleware aliases become $middleware->alias([...]).
|   - App\Console\Kernel commands/schedule move into ->withCommands() and
|     routes/console.php.
|   - App\Exceptions\Handler moves into ->withExceptions().
|
| Keep this file as the single registration point until that upgrade.
*/

$app = new Illuminate\Foundation\Application(
    $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__)
);

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);

return $app;
