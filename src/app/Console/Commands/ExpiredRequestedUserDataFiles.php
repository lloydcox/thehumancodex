<?php

namespace App\Console\Commands;

use App\UserDataDownloadRequest;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * A console command to clean up expired user data download files.
 *
 * This command is intended to be run on a schedule (e.g., daily) to remove
 * generated ZIP files for user data download requests that are older than
 * a specified period (currently 24 hours).
 */
class ExpiredRequestedUserDataFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'expired:requested-files';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired ZIP files from user data download requests.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * This method finds all UserDataDownloadRequest records older than 24 hours,
     * deletes the associated ZIP file from the public storage, and updates the
     * record's status to 'deleted'.
     *
     * @return int
     */
    public function handle(): int
    {
        $this->info('Searching for expired user data files...');

        $limit = Carbon::now()->subDay();
        $expiredFiles = UserDataDownloadRequest::where('created_at', '<', $limit)
            ->where('status', '!=', 'deleted')
            ->get();

        if ($expiredFiles->isEmpty()) {
            $this->info('No expired files found.');
            return 0;
        }

        $this->info("Found {$expiredFiles->count()} expired file(s) to delete.");

        foreach ($expiredFiles as $expiredFile) {
            $zipPath = public_path($expiredFile->zip_file);
            if (file_exists($zipPath)) {
                if (unlink($zipPath)) {
                    $expiredFile->status = 'deleted';
                    $expiredFile->save();
                    $this->line("Deleted: {$zipPath}");
                } else {
                    $this->error("Failed to delete: {$zipPath}");
                    Log::error("Failed to delete expired data file: {$zipPath}");
                }
            } else {
                // The file doesn't exist, but the record is old. Mark as deleted.
                $this->warn("File not found, but marking as deleted: {$zipPath}");
                $expiredFile->status = 'deleted';
                $expiredFile->save();
            }
        }

        $this->info('Expired file cleanup complete.');
        return 0;
    }
}
