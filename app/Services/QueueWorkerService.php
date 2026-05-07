<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;
use Throwable;

class QueueWorkerService
{
    private const WINDOWS_POWERSHELL = 'C:\\WINDOWS\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';

    private const WORKER_ARGS = 'queue:work --queue=campaigns --sleep=3 --timeout=180 --tries=1';

    public function ensureRunning(): bool
    {
        if ($this->isRunning()) {
            return true;
        }

        return $this->start();
    }

    public function isRunning(): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        return Cache::remember('campaign-queue-worker-running', now()->addSeconds(5), function (): bool {
            return $this->detectRunning();
        });
    }

    protected function detectRunning(): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        $output = $this->inspectProcesses();

        if ($output === null) {
            return false;
        }

        $normalized = strtolower($output);

        return str_contains($normalized, 'artisan')
            && str_contains($normalized, 'queue:work')
            && (
                str_contains($normalized, '--queue=campaigns')
                || str_contains($normalized, '--queue campaigns')
                || str_contains($normalized, '--queue="campaigns"')
                || str_contains($normalized, "--queue='campaigns'")
            );
    }

    public function manualCommand(): string
    {
        return 'php artisan '.self::WORKER_ARGS;
    }

    private function start(): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        try {
            if (PHP_OS_FAMILY === 'Windows') {
                @pclose(@popen($this->startCommand(), 'r'));
            } else {
                $process = Process::fromShellCommandline($this->startCommand(), base_path());
                $process->setTimeout(8);
                $process->disableOutput();
                $process->run();
            }

            Cache::forget('campaign-queue-worker-running');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        usleep(1500000);

        return $this->isRunning();
    }

    private function inspectProcesses(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $powerShell = self::WINDOWS_POWERSHELL;
            $command = "\"{$powerShell}\" -NoProfile -Command \"(Get-CimInstance Win32_Process | Where-Object { \$_.Name -eq 'php.exe' } | Select-Object -ExpandProperty CommandLine) -join [Environment]::NewLine\"";
        } else {
            $command = 'ps -eo command';
        }

        try {
            $process = Process::fromShellCommandline($command, base_path());
            $process->setTimeout(10);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            return $process->getOutput();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function startCommand(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return sprintf(
                'cmd /c start "" /B "%s" "%s" %s',
                PHP_BINARY,
                base_path('artisan'),
                self::WORKER_ARGS
            );
        }

        return sprintf(
            'sh -c %s',
            escapeshellarg(sprintf('nohup %s %s %s >/dev/null 2>&1 &', escapeshellarg(PHP_BINARY), escapeshellarg(base_path('artisan')), self::WORKER_ARGS))
        );
    }
}
