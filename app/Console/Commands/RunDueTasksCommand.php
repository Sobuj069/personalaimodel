<?php

namespace App\Console\Commands;

use App\Services\TaskRunnerService;
use Illuminate\Console\Command;

class RunDueTasksCommand extends Command
{
    protected $signature = 'assistant:run-due';

    protected $description = 'Execute all due personal AI assistant tasks and scheduled YouTube uploads';

    public function handle(TaskRunnerService $runner): int
    {
        $summary = $runner->runDueTasks();
        $this->info(sprintf(
            'Processed: %d tasks (%d completed, %d failed), %d YouTube uploads.',
            $summary['tasks_processed'],
            $summary['tasks_completed'],
            $summary['tasks_failed'],
            $summary['youtube_processed']
        ));

        return self::SUCCESS;
    }
}
