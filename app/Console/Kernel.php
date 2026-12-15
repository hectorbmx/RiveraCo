<?php

namespace App\Console;

use App\Jobs\EnviarAvisoDocumentoEmpleadoRechazado;
use App\Jobs\EnviarAvisoRequisicionMaterial;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('attendance:request-connect-sync')->everyFiveMinutes()->withoutOverlapping(10);
        // $schedule->command('inspire')->hourly();
        $schedule->command('app:check-insurance-expirations')->dailyAt('08:00');
        $schedule->command('vehiculos:alertas-preventivo-km')->dailyAt('08:15');
        $schedule->command('maquinas:alertas-preventivo')->dailyAt('08:30')->withoutOverlapping();
        $schedule->command('queue:work', [
            'database',
            '--queue' => implode(',', [EnviarAvisoRequisicionMaterial::COLA, EnviarAvisoDocumentoEmpleadoRechazado::COLA]),
            '--stop-when-empty',
            '--max-time' => 50,
            '--timeout' => 55,
        ])->everyMinute()->withoutOverlapping(5);
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
