<?php

namespace App\Providers;

use App\Admin\AdminModuleRegistry;
use App\Admin\DatabaseBackupDumper;
use App\Admin\MySqlDatabaseBackupDumper;
use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\BudgetItem;
use App\Models\BudgetYear;
use App\Models\Category;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Hamlet;
use App\Models\HighlightStat;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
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
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\PublicPageCache;
use App\PublicSiteData;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(DatabaseBackupDumper::class, MySqlDatabaseBackupDumper::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('admin-login', static function (Request $request): array {
            $identifier = Str::transliterate(Str::lower((string) $request->input('identity')));

            return [
                Limit::perMinute(5)->by('admin-login:'.$identifier.'|'.$request->ip()),
                Limit::perMinute(20)->by('admin-login-ip:'.$request->ip()),
            ];
        });
        RateLimiter::for('admin-password-reset', static function (Request $request): array {
            return [
                Limit::perMinute(4)->by('admin-reset:'.Str::lower((string) $request->input('email')).'|'.$request->ip()),
                Limit::perMinute(12)->by('admin-reset-ip:'.$request->ip()),
            ];
        });

        foreach ([
            AuditLog::class,
            Banner::class,
            BudgetItem::class,
            BudgetYear::class,
            Category::class,
            Document::class,
            Event::class,
            Gallery::class,
            GalleryItem::class,
            Hamlet::class,
            HighlightStat::class,
            MenuItem::class,
            Media::class,
            Page::class,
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
            VillageOfficial::class,
            VillageProfile::class,
        ] as $model) {
            $flush = static function ($model = null): void {
                PublicPageCache::flush();
            };

            $model::saved($flush);
            $model::deleted($flush);

            if (method_exists($model, 'restore')) {
                $model::restored($flush);
            }
        }

        View::composer(['layouts.main', 'admin.layout', 'admin.login', 'admin.forgot-password', 'admin.reset-password'], static function ($view): void {
            $view->with((new PublicSiteData)->layoutData());
        });

        View::composer('admin.layout', static function ($view): void {
            $user = Auth::user();
            $view->with('adminNavigation', $user ? app(AdminModuleRegistry::class)->navigationFor($user) : []);
        });
    }
}
