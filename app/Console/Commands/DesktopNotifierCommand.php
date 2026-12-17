<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\TaskNotification;
use App\Models\User;
use App\Services\RecurringTaskCalendarService;
use App\Services\TaskAlarmService;
use App\Services\WindowsDesktopNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class DesktopNotifierCommand extends Command
{
    protected $signature = 'notifications:desktop-daemon
        {--interval=15 : Segundos entre cada verificación}
        {--once : Ejecutar un solo ciclo y terminar}
        {--no-sound : Desactivar alarma sonora de 5 segundos}
        {--user= : Correo de un usuario específico (opcional)}';

    protected $description = 'Proceso en segundo plano que dispara notificaciones nativas de Windows y alarma de 5s para novedades de tareas.';

    public function handle(
        RecurringTaskCalendarService $recurringService,
        TaskAlarmService $alarmService,
        WindowsDesktopNotifier $desktopNotifier,
    ): int {
        $interval = max(5, (int) $this->option('interval'));
        $runOnce = (bool) $this->option('once');
        $withSound = ! (bool) $this->option('no-sound');
        $userEmail = $this->option('user');

        $this->info("Agente de alarmas de Windows iniciado (intervalo: {$interval}s).");

        do {
            $recurringService->generateDueInstances();

            $usersQuery = User::query()->where('is_active', true);
            if (is_string($userEmail) && $userEmail !== '') {
                $usersQuery->where('email', $userEmail);
            }

            $users = $usersQuery->get();

            foreach ($users as $user) {
                $alarmService->scanAndCreateAlarmsFor($user);

                $pending = TaskNotification::query()
                    ->where('user_id', $user->id)
                    ->whereNull('notified_os_at')
                    ->orderBy('created_at')
                    ->limit(5)
                    ->get();

                foreach ($pending as $notification) {
                    $notification->update(['notified_os_at' => Carbon::now()]);

                    $desktopNotifier->send(
                        $notification->title,
                        $notification->body,
                        $notification->type,
                        $withSound,
                    );

                    $this->line('['.Carbon::now()->format('H:i:s')."] Notificado: {$notification->title}");
                }
            }

            if ($runOnce) {
                break;
            }

            sleep($interval);
        } while (true);

        return self::SUCCESS;
    }
}
