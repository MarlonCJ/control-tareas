<?php

declare(strict_types=1);

use App\Enums\ModuleKey;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RecurringTaskController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudyScheduleController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\WorkGroupController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('notifications')->name('notifications.')->group(function (): void {
        Route::get('/poll', [NotificationController::class, 'poll'])->name('poll');
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::post('/test', [NotificationController::class, 'sendTest'])->name('test');
        Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
    });

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
        Route::put('/password', [SettingsController::class, 'updatePassword'])->name('password.update');
        Route::put('/system', [SettingsController::class, 'updateSystem'])->middleware('admin')->name('system.update');
        Route::post('/system/reset-colors', [SettingsController::class, 'resetSystemColors'])->middleware('admin')->name('system.reset-colors');
        Route::post('/desktop-agent/install', [SettingsController::class, 'installDesktopAgent'])->middleware('admin')->name('desktop-agent.install');
        Route::post('/desktop-agent/uninstall', [SettingsController::class, 'uninstallDesktopAgent'])->middleware('admin')->name('desktop-agent.uninstall');
        Route::post('/desktop-agent/test', [SettingsController::class, 'testDesktopAgent'])->name('desktop-agent.test');
    });

    Route::middleware('module:'.ModuleKey::Tasks->value)->group(function (): void {
        Route::get('/tasks', [TaskController::class, 'index'])->name('modules.tasks');
        Route::get('/tasks/traceability', [TaskController::class, 'traceability'])->name('tasks.traceability');
        Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status.update');
        Route::post('/tasks/{task}/reactivate', [TaskController::class, 'reactivate'])->name('tasks.reactivate');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    });

    Route::middleware('module:'.ModuleKey::RecurringTasks->value)->group(function (): void {
        Route::get('/recurring-tasks', [RecurringTaskController::class, 'index'])->name('modules.recurring_tasks');
        Route::get('/recurring-tasks/create', [RecurringTaskController::class, 'create'])->name('recurring-tasks.create');
        Route::post('/recurring-tasks', [RecurringTaskController::class, 'store'])->name('recurring-tasks.store');
        Route::get('/recurring-tasks/{recurringTask}/edit', [RecurringTaskController::class, 'edit'])->name('recurring-tasks.edit');
        Route::put('/recurring-tasks/{recurringTask}', [RecurringTaskController::class, 'update'])->name('recurring-tasks.update');
        Route::post('/recurring-tasks/generate-today', [RecurringTaskController::class, 'generateToday'])->name('recurring-tasks.generate-today');
        Route::delete('/recurring-tasks/{recurringTask}', [RecurringTaskController::class, 'destroy'])->name('recurring-tasks.destroy');
    });

    Route::middleware('module:'.ModuleKey::WorkGroups->value)->group(function (): void {
        Route::get('/work-groups', [WorkGroupController::class, 'index'])->name('modules.work_groups');
        Route::get('/work-groups/create', [WorkGroupController::class, 'create'])->name('work-groups.create');
        Route::post('/work-groups', [WorkGroupController::class, 'store'])->name('work-groups.store');
        Route::get('/work-groups/{workGroup}', [WorkGroupController::class, 'show'])->name('work-groups.show');
        Route::get('/work-groups/{workGroup}/edit', [WorkGroupController::class, 'edit'])->name('work-groups.edit');
        Route::put('/work-groups/{workGroup}', [WorkGroupController::class, 'update'])->name('work-groups.update');
        Route::delete('/work-groups/{workGroup}', [WorkGroupController::class, 'destroy'])->name('work-groups.destroy');
    });

    Route::middleware('module:'.ModuleKey::StudyPlanner->value)->group(function (): void {
        Route::get('/study-planner', [StudyScheduleController::class, 'index'])->name('modules.study_planner');
        Route::get('/study-planner/create', [StudyScheduleController::class, 'create'])->name('study-planner.create');
        Route::post('/study-planner', [StudyScheduleController::class, 'store'])->name('study-planner.store');
        Route::get('/study-planner/{studySchedule}/edit', [StudyScheduleController::class, 'edit'])->name('study-planner.edit');
        Route::put('/study-planner/{studySchedule}', [StudyScheduleController::class, 'update'])->name('study-planner.update');
        Route::delete('/study-planner/{studySchedule}', [StudyScheduleController::class, 'destroy'])->name('study-planner.destroy');
    });

    Route::middleware('module:'.ModuleKey::Timeline->value)->group(function (): void {
        Route::get('/timeline', [TimelineController::class, 'index'])->name('modules.timeline');
    });

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin')
        ->group(function (): void {
            Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
            Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/modules', [UserManagementController::class, 'syncModules'])->name('users.modules.sync');
            Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
        });
});
