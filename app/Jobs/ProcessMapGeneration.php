<?php

namespace App\Jobs;

use App\Enums\MapGenerationStatus;
use App\Models\MapGeneration;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class ProcessMapGeneration implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1200;
    public int $tries = 3;

    public function __construct(
        public MapGeneration $mapGeneration,
    ) {}

    public function handle(): void
    {
        $this->mapGeneration->update([
            'status' => MapGenerationStatus::Processing,
            'started_at' => now(),
        ]);

        $pythonPath = config('champi.python_path', '/opt/geo-venv/bin/python3');
        $scriptsPath = config('champi.scripts_path');
        $outputDir = Storage::disk('public')->path("maps/{$this->mapGeneration->id}");

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $command = [
            $pythonPath,
            "{$scriptsPath}/generate_map.py",
            '--species', $this->mapGeneration->species->value,
            '--boundaries', $this->mapGeneration->boundariesFile->fullPath(),
            '--forest', $this->mapGeneration->forestFile->fullPath(),
            '--geology', $this->mapGeneration->geologyFile->fullPath(),
            '--output-dir', $outputDir,
            '--color', $this->mapGeneration->species->color(),
        ];

        if ($this->mapGeneration->altitudeFile) {
            $command[] = '--altitude';
            $command[] = $this->mapGeneration->altitudeFile->fullPath();
        }

        Log::info('ProcessMapGeneration: starting', [
            'id' => $this->mapGeneration->id,
            'command' => implode(' ', $command),
        ]);

        $process = new Process($command);
        $process->setTimeout(1100);
        $process->setWorkingDirectory($scriptsPath);

        $output = '';
        $process->run(function ($type, $buffer) use (&$output) {
            $output .= $buffer;
        });

        $this->mapGeneration->update([
            'processing_log' => $output,
        ]);

        if ($process->isSuccessful()) {
            $mapId = $this->mapGeneration->id;
            $this->mapGeneration->update([
                'status' => MapGenerationStatus::Completed,
                'html_map_path' => "maps/{$mapId}/carte.html",
                'png_map_path' => "maps/{$mapId}/carte.png",
                'completed_at' => now(),
            ]);

            Log::info('ProcessMapGeneration: completed', ['id' => $mapId]);
        } else {
            $this->mapGeneration->update([
                'status' => MapGenerationStatus::Failed,
                'error_message' => $process->getErrorOutput() ?: 'Le processus a échoué sans message d\'erreur.',
                'completed_at' => now(),
            ]);

            Log::error('ProcessMapGeneration: failed', [
                'id' => $this->mapGeneration->id,
                'exit_code' => $process->getExitCode(),
                'error' => $process->getErrorOutput(),
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->mapGeneration->update([
            'status' => MapGenerationStatus::Failed,
            'error_message' => $exception->getMessage(),
            'completed_at' => now(),
        ]);
    }
}
