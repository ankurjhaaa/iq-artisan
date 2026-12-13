<?php

namespace Tymiqly\IqArtisan\Services;

use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

class CommandExecutor
{
    public function __construct(
        private readonly CommandPolicy $policy,
        private readonly StorageManager $storage,
        private readonly AuditLogger $logger,
    ) {}

    /**
     * Check per-token and per-IP execution rate limits.
     *
     * @return array{allowed: bool, retry_after: int}
     */
    public function checkRateLimit(string $token, string $ip): array
    {
        $limit = max(1, (int) config('iq-artisan.execution.rate_limit', 15));

        $tokenCheck = $this->storage->hitRateLimit('exec:token:'.hash('sha256', $token), $limit, 60);
        if (! $tokenCheck['allowed']) {
            $this->logger->log('rate_limited', ['ip' => $ip, 'reason' => 'exec_token']);

            return ['allowed' => false, 'retry_after' => $tokenCheck['retry_after']];
        }

        $ipCheck = $this->storage->hitRateLimit('exec:ip:'.$ip, $limit, 60);
        if (! $ipCheck['allowed']) {
            $this->logger->log('rate_limited', ['ip' => $ip, 'reason' => 'exec_ip']);

            return ['allowed' => false, 'retry_after' => $ipCheck['retry_after']];
        }

        return ['allowed' => true, 'retry_after' => 0];
    }

    /**
     * Execute an authorized Artisan command synchronously and non-interactively.
     *
     * @return array{status_code: int, payload: array<string, mixed>}
     */
    public function execute(string $rawCommand, ?string $confirmationToken, string $ip): array
    {
        try {
            $authorized = $this->policy->authorize($rawCommand);
        } catch (\InvalidArgumentException $e) {
            $this->logger->log('policy_rejected', [
                'ip' => $ip,
                'reason' => $e->getMessage(),
            ]);

            return [
                'status_code' => 403,
                'payload' => [
                    'success' => false,
                    'code' => 'COMMAND_REJECTED',
                    'message' => $e->getMessage(),
                ],
            ];
        }

        $canonical = $authorized['canonical'];
        $signature = $authorized['normalized'];

        if ($authorized['requires_confirmation']) {
            if ($confirmationToken === null || $confirmationToken === '') {
                $token = $this->storage->createConfirmationToken($signature);

                return [
                    'status_code' => 409,
                    'payload' => [
                        'success' => false,
                        'code' => 'CONFIRMATION_REQUIRED',
                        'command' => trim($rawCommand),
                        'confirmation_token' => $token,
                        'message' => 'Confirmation is required before executing this command.',
                    ],
                ];
            }

            if (! $this->storage->consumeConfirmationToken($confirmationToken, $signature)) {
                return [
                    'status_code' => 409,
                    'payload' => [
                        'success' => false,
                        'code' => 'CONFIRMATION_INVALID',
                        'message' => 'Confirmation token is invalid or expired. Please confirm again.',
                    ],
                ];
            }
        }

        $preventConcurrent = (bool) config('iq-artisan.execution.prevent_concurrent_execution', true);
        $lockHandle = null;

        if ($preventConcurrent) {
            $lockHandle = $this->storage->acquireExecutionLock();
            if ($lockHandle === null) {
                return [
                    'status_code' => 409,
                    'payload' => [
                        'success' => false,
                        'code' => 'COMMAND_IN_PROGRESS',
                        'message' => 'Another Artisan command is currently executing. Please wait.',
                    ],
                ];
            }
        }

        $startNs = hrtime(true);

        try {
            $parameters = $authorized['parameters'];
            $parameters['--no-interaction'] = true;

            $buffer = new BufferedOutput(BufferedOutput::VERBOSITY_NORMAL, false);
            $exitCode = Artisan::call($canonical, $parameters, $buffer);
            $rawOutput = $buffer->fetch();

            if ($rawOutput === '') {
                $rawOutput = Artisan::output();
            }

            $durationMs = (int) round((hrtime(true) - $startNs) / 1_000_000);
            $processed = $this->processOutput($canonical, $rawOutput);

            $success = $exitCode === 0;

            $this->logger->log($success ? 'command_executed' : 'command_failed', [
                'ip' => $ip,
                'command' => $canonical,
                'status' => $success ? 'success' : 'failed',
                'exit_code' => $exitCode,
                'duration_ms' => $durationMs,
            ]);

            return [
                'status_code' => 200,
                'payload' => [
                    'success' => $success,
                    'command' => trim($rawCommand),
                    'output' => $processed['output'],
                    'exit_code' => $exitCode,
                    'duration_ms' => $durationMs,
                    'message' => $success ? 'Command executed successfully.' : 'Command execution failed.',
                    'truncated' => $processed['truncated'],
                ],
            ];
        } catch (\Throwable $e) {
            $durationMs = (int) round((hrtime(true) - $startNs) / 1_000_000);

            $this->logger->log('command_failed', [
                'ip' => $ip,
                'command' => $canonical,
                'status' => 'exception',
                'exit_code' => 1,
                'duration_ms' => $durationMs,
            ]);

            return [
                'status_code' => 200,
                'payload' => [
                    'success' => false,
                    'command' => trim($rawCommand),
                    'output' => $this->sanitizeText($e->getMessage()),
                    'exit_code' => 1,
                    'duration_ms' => $durationMs,
                    'message' => 'Command execution failed.',
                    'truncated' => false,
                ],
            ];
        } finally {
            if ($lockHandle !== null) {
                $this->storage->releaseExecutionLock($lockHandle);
            }
        }
    }

    /**
     * @return array{output: string, truncated: bool}
     */
    private function processOutput(string $canonical, string $rawOutput): array
    {
        $clean = $this->sanitizeText($rawOutput);

        if ($canonical === 'list') {
            $clean = $this->filterListOutput($clean);
        }

        $maxLength = max(1000, (int) config('iq-artisan.execution.max_output_length', 100000));
        $truncated = false;

        if (mb_strlen($clean) > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength);
            $truncated = true;
        }

        return [
            'output' => trim($clean),
            'truncated' => $truncated,
        ];
    }

    private function sanitizeText(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $converted = @mb_convert_encoding($text, 'UTF-8', 'UTF-8');
            $text = is_string($converted) ? $converted : '';
        }

        // Strip ANSI escape sequences.
        $text = (string) preg_replace('/\x1B\[[0-9;?]*[ -\/]*[@-~]/', '', $text);

        // Strip control characters except newline (\n) and tab (\t).
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        return str_replace("\r\n", "\n", $text);
    }

    private function filterListOutput(string $output): string
    {
        $blocked = $this->policy->blockedCommands();
        $allowed = $this->policy->allowedCommands();

        $lines = explode("\n", $output);
        $filtered = [];

        foreach ($lines as $line) {
            if (preg_match('/^\s{2}([a-zA-Z0-9:_-]+)\s/', $line, $matches)) {
                $cmd = $matches[1];
                if (in_array($cmd, $blocked, true) || ! in_array($cmd, $allowed, true)) {
                    continue;
                }
            }

            $filtered[] = $line;
        }

        return implode("\n", $filtered);
    }
}

