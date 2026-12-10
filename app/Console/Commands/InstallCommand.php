<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;

class InstallCommand extends Command
{
    protected $signature = 'app:install
        {--examples : Install example component pages}
        {--no-examples : Do not install example component pages}
        {--redis : Configure Redis}
        {--no-redis : Do not configure Redis}
        {--redis-usage= : Comma-separated Redis usage: cache,queue,sessions}
        {--migrate : Run database migrations}
        {--no-migrate : Do not run database migrations}
        {--force : Overwrite existing example files and Redis configuration}';

    protected $description = 'Install optional starter kit features';

    /**
     * @var array<int, string>
     */
    private const REDIS_USAGES = ['cache', 'queue', 'sessions'];

    private bool $interactive = false;

    private bool $redisRestartRequired = false;

    public function handle(): int
    {
        $this->interactive = $this->input->isInteractive();

        if ($this->interactive && defined('STDIN')) {
            $this->interactive = @stream_isatty(STDIN);
        }

        if (! $this->interactive && $this->input->isInteractive()) {
            $this->components->warn('Non-interactive input detected; using defaults. Pass flags to override.');
        }

        foreach ([['examples', 'no-examples'], ['redis', 'no-redis'], ['migrate', 'no-migrate']] as [$positive, $negative]) {
            if ((bool) $this->option($positive) && (bool) $this->option($negative)) {
                $this->components->error("Options --{$positive} and --{$negative} cannot be used together.");

                return self::INVALID;
            }
        }

        $usageOption = $this->option('redis-usage');
        $usage = $this->parseRedisUsage(is_string($usageOption) ? $usageOption : null);

        if ($usage === false) {
            return self::INVALID;
        }

        $examples = $this->booleanOption('examples', 'no-examples');
        $redis = $this->booleanOption('redis', 'no-redis');
        $migrate = $this->booleanOption('migrate', 'no-migrate');

        if ($usage !== []) {
            if ($redis === false) {
                $this->components->error('Option --redis-usage cannot be combined with --no-redis.');

                return self::INVALID;
            }

            $redis = true;
        }

        $force = (bool) $this->option('force');

        $examples = $this->resolveExamples($examples, $force);
        $redisUsage = $this->resolveRedis($redis, $usage, $force);
        $migrate = $this->resolveMigrations($migrate);

        try {
            if ($examples) {
                $this->installExamples();
                $this->components->info('Example pages installed.');
            } else {
                $this->components->info('Example pages: skipped.');
            }

            if ($redisUsage !== null) {
                $this->configureRedis($redisUsage);
                $this->components->info('Redis configured for: ' . implode(', ', $redisUsage) . '.');
            } else {
                $this->components->info('Redis: skipped.');
            }

            if ($migrate) {
                if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
                    throw new RuntimeException('Database migrations failed.');
                }

                $this->components->info('Database migrations completed.');
            } else {
                $this->components->info('Database migrations: skipped.');
            }
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->callSilently('config:clear');

        $this->printSummary($examples, $redisUsage, $migrate);

        return self::SUCCESS;
    }

    private function booleanOption(string $positive, string $negative): ?bool
    {
        if ((bool) $this->option($positive)) {
            return true;
        }

        if ((bool) $this->option($negative)) {
            return false;
        }

        return null;
    }

    /**
     * @return array<int, string>|false
     */
    private function parseRedisUsage(?string $value): array|false
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        $usages = array_values(array_unique(array_filter(
            array_map(static fn (string $item): string => trim($item), explode(',', $value)),
            static fn (string $item): bool => $item !== '',
        )));

        $invalid = array_diff($usages, self::REDIS_USAGES);

        if ($invalid !== []) {
            $this->components->error(
                'Unknown Redis usage: ' . implode(', ', $invalid) . '. Allowed: ' . implode(', ', self::REDIS_USAGES) . '.',
            );

            return false;
        }

        return $usages;
    }

    private function resolveExamples(?bool $examples, bool $force): bool
    {
        if ($examples === null) {
            if (! $this->interactive) {
                return false;
            }

            $question = $this->examplesInstalled()
                ? 'Example pages are already installed. Reinstall them?'
                : 'Install example component pages?';

            return confirm($question, default: false);
        }

        if (! $examples) {
            return false;
        }

        if ($this->examplesInstalled() && ! $force) {
            if ($this->interactive) {
                return confirm('Example pages are already installed. Overwrite them?', default: false);
            }

            $this->components->warn('Example pages are already installed; skipping. Use --force to overwrite.');

            return false;
        }

        return true;
    }

    /**
     * @param array<int, string> $usage
     * @return array<int, string>|null
     */
    private function resolveRedis(?bool $redis, array $usage, bool $force): ?array
    {
        if ($redis === false) {
            return null;
        }

        if ($redis === null) {
            if (! $this->interactive) {
                return null;
            }

            $question = $this->redisConfigured()
                ? 'Redis is already configured. Reconfigure it?'
                : 'Configure Redis?';

            if (! confirm($question, default: false)) {
                return null;
            }
        }

        if ($this->redisConfigured() && ! $force && $redis === true && $this->interactive && $usage === []) {
            if (! confirm('Redis is already configured. Overwrite the existing settings?', default: false)) {
                return null;
            }
        }

        if ($usage === []) {
            if (! $this->interactive) {
                return ['cache', 'queue'];
            }

            $selected = multiselect(
                label: 'Which Redis features should be enabled?',
                options: [
                    'cache' => 'Cache',
                    'queue' => 'Queue',
                    'sessions' => 'Sessions',
                ],
                default: ['cache', 'queue'],
                required: true,
            );

            $usage = array_values(array_map(
                static fn (string|int $value): string => (string) $value,
                $selected,
            ));
        }

        return $usage;
    }

    private function resolveMigrations(?bool $migrate): bool
    {
        if ($migrate !== null) {
            return $migrate;
        }

        return $this->interactive
            ? confirm('Run database migrations?', default: true)
            : true;
    }

    private function examplesInstalled(): bool
    {
        return File::exists(base_path('routes/examples.php'))
            || File::isDirectory(resource_path('js/pages/examples'))
            || File::exists(base_path('tests/Feature/ExamplePagesTest.php'));
    }

    private function installExamples(): void
    {
        $source = base_path('stubs/examples');

        if (! File::isDirectory($source)) {
            throw new RuntimeException('Example stubs are missing at stubs/examples.');
        }

        if (! File::copyDirectory($source . '/pages', resource_path('js/pages/examples'))) {
            throw new RuntimeException('Unable to copy example pages.');
        }

        if (! File::copy($source . '/routes.php', base_path('routes/examples.php'))) {
            throw new RuntimeException('Unable to copy example routes.');
        }

        File::ensureDirectoryExists(base_path('tests/Feature'));

        if (! File::copy($source . '/tests/ExamplePagesTest.php', base_path('tests/Feature/ExamplePagesTest.php'))) {
            throw new RuntimeException('Unable to copy example tests.');
        }

        $this->setEnv('STARTER_KIT_EXAMPLES', 'true');
    }

    private function installRedisDependency(): void
    {
        $manifest = json_decode(File::get(base_path('composer.json')), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($manifest)) {
            throw new RuntimeException('Invalid composer.json.');
        }

        $require = $manifest['require'] ?? [];

        if (is_array($require) && isset($require['predis/predis'])) {
            return;
        }

        $this->components->info('Installing predis/predis.');

        $result = Process::path(base_path())
            ->timeout(300)
            ->run(['composer', 'require', 'predis/predis:^3.0', '--no-interaction', '--no-scripts']);

        if ($result->failed()) {
            $details = trim($result->errorOutput() . PHP_EOL . $result->output());

            throw new RuntimeException(
                'Unable to install predis/predis. Run "composer require predis/predis:^3.0" manually.'
                . ($details !== '' ? PHP_EOL . $details : ''),
            );
        }
    }

    /**
     * @param array<int, string> $usage
     */
    private function configureRedis(array $usage): void
    {
        $this->installRedisDependency();

        $this->setEnv('STARTER_KIT_REDIS', 'true');
        $this->setEnv('REDIS_CLIENT', 'predis');
        $this->setEnv('REDIS_HOST', $this->isDdev() ? 'redis' : '127.0.0.1');
        $this->setEnv('REDIS_PASSWORD', 'null');
        $this->setEnv('REDIS_PORT', '6379');
        $this->setEnv('REDIS_DB', '0');
        $this->setEnv('REDIS_CACHE_DB', '1');

        if (in_array('cache', $usage, true)) {
            $this->setEnv('CACHE_STORE', 'redis');
        }

        if (in_array('queue', $usage, true)) {
            $this->setEnv('QUEUE_CONNECTION', 'redis');
        }

        if (in_array('sessions', $usage, true)) {
            $this->setEnv('SESSION_DRIVER', 'redis');
        }

        if (! $this->isDdev()) {
            $this->components->warn('Redis is not managed by DDEV. Ensure it is running at 127.0.0.1:6379.');

            return;
        }

        $source = base_path('stubs/ddev/docker-compose.redis.yaml');

        if (! File::exists($source)) {
            throw new RuntimeException('Redis compose stub is missing at stubs/ddev/docker-compose.redis.yaml.');
        }

        if (! File::copy($source, base_path('.ddev/docker-compose.redis.yaml'))) {
            throw new RuntimeException('Unable to copy the Redis compose file.');
        }

        $this->redisRestartRequired = true;
    }

    private function redisConfigured(): bool
    {
        return $this->envValue('STARTER_KIT_REDIS') === 'true'
            || $this->envValue('CACHE_STORE') === 'redis'
            || $this->envValue('QUEUE_CONNECTION') === 'redis'
            || $this->envValue('SESSION_DRIVER') === 'redis';
    }

    private function isDdev(): bool
    {
        return getenv('IS_DDEV_PROJECT') === 'true' || getenv('DDEV_PROJECT') !== false;
    }

    private function setEnv(string $key, string $value): void
    {
        $path = base_path('.env');

        if (! File::exists($path) && ! File::copy(base_path('.env.example'), $path)) {
            throw new RuntimeException('Unable to create .env from .env.example.');
        }

        $content = File::get($path);
        $line = $key . '=' . $this->quoteEnvValue($value);
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

        $updated = preg_match($pattern, $content) === 1
            ? preg_replace($pattern, $line, $content)
            : rtrim($content) . PHP_EOL . $line . PHP_EOL;

        if ($updated === null) {
            throw new RuntimeException("Unable to update {$key} in .env.");
        }

        if (File::put($path, $updated) === false) {
            throw new RuntimeException('Unable to write .env.');
        }
    }

    private function envValue(string $key): ?string
    {
        $path = base_path('.env');

        if (! File::exists($path)) {
            return null;
        }

        $content = File::get($path);
        $pattern = '/^' . preg_quote($key, '/') . '=(.*)$/m';

        if (preg_match($pattern, $content, $matches) !== 1) {
            return null;
        }

        return trim($matches[1], " \t\n\r\0\x0B\"'");
    }

    private function quoteEnvValue(string $value): string
    {
        if ($value === '') {
            return '""';
        }

        if (preg_match('/[\s#"\']/', $value) === 1) {
            return '"' . addcslashes($value, "\\\"") . '"';
        }

        return $value;
    }

    /**
     * @param array<int, string>|null $redisUsage
     */
    private function printSummary(bool $examples, ?array $redisUsage, bool $migrate): void
    {
        $this->newLine();
        $this->components->info('Starter kit installation complete.');
        $this->line('  Examples: ' . ($examples ? 'installed' : 'skipped'));
        $this->line('  Redis: ' . ($redisUsage !== null ? implode(', ', $redisUsage) : 'skipped'));
        $this->line('  Migrations: ' . ($migrate ? 'completed' : 'skipped'));

        if ($redisUsage !== null && in_array('sessions', $redisUsage, true)) {
            $this->newLine();
            $this->components->warn('Session driver changed to Redis; existing sessions will be invalidated.');
        }

        if ($this->redisRestartRequired) {
            $this->newLine();
            $this->components->warn('Run "ddev restart" to start Redis and apply the new environment settings.');
        }

        $this->newLine();
        $this->line('Next steps:');
        $this->line($this->isDdev() ? '  ddev npm install' : '  npm install');

        if ($this->isDdev()) {
            $this->line('  Vite starts automatically as a DDEV daemon.');
        } else {
            $this->line('  npm run dev');
        }

        if ($examples) {
            $this->line('  Open /examples after logging in.');
        }
    }
}
