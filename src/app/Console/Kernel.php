<?php

namespace App\Console;

use App\Console\Commands\ExpiredRequestedUserDataFiles;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

/**
 * The console kernel of the application.
 *
 * This class is responsible for registering the custom Artisan commands
 * and defining the schedule for when those commands should be run.
 */
class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        ExpiredRequestedUserDataFiles::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * This method is called by Laravel to define the scheduled tasks.
     * It schedules the command to clean up expired user data files to run every minute.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('expired:requested-files')
            ->everyMinute();
    }

    /**
     * Register the commands for the application.
     *
     * This method loads the command definitions from the console routes file.
     *
     * @return void
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
