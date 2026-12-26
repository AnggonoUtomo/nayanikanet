<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use Symfony\Component\Process\Process;

trait RunsRouterProcess
{
    /** Jalur proses tetap berasal dari konfigurasi host; rahasia hanya melalui stdin. */
    protected function process(array $command, #[\SensitiveParameter] array $input): array
    {
        abort_unless(count($command) > 0 && count($command) <= 30 && is_string($command[0]) && is_file($command[0]), 409);
        foreach ($command as $argument) {
            abort_unless(is_string($argument) && ! preg_match('/[\x00-\x1f]/', $argument), 409);
        }
        $process = new Process($command, base_path(), null, json_encode($input, JSON_THROW_ON_ERROR), 40);
        $process->setOptions(['create_new_console' => false]);
        $bytes = 0;
        $process->run(function ($type, $buffer) use (&$bytes) {
            $bytes += strlen($buffer);
            if ($bytes > 1048576) {
                throw new \RuntimeException('Hasil pembacaan melebihi batas aman.');
            }
        });
        abort_unless(in_array($process->getExitCode(), [0, 1, 2], true) && $process->getErrorOutput() === '', 409);

        return json_decode($process->getOutput(), true, 20, JSON_THROW_ON_ERROR);
    }
}
