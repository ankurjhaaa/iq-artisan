<?php

namespace Tymiqly\IqArtisan\Services;

use Illuminate\Support\Facades\Artisan;
use InvalidArgumentException;
use ReflectionProperty;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\StringInput;
use Tymiqly\IqArtisan\Support\DefaultCommands;

class CommandPolicy
{
    private const GLOBAL_REJECTED_OPTIONS = [
        'env',
        'ansi',
        'no-ansi',
        'quiet',
        'verbose',
        'version',
        'help',
        'no-interaction',
    ];

    /**
     * Return all blocked command names (permanent defaults + config).
     *
     * @return list<string>
     */
    public function blockedCommands(): array
    {
        $configured = config('iq-artisan.blocked_commands', []);
        $configuredList = is_array($configured) ? array_filter($configured, 'is_string') : [];

        return array_values(array_unique([
            ...DefaultCommands::blocked(),
            ...$configuredList,
        ]));
    }

    /**
     * Return explicitly allowed canonical command names that are registered and not blocked.
     *
     * @return list<string>
     */
    public function allowedCommands(): array
    {
        $configured = config('iq-artisan.allowed_commands', []);
        $allowed = is_array($configured) ? array_filter($configured, 'is_string') : [];
        $blocked = $this->blockedCommands();
        $registered = Artisan::all();

        $result = [];

        foreach ($allowed as $name) {
            if (! in_array($name, $blocked, true) && isset($registered[$name])) {
                $result[] = $name;
            }
        }

        return array_values(array_unique($result));
    }

    /**
     * Return quick commands filtered to only authorized, valid commands.
     *
     * @return list<string>
     */
    public function authorizedQuickCommands(): array
    {
        $configured = config('iq-artisan.quick_commands', []);
        if (! is_array($configured)) {
            return [];
        }

        $valid = [];

        foreach ($configured as $raw) {
            if (! is_string($raw) || trim($raw) === '') {
                continue;
            }

            try {
                $this->authorize($raw);
                $valid[] = trim($raw);
            } catch (InvalidArgumentException) {
                // Hide blocked, unavailable, or policy-failing quick commands.
            }
        }

        return $valid;
    }

    public function requiresConfirmation(string $canonicalCommand): bool
    {
        $list = config('iq-artisan.confirmation_commands', []);

        return is_array($list) && in_array($canonicalCommand, $list, true);
    }

    /**
     * Parse, resolve, and authorize a raw Artisan command string.
     *
     * @return array{
     *     canonical: string,
     *     normalized: string,
     *     parameters: array<string, mixed>,
     *     requires_confirmation: bool,
     * }
     *
     * @throws InvalidArgumentException
     */
    public function authorize(string $rawInput): array
    {
        $trimmed = trim($rawInput);

        if ($trimmed === '') {
            throw new InvalidArgumentException('Command cannot be empty.');
        }

        $maxLength = max(1, (int) config('iq-artisan.execution.max_command_length', 1000));
        if (mb_strlen($trimmed) > $maxLength) {
            throw new InvalidArgumentException('Command exceeds maximum allowed length.');
        }

        $this->rejectUnsafeSyntax($trimmed);

        $tokens = $this->tokenize($trimmed);
        if ($tokens === []) {
            throw new InvalidArgumentException('Command cannot be empty.');
        }

        $commandToken = array_shift($tokens);
        if (str_starts_with($commandToken, '-')) {
            throw new InvalidArgumentException('Invalid command name.');
        }

        $command = $this->resolveCommand($commandToken);
        $canonical = (string) $command->getName();

        if (in_array($canonical, $this->blockedCommands(), true)) {
            throw new InvalidArgumentException("Command [{$canonical}] is permanently blocked.");
        }

        $allowed = config('iq-artisan.allowed_commands', []);
        if (! is_array($allowed) || ! in_array($canonical, $allowed, true)) {
            throw new InvalidArgumentException("Command [{$canonical}] is not in the allowlist.");
        }

        $this->rejectGlobalOptions($tokens);

        $boundInput = $this->bindCommandInput($tokens, $command);
        $parameters = $this->validateAndExtractParameters($canonical, $command, $boundInput);

        return [
            'canonical' => $canonical,
            'normalized' => $this->buildNormalizedSignature($canonical, $parameters),
            'parameters' => $parameters,
            'requires_confirmation' => $this->requiresConfirmation($canonical),
        ];
    }

    private function rejectUnsafeSyntax(string $input): void
    {
        if (preg_match('/[\r\n\0]/', $input)) {
            throw new InvalidArgumentException('Multiline commands and null bytes are not allowed.');
        }

        // Reject shell chaining, redirection, and subshell operators outside quotes.
        $inSingle = false;
        $inDouble = false;
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            $char = $input[$i];
            $prev = $i > 0 ? $input[$i - 1] : '';

            if ($char === "'" && ! $inDouble && $prev !== '\\') {
                $inSingle = ! $inSingle;
                continue;
            }

            if ($char === '"' && ! $inSingle && $prev !== '\\') {
                $inDouble = ! $inDouble;
                continue;
            }

            if ($inSingle || $inDouble) {
                continue;
            }

            if (in_array($char, [';', '|', '&', '`', '>', '<'], true)) {
                throw new InvalidArgumentException('Shell operators are not allowed.');
            }

            if ($char === '$' && ($i + 1 < $length) && $input[$i + 1] === '(') {
                throw new InvalidArgumentException('Subshell expressions are not allowed.');
            }
        }
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $input): array
    {
        try {
            $stringInput = new StringInput($input);
            $prop = new ReflectionProperty(ArgvInput::class, 'tokens');
            $tokens = $prop->getValue($stringInput);

            if (! is_array($tokens)) {
                throw new InvalidArgumentException('Unable to parse command tokens.');
            }

            return array_values(array_map('strval', $tokens));
        } catch (ConsoleException $e) {
            throw new InvalidArgumentException('Invalid command syntax: '.$e->getMessage());
        }
    }

    private function resolveCommand(string $name): Command
    {
        $registered = Artisan::all();

        if (isset($registered[$name])) {
            return $registered[$name];
        }

        $aliasMatches = [];
        foreach ($registered as $command) {
            if (in_array($name, $command->getAliases(), true)) {
                $aliasMatches[$command->getName()] = $command;
            }
        }

        if (count($aliasMatches) === 1) {
            return reset($aliasMatches);
        }

        // Check prefix abbreviations so abbreviated blocked commands are caught accurately.
        $prefixMatches = [];
        foreach ($registered as $registeredName => $command) {
            if (str_starts_with($registeredName, $name)) {
                $prefixMatches[$command->getName()] = $command;
            }
        }

        if (count($prefixMatches) === 1) {
            return reset($prefixMatches);
        }

        if (count($prefixMatches) > 1 || count($aliasMatches) > 1) {
            throw new InvalidArgumentException("Command [{$name}] is ambiguous.");
        }

        throw new InvalidArgumentException("Command [{$name}] is not registered.");
    }

    /**
     * @param  list<string>  $tokens
     */
    private function rejectGlobalOptions(array $tokens): void
    {
        foreach ($tokens as $token) {
            if ($token === '--') {
                break;
            }

            if (str_starts_with($token, '--')) {
                $optName = ltrim(explode('=', $token, 2)[0], '-');
                if (in_array($optName, self::GLOBAL_REJECTED_OPTIONS, true)) {
                    throw new InvalidArgumentException("Option [--{$optName}] is not permitted.");
                }
            } elseif (str_starts_with($token, '-') && $token !== '-') {
                $short = substr($token, 1, 1);
                if (in_array($short, ['q', 'v', 'V', 'h', 'n'], true)) {
                    throw new InvalidArgumentException("Option [-{$short}] is not permitted.");
                }
            }
        }
    }

    /**
     * @param  list<string>  $tokens
     */
    private function bindCommandInput(array $tokens, Command $command): StringInput
    {
        $escaped = array_map(static function (string $token): string {
            if ($token === '' || preg_match('/[\s"\'\\\\]/', $token)) {
                return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $token).'"';
            }

            return $token;
        }, $tokens);

        $definition = clone $command->getDefinition();
        if ($definition->hasArgument('command')) {
            $args = $definition->getArguments();
            unset($args['command']);
            $definition->setArguments($args);
        }

        $input = new StringInput(implode(' ', $escaped));

        try {
            $input->bind($definition);
            $input->validate();
        } catch (ConsoleException $e) {
            throw new InvalidArgumentException('Invalid command arguments or options: '.$e->getMessage());
        }

        return $input;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAndExtractParameters(string $canonical, Command $command, StringInput $input): array
    {
        $policy = config("iq-artisan.command_policies.{$canonical}", [
            'allow_arguments' => false,
            'allowed_options' => [],
        ]);

        if (! is_array($policy)) {
            $policy = ['allow_arguments' => false, 'allowed_options' => []];
        }

        $allowArguments = (bool) ($policy['allow_arguments'] ?? false);
        $maxArguments = (int) ($policy['max_arguments'] ?? 0);
        $allowedOptions = is_array($policy['allowed_options'] ?? null) ? $policy['allowed_options'] : [];

        $definition = $command->getDefinition();
        $parameters = [];
        $providedArgCount = 0;

        foreach ($input->getArguments() as $argName => $value) {
            if ($argName === 'command') {
                continue;
            }

            $default = $definition->hasArgument($argName) ? $definition->getArgument($argName)->getDefault() : null;
            if ($value === $default || $value === null || $value === []) {
                continue;
            }

            if (! $allowArguments) {
                throw new InvalidArgumentException("Arguments are not allowed for [{$canonical}].");
            }

            $providedArgCount++;
            if ($maxArguments > 0 && $providedArgCount > $maxArguments) {
                throw new InvalidArgumentException("Too many arguments for [{$canonical}].");
            }

            if ($canonical === 'help' && $argName === 'command_name') {
                $targetCommand = $this->resolveCommand((string) $value);
                $targetCanonical = (string) $targetCommand->getName();
                if (in_array($targetCanonical, $this->blockedCommands(), true)
                    || ! in_array($targetCanonical, $this->allowedCommands(), true)) {
                    throw new InvalidArgumentException("Help for [{$targetCanonical}] is not permitted.");
                }
                $value = $targetCanonical;
            }

            $parameters[$argName] = $value;
        }

        foreach ($input->getOptions() as $optName => $value) {
            $default = $definition->hasOption($optName) ? $definition->getOption($optName)->getDefault() : null;
            if ($value === $default) {
                continue;
            }

            if (! in_array($optName, $allowedOptions, true)) {
                throw new InvalidArgumentException("Option [--{$optName}] is not allowed for [{$canonical}].");
            }

            if ($canonical === 'about' && $optName === 'only' && is_string($value)) {
                $allowedSections = ['environment', 'cache', 'drivers'];
                foreach (explode(',', $value) as $section) {
                    if (! in_array(trim($section), $allowedSections, true)) {
                        throw new InvalidArgumentException('Requested about section is not permitted.');
                    }
                }
            }

            $parameters['--'.$optName] = $value;
        }

        return $parameters;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function buildNormalizedSignature(string $canonical, array $parameters): string
    {
        ksort($parameters);

        return $canonical.' '.json_encode($parameters, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
