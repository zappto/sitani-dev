<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Order;
use App\Models\Passkey;
use App\Models\Product;
use App\Models\Report;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\SellerProfilePolicy;
use App\Policies\UserPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkey as BasePasskey;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configureDevServerEnvironment();
        Passkeys::usePasskeyModel(Passkey::class);
        Passkeys::authorizeLoginUsing(
            static fn (Request $request, PasskeyUser $user, BasePasskey $passkey): bool => $user instanceof User && $user->isActive(),
        );
    }

    protected function configureDevServerEnvironment(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        ServeCommand::$passthroughVariables = array_values(array_unique([
            ...ServeCommand::$passthroughVariables,
            'DB_CONNECTION',
            'DB_HOST',
            'DB_PORT',
            'DB_DATABASE',
            'DB_USERNAME',
            'DB_PASSWORD',
        ]));
    }

    protected function configureAuthorization(): void
    {
        Gate::define('admin', static fn (User $user): bool => $user->isActive() && $user->isAdmin());
        Gate::define('seller', static fn (User $user): bool => $user->isActive() && $user->isSeller());
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(SellerProfile::class, SellerProfilePolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('global', fn (Request $request): Limit => Limit::perMinute(60)->by($this->rateLimitKey($request)));
        RateLimiter::for('product-writes', fn (Request $request): Limit => Limit::perMinute(30)->by($this->rateLimitKey($request)));
        RateLimiter::for('password-update', fn (Request $request): Limit => Limit::perMinute(6)->by($this->rateLimitKey($request)));
    }

    private function rateLimitKey(Request $request): string
    {
        $user = $request->user();
        $identifier = $user instanceof User ? (string) $user->getKey() : 'guest';

        return $identifier.'|'.$request->ip();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        FormRequest::failOnUnknownFields();
        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
