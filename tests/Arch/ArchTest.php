<?php

declare(strict_types=1);

/**
 * Контроль слоёв (Pest Arch) — автоматическая проверка правила зависимостей
 * гексагональной архитектуры. Слои:
 *
 *   Domain         — чистые правила, порты, VO; ни от чего не зависит (кроме моделей данных).
 *   Application    — use-case'ы; зависит только от Domain (+ App\Models, Ramsey UUID).
 *   Infrastructure — адаптеры портов; может звать Application (consumer = driving-адаптер).
 *   Http / Console — точки входа (Presentation): Http → Application/Domain; Console — wiring воркеров.
 *
 * Модель данных (App\Models, Eloquent) сознательно пересекает границы портов, поэтому в запретных списках её нет.
 */

// --- Глобальные практики ----------------------------------------------------

arch('strict_types everywhere')
    ->expect('App')
    ->toUseStrictTypes();

arch('no debug leftovers')
    ->expect(['dd', 'dump', 'var_dump', 'var_export', 'ray', 'print_r'])
    ->not->toBeUsed();

// --- Domain -----------------------------------------------------------------

arch('Domain depends on nothing (no layers, no framework)')
    ->expect('App\Domain')
    ->not->toUse([
        'App\Application',
        'App\Infrastructure',
        'App\Http',
        'App\Console',
        'App\Providers',
        'App\OpenApi',
        'Illuminate',
    ]);

// --- Application ------------------------------------------------------------

arch('Application depends only on Domain (no infrastructure, presentation or framework)')
    ->expect('App\Application')
    ->not->toUse([
        'App\Infrastructure',
        'App\Http',
        'App\Console',
        'App\Providers',
        'App\OpenApi',
        'Illuminate',
    ]);

// --- Infrastructure ---------------------------------------------------------

arch('Infrastructure does not depend on presentation')
    ->expect('App\Infrastructure')
    ->not->toUse([
        'App\Http',
        'App\Console',
        'App\OpenApi',
    ]);

// --- Presentation: Http -----------------------------------------------------

arch('Http does not reach Infrastructure directly (only via ports/DI)')
    ->expect('App\Http')
    ->not->toUse('App\Infrastructure');

// --- Структурные инварианты -------------------------------------------------

arch('domain ports are interfaces')
    ->expect([
        'App\Domain\Notification\NotificationRepository',
        'App\Domain\Outbox\OutboxRepository',
        'App\Domain\Idempotency\IdempotencyStore',
        'App\Domain\Messaging\MessagePublisher',
        'App\Domain\Provider\ProviderRegistry',
        'App\Domain\Support\TransactionManager',
    ])
    ->toBeInterfaces();

arch('Eloquent models live only in App\\Models')
    ->expect('App\Models')
    ->toExtend('Illuminate\Database\Eloquent\Model');

arch('controllers are invokable')
    ->expect('App\Http\Controllers\Api')
    ->toBeInvokable();