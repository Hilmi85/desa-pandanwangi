<?php

use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\BudgetItem;
use App\Models\BudgetYear;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\DailyVisit;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Hamlet;
use App\Models\HighlightStat;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageVisit;
use App\Models\PasswordReset;
use App\Models\Post;
use App\Models\Potential;
use App\Models\PotentialImage;
use App\Models\QuickLink;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\ServiceStep;
use App\Models\SiteSetting;
use App\Models\StatisticCategory;
use App\Models\StatisticItem;
use App\Models\Tag;
use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Cache Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default cache store that will be used by the
    | framework. This connection is utilized if another isn't explicitly
    | specified when running a cache operation inside the application.
    |
    */

    'default' => env('CACHE_STORE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Cache Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the cache "stores" for your application as
    | well as their drivers. You may even define multiple stores for the
    | same cache driver to group types of items stored in your caches.
    |
    | Supported drivers: "array", "database", "file", "memcached",
    |                    "redis", "dynamodb", "storage", "octane",
    |                    "session", "failover", "null"
    |
    */

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/locks'),
        ],

        'storage' => [
            'driver' => 'storage',
            'disk' => env('CACHE_STORAGE_DISK'),
            'path' => env('CACHE_STORAGE_PATH', 'framework/cache/data'),
        ],

        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
            'sasl' => [
                env('MEMCACHED_USERNAME'),
                env('MEMCACHED_PASSWORD'),
            ],
            'options' => [
                // Memcached::OPT_CONNECT_TIMEOUT => 2000,
            ],
            'servers' => [
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                    'port' => env('MEMCACHED_PORT', 11211),
                    'weight' => 100,
                ],
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
        ],

        'dynamodb' => [
            'driver' => 'dynamodb',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
            'endpoint' => env('DYNAMODB_ENDPOINT'),
        ],

        'octane' => [
            'driver' => 'octane',
        ],

        'failover' => [
            'driver' => 'failover',
            'stores' => [
                'database',
                'array',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | When utilizing the APC, database, memcached, Redis, and DynamoDB cache
    | stores, there might be other applications using the same cache. For
    | that reason, you may prefix every cache key to avoid collisions.
    |
    */

    'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),

    /*
    |--------------------------------------------------------------------------
    | Serializable Classes
    |--------------------------------------------------------------------------
    |
    | This value determines the classes that can be unserialized from cache
    | storage. By default, no PHP classes will be unserialized from your
    | cache to prevent gadget chain attacks if your APP_KEY is leaked.
    |
    | Public page caches intentionally store Eloquent models and their
    | loaded relations, so only the application models and the framework
    | collection classes used by those payloads are allowed here.
    |
    */

    'serializable_classes' => [
        AuditLog::class,
        Banner::class,
        BudgetItem::class,
        BudgetYear::class,
        Category::class,
        ContactMessage::class,
        DailyVisit::class,
        Document::class,
        Event::class,
        Gallery::class,
        GalleryItem::class,
        Hamlet::class,
        HighlightStat::class,
        Media::class,
        MenuItem::class,
        Page::class,
        PageVisit::class,
        PasswordReset::class,
        Post::class,
        Potential::class,
        PotentialImage::class,
        QuickLink::class,
        Service::class,
        ServiceRequirement::class,
        ServiceStep::class,
        SiteSetting::class,
        StatisticCategory::class,
        StatisticItem::class,
        Tag::class,
        User::class,
        VillageOfficial::class,
        VillageProfile::class,
        Illuminate\Database\Eloquent\Collection::class,
        Collection::class,
    ],

];
