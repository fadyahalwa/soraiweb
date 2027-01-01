<?php

namespace App\Providers;

use App\Models\CompanyProfile;
use App\Models\FinancialAccount;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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

        View::composer('auth.login', function ($view): void {
            try {
                $profile = Cache::remember('sorai.company_profile', 300, function () {
                    return CompanyProfile::first(['id', 'brand_name', 'legal_name', 'email']);
                });
                $brandLabel = $profile?->brand_name ?: 'SORAIWEB';
                $brandEmail = $profile?->email ?: 'email@soraiweb.com';
            } catch (Throwable $e) {
                $brandLabel = 'SORAIWEB';
                $brandEmail = 'email@soraiweb.com';
            }

            $view->with('brandLabel', $brandLabel)->with('brandEmail', $brandEmail);
        });

        View::composer('layouts.app', function ($view): void {
            try {
                $authUser = Auth::user();
                $authId = $authUser?->id;
                $accounts = $authUser?->hasFinanceAccess()
                    ? Cache::remember('sorai.active_financial_accounts', 300, function () {
                        return FinancialAccount::where('is_active', true)->orderBy('id')->get(['id', 'name', 'account_type']);
                    })
                    : collect();
                $companyProfile = Cache::remember('sorai.company_profile', 300, function () {
                    return CompanyProfile::first(['id', 'brand_name', 'legal_name', 'email']);
                });
                if ($authId) {
                    $notifications = Notification::where('user_id', $authId)->orderByDesc('created_at')->limit(8)->get();
                    $unreadCount = Notification::where('user_id', $authId)->whereNull('read_at')->count();
                } else {
                    $notifications = collect();
                    $unreadCount = 0;
                }
            } catch (Throwable $e) {
                $accounts = collect();
                $companyProfile = null;
                $notifications = collect();
                $unreadCount = 0;
            }

            $view->with('navAccounts', $accounts)
                ->with('navCompanyProfile', $companyProfile)
                ->with('navNotifications', $notifications)
                ->with('navUnreadNotificationsCount', $unreadCount);
        });
    }
}
