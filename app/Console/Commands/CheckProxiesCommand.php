<?php

namespace App\Console\Commands;

use App\Jobs\CheckProxyChunkJob;
use App\Lock\ProxyCheckLock;
use App\Models\Proxy;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;

#[Signature('proxies:check {--wait : Wait for all checks done and show progress}')]
#[Description('Check proxy availability')]
class CheckProxiesCommand extends Command
{
    private const CHUNK_SIZE = 1000;

    private const WAIT_TIMEOUT_SECONDS = 900;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $lock = ProxyCheckLock::acquire();

        if (! $lock->get()) {
            $this->info('Previous proxy check is still running, skipping.');

            return self::SUCCESS;
        }

        try {
            $query = Proxy::query();
            $total = (clone $query)->count();

            if ($total === 0) {
                $lock->release();
                $this->info('No proxies to check.');

                return self::SUCCESS;
            }

            $jobs = [];

            $query->select('id')->chunkById(self::CHUNK_SIZE, function ($proxies) use (&$jobs): void {
                $jobs[] = new CheckProxyChunkJob(
                    fromId: $proxies->first()->id,
                    toId: $proxies->last()->id,
                );
            });

            if ($jobs === []) {
                $lock->release();
                $this->info('No proxies to check.');

                return self::SUCCESS;
            }

            $batch = Bus::batch($jobs)
                ->name('Check proxies')
                ->finally([ProxyCheckLock::class, 'release'])
                ->dispatch();

            if (!$this->option('wait')) {
                $this->info("Dispatched {$total} proxy checks in {$batch->totalJobs} chunks.");

                $lock->release();
                return self::SUCCESS;
            }

            $bar = $this->output->createProgressBar($batch->totalJobs);
            $bar->start();

            $done = 0;
            $deadline = time() + self::WAIT_TIMEOUT_SECONDS;

            while (!$batch->finished()) {
                $batch = Bus::findBatch($batch->id);

                if (!$batch) {
                    $this->error('Batch not found.');

                    $lock->release();
                    return self::FAILURE;
                }

                $processed = $batch->processedJobs();
                $bar->advance($processed - $done);
                $done = $processed;

                if (time() >= $deadline) {
                    $bar->clear();
                    $this->error('Timed out waiting for proxy check batch.');

                    $lock->release();
                    return self::FAILURE;
                }

                usleep(500_000);
            }

            $bar->finish();
            $this->newLine();

            if ($batch->hasFailures()) {
                $this->error("Checked {$batch->processedJobs()} proxies, {$batch->failedJobs} failed.");

                $lock->release();
                return self::FAILURE;
            }

            $this->info("Checked {$total} proxies in {$batch->processedJobs()} chunks.");

            $lock->release();
            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
