<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Project;
use App\Models\Relation;
use App\Models\Task;
use App\Models\User;
use App\Policies\ClientPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\RelationPolicy;
use App\Policies\TaskPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Relation::class, RelationPolicy::class);

        Gate::define('view-finance', fn (User $user): bool => $user->isFinanceTeam());
        Gate::define('manage-finance', fn (User $user): bool => $user->isFinanceTeam());
        Gate::define('manage-project-finance', fn (User $user, Project $project): bool => $user->isFinanceTeam());
        Gate::define('view-project-finance', fn (User $user, Project $project): bool => $user->isFinanceTeam() || $project->isFinanceMember($user));

        Gate::define('module.dashboard', fn (User $user): bool => true);
        Gate::define('module.clients', fn (User $user): bool => $user->hasModule('sales'));
        Gate::define('module.relations', fn (User $user): bool => $user->hasModule('relations'));
        Gate::define('module.referrals', fn (User $user): bool => $user->isFinanceTeam());
        Gate::define('module.projects', fn (User $user): bool => $user->hasModule('projects'));
        Gate::define('module.archive', fn (User $user): bool => $user->hasModule('projects'));
        Gate::define('module.finance', fn (User $user): bool => $user->isFinanceTeam());
        Gate::define('reopen-payroll', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-company', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-assets', fn (User $user): bool => $user->isFinanceTeam() && $user->hasModule('assets'));
        Gate::define('manage-contracts', fn (User $user): bool => $user->hasModule('contracts'));
        Gate::define('module.attendance', fn (User $user): bool => $user->hasModule('attendance'));
        Gate::define('module.assets', fn (User $user): bool => $user->hasModule('assets'));
        Gate::define('module.executive', fn (User $user): bool => $user->hasModule('executive'));
        Gate::define('module.users', fn (User $user): bool => $user->isAdmin());
    }
}
