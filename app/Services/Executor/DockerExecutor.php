<?php

namespace App\Services\Executor;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

final class DockerExecutor implements CodeExecutor
{
    public function execute(string $code): ExecutionResult
    {
        $name = 'php-sandbox-'.bin2hex(random_bytes(12));
        $output = [Process::OUT => '', Process::ERR => ''];
        $maxOutput = (int) config('executor.max_output');
        $timeout = (int) config('executor.timeout');
        $run = null;
        $creationAttempted = false;

        try {
            if (!preg_match('/\A<\?(?:php(?=\s|\z)|=)/i', ltrim($code))) {
                $code = "<?php\n".$code;
            }

            $create = $this->docker([
                'create', '--pull=never', '--interactive', '--name', $name,
                '--network=none', '--read-only', '--cap-drop=ALL',
                '--security-opt=no-new-privileges', '--user=65534:65534',
                '--pids-limit=32', '--log-driver=none',
                '--memory='.config('executor.memory'),
                '--memory-swap='.config('executor.memory'),
                '--cpus='.config('executor.cpu'),
                '--tmpfs', '/sandbox:rw,noexec,nosuid,nodev,size=128k,uid=65534,gid=65534,mode=0700',
                config('executor.image'),
                'timeout', '--kill-after=1s', ($timeout + 2).'s',
                'sh', '-c', 'umask 077; cat > /sandbox/main.php && exec "$@"', 'sandbox',
                'php', '-n', '-d', 'display_errors=stderr', '-d', 'log_errors=0',
                '-d', 'open_basedir=/sandbox',
                '-d', 'disable_functions=exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec',
                '/sandbox/main.php',
            ]);
            $creationAttempted = true;
            $create->mustRun();

            $run = $this->docker(['start', '--attach', '--interactive', $name], $timeout);
            $run->setInput($code);
            $started = hrtime(true);
            $timedOut = false;
            try {
                $run->run(static function (string $type, string $chunk) use (&$output, $maxOutput, $run): void {
                    $remaining = $maxOutput - strlen($output[$type]);
                    $output[$type] .= substr($chunk, 0, $remaining);
                    if ($type === Process::OUT) {
                        $run->clearOutput();
                    } else {
                        $run->clearErrorOutput();
                    }
                });
            } catch (ProcessTimedOutException) {
                $timedOut = true;
            }
            $duration = (int) round((hrtime(true) - $started) / 1_000_000);

            if ($timedOut) {
                $exitCode = 124;
            } else {
                $inspect = $this->docker(['inspect', '--format', '{{json .State}}', $name]);
                $inspect->mustRun();
                $state = json_decode($inspect->getOutput(), true, flags: JSON_THROW_ON_ERROR);
                if ($state['Status'] !== 'exited' || $state['Error'] !== '') {
                    throw new ExecutorException('Docker did not start the sandbox.');
                }
                $exitCode = $state['ExitCode'];
            }

            return new ExecutionResult(
                mb_strcut(mb_scrub($output[Process::OUT], 'UTF-8'), 0, $maxOutput, 'UTF-8'),
                mb_strcut(mb_scrub($output[Process::ERR], 'UTF-8'), 0, $maxOutput, 'UTF-8'),
                $exitCode,
                $duration,
                $timedOut,
            );
        } catch (Throwable $error) {
            throw $error instanceof ExecutorException
                ? $error
                : new ExecutorException('Docker execution failed.', previous: $error);
        } finally {
            try {
                if ($creationAttempted) {
                    $this->docker(['rm', '--force', $name], 4)->run();
                }
            } catch (Throwable) {
                // The in-container deadline still applies if the daemon is unavailable.
            }
        }
    }

    private function docker(array $arguments, int $timeout = 8): Process
    {
        return new Process(['docker', ...$arguments], timeout: $timeout);
    }
}
