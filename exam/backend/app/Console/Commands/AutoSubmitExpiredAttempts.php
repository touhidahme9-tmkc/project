<?php

namespace App\Console\Commands;

use App\Models\ExamAttempt;
use App\Services\ExamEngineService;
use Illuminate\Console\Command;

class AutoSubmitExpiredAttempts extends Command
{
    protected $signature = 'exams:auto-submit-expired';
    protected $description = 'Automatically submit expired in-progress examination attempts';

    public function handle(ExamEngineService $engine): int
    {
        $expired = ExamAttempt::where('status', 'in_progress')
            ->where('expires_at', '<=', now()->subSeconds(15))
            ->get();

        foreach ($expired as $attempt) {
            $engine->submitAttempt($attempt, null, 'auto_submitted');
        }

        $this->info("Auto-submitted {$expired->count()} expired attempts.");
        return self::SUCCESS;
    }
}
