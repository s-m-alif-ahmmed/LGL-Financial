<?php

namespace App\Filament\Widgets;

use App\Models\AddAmount;
use App\Models\Cuisine;
use App\Models\Dietary;
use App\Models\Goal;
use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Models\MealType;
use App\Models\Occasion;
use App\Models\Recipe;
use App\Models\User;
use App\Models\Withdraw;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(
                'Total Users',
                // Get the total number of users
                User::where('role', 'User')->count()
            )
                ->description('New Users (' . Carbon::now()->format('F') . '): ' . User::where('role', 'User')->whereMonth('created_at', Carbon::now()->month)->count())
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart(
                // Chart data for this month, with the count for each day in the current month
                    collect(range(0, Carbon::now()->daysInMonth - 1))
                        ->map(
                            fn($day) =>
                            User::where('role', 'User')
                                ->whereDate('created_at', Carbon::now()->startOfMonth()->addDays($day))
                                ->count()
                        )
                        ->toArray()
                )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make(
                'Total Goals',
                // Get the total number of goals
                Goal::published()->count()
            )
                ->description('New Goals (' . Carbon::now()->format('F') . '): ' . Goal::published()->whereMonth('created_at', Carbon::now()->month)->count())
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart(
                // Chart data for this month, with the count for each day in the current month
                    collect(range(0, Carbon::now()->daysInMonth - 1))
                        ->map(
                            fn($day) =>
                            Goal::published()
                                ->whereDate('created_at', Carbon::now()->startOfMonth()->addDays($day))
                                ->count()
                        )
                        ->toArray()
                )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make(
                'Total Add Amounts',
                // Get the total number of goals
                AddAmount::published()->sum('amount')
            )
                ->description('New Add Amounts (' . Carbon::now()->format('F') . '): ' . AddAmount::published()->whereMonth('created_at', Carbon::now()->month)->count())
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart(
                // Chart data for this month, with the count for each day in the current month
                    collect(range(0, Carbon::now()->daysInMonth - 1))
                        ->map(
                            fn($day) =>
                            AddAmount::published()
                                ->whereDate('created_at', Carbon::now()->startOfMonth()->addDays($day))
                                ->sum('amount')
                        )
                        ->toArray()
                )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make(
                'Total Withdraws',
                // Get the total number of goals
                Withdraw::published()->sum('amount')
            )
                ->description('New Withdraws (' . Carbon::now()->format('F') . '): ' . Withdraw::published()->whereMonth('created_at', Carbon::now()->month)->count())
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart(
                // Chart data for this month, with the count for each day in the current month
                    collect(range(0, Carbon::now()->daysInMonth - 1))
                        ->map(
                            fn($day) =>
                            Withdraw::published()
                                ->whereDate('created_at', Carbon::now()->startOfMonth()->addDays($day))
                                ->sum('amount')
                        )
                        ->toArray()
                )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
