<?php

namespace App\Providers;

use App\Models\CompanyProfile;
use App\Models\DocumentCategory;
use App\Models\FinancialAccount;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('components.pagination');

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasPermission($ability) ? true : null;
        });

        View::composer(['layouts.app', 'dashboard', 'projects.index'], function ($view): void {
            try {
                $accounts = FinancialAccount::where('is_active', true)->orderBy('id')->get(['id', 'name', 'account_type']);
                $teamUsers = User::where('is_active', true)->orderBy('id')->limit(6)->get(['id', 'full_name', 'avatar_path']);
                $docCategories = DocumentCategory::orderBy('name')->get(['id', 'name']);
                $companyProfile = CompanyProfile::first(['id', 'brand_name', 'legal_name']);
                $authId = Auth::id();
                if ($authId) {
                    $notifications = Notification::where('user_id', $authId)->orderByDesc('created_at')->limit(8)->get();
                    $unreadCount = Notification::where('user_id', $authId)->whereNull('read_at')->count();
                } else {
                    $notifications = collect();
                    $unreadCount = 0;
                }
            } catch (Throwable $e) {
                $accounts = collect();
                $teamUsers = collect();
                $docCategories = collect();
                $companyProfile = null;
                $notifications = collect();
                $unreadCount = 0;
            }

            $view->with('navAccounts', $accounts)
                ->with('navTeamUsers', $teamUsers)
                ->with('navDocumentCategories', $docCategories)
                ->with('navCompanyProfile', $companyProfile)
                ->with('navNotifications', $notifications)
                ->with('navUnreadNotificationsCount', $unreadCount);
        });
    }
}
