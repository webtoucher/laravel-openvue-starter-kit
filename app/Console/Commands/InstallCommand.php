<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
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
        {--font-subsets= : Comma-separated Inter subsets: latin,latin-ext,cyrillic,cyrillic-ext,greek,greek-ext,vietnamese}
        {--octane : Configure Laravel Octane with RoadRunner}
        {--no-octane : Do not configure Laravel Octane}
        {--broadcasting : Configure broadcasting with Laravel Reverb}
        {--no-broadcasting : Do not configure broadcasting}
        {--migrate : Run database migrations}
        {--no-migrate : Do not run database migrations}
        {--force : Overwrite existing example files, Redis, Octane, and broadcasting configuration}';

    protected $description = 'Install optional starter kit features';

    /**
     * @var array<int, string>
     */
    private const REDIS_USAGES = ['cache', 'queue', 'sessions'];

    /**
     * @var array<string, string>
     */
    private const FONT_SUBSETS = [
        'latin' => 'Latin',
        'latin-ext' => 'Latin Extended',
        'cyrillic' => 'Cyrillic',
        'cyrillic-ext' => 'Cyrillic Extended',
        'greek' => 'Greek',
        'greek-ext' => 'Greek Extended',
        'vietnamese' => 'Vietnamese',
    ];

    /**
     * @var array<string, string>
     */
    private const OCTANE_PACKAGES = [
        'laravel/octane' => '^2.28',
        'spiral/roadrunner-cli' => '^3.1',
        'spiral/roadrunner-http' => '^4.2',
    ];

    private const DDEV_OCTANE_COMMAND = "bash -c 'until [ -f .env ] && [ -f vendor/autoload.php ] && [ -f rr ] && [ -f node_modules/chokidar/package.json ]; do sleep 2; done; exec php artisan octane:start --server=roadrunner --host=127.0.0.1 --port=8000 --rpc-port=6001 --watch --poll'";

    /**
     * @var array<string, string>
     */
    private const REVERB_PACKAGES = [
        'laravel/reverb' => '^1.15',
    ];

    /**
     * @var array<string, string>
     */
    private const BROADCASTING_NODE_PACKAGES = [
        'laravel-echo' => '^2.6.3',
        'pusher-js' => '^8.6.0',
    ];

    private const REVERB_HTTP_PORT = 8081;

    private const REVERB_HTTPS_PORT = 8082;

    private const DDEV_REVERB_COMMAND = "bash -c 'until [ -f .env ] && [ -f vendor/autoload.php ]; do sleep 2; done; exec php artisan reverb:start --host=0.0.0.0 --port=8080'";

    private bool $interactive = false;

    private bool $redisRestartRequired = false;

    private bool $octaneRestartRequired = false;

    private bool $broadcastingRestartRequired = false;

    public function handle(): int
    {
        $this->interactive = $this->input->isInteractive();

        if ($this->interactive && defined('STDIN')) {
            $this->interactive = @stream_isatty(STDIN);
        }

        if (! $this->interactive && $this->input->isInteractive()) {
            $this->components->warn('Non-interactive input detected; using defaults. Pass flags to override.');
        }

        foreach ([['examples', 'no-examples'], ['redis', 'no-redis'], ['octane', 'no-octane'], ['broadcasting', 'no-broadcasting'], ['migrate', 'no-migrate']] as [$positive, $negative]) {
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

        $subsetsOption = $this->option('font-subsets');
        $fontSubsets = $this->parseFontSubsets(is_string($subsetsOption) ? $subsetsOption : null);

        if ($fontSubsets === false) {
            return self::INVALID;
        }

        $examples = $this->booleanOption('examples', 'no-examples');
        $redis = $this->booleanOption('redis', 'no-redis');
        $octane = $this->booleanOption('octane', 'no-octane');
        $broadcasting = $this->booleanOption('broadcasting', 'no-broadcasting');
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
        $fontSubsets = $this->resolveFontSubsets($fontSubsets);
        $redisUsage = $this->resolveRedis($redis, $usage, $force);
        $octane = $this->resolveOctane($octane, $force);
        $broadcasting = $this->resolveBroadcasting($broadcasting, $force);
        $migrate = $this->resolveMigrations($migrate);

        try {
            if ($examples) {
                $this->installExamples();
                $this->components->info('Example pages installed.');
            } else {
                $this->components->info('Example pages: skipped.');
            }

            $this->configureFontSubsets($fontSubsets);
            $this->components->info('Font subsets: ' . implode(', ', $fontSubsets) . '.');

            if ($redisUsage !== null) {
                $this->configureRedis($redisUsage);
                $this->components->info('Redis configured for: ' . implode(', ', $redisUsage) . '.');
            } else {
                $this->components->info('Redis: skipped.');
            }

            if ($octane) {
                $this->configureOctane($force);
                $this->components->info('Laravel Octane configured with RoadRunner.');
            } else {
                $this->components->info('Laravel Octane: skipped.');
            }

            if ($broadcasting) {
                $this->configureBroadcasting($force);
                $this->components->info('Broadcasting configured with Laravel Reverb.');
            } else {
                $this->components->info('Broadcasting: skipped.');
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

        $this->printSummary($examples, $fontSubsets, $redisUsage, $octane, $broadcasting, $migrate);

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

    /**
     * @return array<int, string>|false
     */
    private function parseFontSubsets(?string $value): array|false
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        $subsets = $this->normalizeFontSubsets(explode(',', $value));
        $allowed = array_keys(self::FONT_SUBSETS);
        $invalid = array_diff($subsets, $allowed);

        if ($invalid !== []) {
            $this->components->error(
                'Unknown font subset: ' . implode(', ', $invalid) . '. Allowed: ' . implode(', ', $allowed) . '.',
            );

            return false;
        }

        return $subsets;
    }

    /**
     * @param array<int, string> $subsets
     * @return array<int, string>
     */
    private function resolveFontSubsets(array $subsets): array
    {
        if ($subsets !== []) {
            return $subsets;
        }

        $configured = $this->configuredFontSubsets();

        if (! $this->interactive) {
            return $configured !== [] ? $configured : ['latin'];
        }

        $selected = multiselect(
            label: 'Which Inter font subsets should be loaded?',
            options: self::FONT_SUBSETS,
            default: $configured !== [] ? $configured : ['latin'],
            required: true,
        );

        return array_values(array_map(
            static fn (string|int $value): string => (string) $value,
            $selected,
        ));
    }

    /**
     * @return array<int, string>
     */
    private function configuredFontSubsets(): array
    {
        $value = $this->envValue('STARTER_KIT_FONT_SUBSETS');

        if ($value === null || trim($value) === '') {
            return [];
        }

        $allowed = array_keys(self::FONT_SUBSETS);

        return array_values(array_filter(
            $this->normalizeFontSubsets(explode(',', $value)),
            static fn (string $subset): bool => in_array($subset, $allowed, true),
        ));
    }

    /**
     * @param array<int, string> $subsets
     * @return array<int, string>
     */
    private function normalizeFontSubsets(array $subsets): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (string $item): string => strtolower(trim($item)), $subsets),
            static fn (string $item): bool => $item !== '',
        )));
    }

    /**
     * @param array<int, string> $subsets
     */
    private function configureFontSubsets(array $subsets): void
    {
        $value = implode(',', $subsets);

        if ($this->envValue('STARTER_KIT_FONT_SUBSETS') !== $value) {
            $this->setEnv('STARTER_KIT_FONT_SUBSETS', $value);
        }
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

    private function resolveOctane(?bool $octane, bool $force): bool
    {
        if ($octane === false) {
            return false;
        }

        if ($octane === null) {
            if (! $this->interactive) {
                return false;
            }

            $question = $this->octaneConfigured()
                ? 'Laravel Octane is already configured. Reconfigure it?'
                : 'Configure Laravel Octane with RoadRunner?';

            return confirm($question, default: false);
        }

        if ($this->octaneConfigured() && ! $force) {
            if ($this->interactive) {
                return confirm('Laravel Octane is already configured. Overwrite the existing settings?', default: false);
            }

            $this->components->warn('Laravel Octane is already configured; skipping. Use --force to overwrite.');

            return false;
        }

        return true;
    }

    private function resolveBroadcasting(?bool $broadcasting, bool $force): bool
    {
        if ($broadcasting === false) {
            return false;
        }

        if ($broadcasting === null) {
            if (! $this->interactive) {
                return false;
            }

            $question = $this->broadcastingConfigured()
                ? 'Laravel broadcasting is already configured. Reconfigure it?'
                : 'Configure Laravel broadcasting with Reverb?';

            return confirm($question, default: false);
        }

        if ($this->broadcastingConfigured() && ! $force) {
            if ($this->interactive) {
                return confirm('Laravel broadcasting is already configured. Overwrite the existing settings?', default: false);
            }

            $this->components->warn('Laravel broadcasting is already configured; skipping. Use --force to overwrite.');

            return false;
        }

        return true;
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

    private function broadcastingConfigured(): bool
    {
        return $this->envValue('STARTER_KIT_BROADCASTING') === 'true'
            || $this->envValue('BROADCAST_CONNECTION') === 'reverb'
            || File::exists(base_path('config/reverb.php'));
    }

    private function configureBroadcasting(bool $force): void
    {
        $this->installBroadcastingDependencies();
        $this->discoverReverbPackage();
        $this->installBroadcastingNodeDependencies();
        $this->installBroadcastingApplication($force);
        $this->configureBroadcastingEnvironment($force);

        if (! $this->isDdev()) {
            $this->components->warn('Laravel Reverb is not managed by DDEV. Start it with "php artisan reverb:start --host=0.0.0.0 --port=8080".');

            return;
        }

        $this->configureBroadcastingDdev();
        $this->broadcastingRestartRequired = true;
    }

    private function installBroadcastingDependencies(): void
    {
        $manifest = json_decode(File::get(base_path('composer.json')), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($manifest)) {
            throw new RuntimeException('Invalid composer.json.');
        }

        $require = $manifest['require'] ?? [];
        $missing = [];

        foreach (self::REVERB_PACKAGES as $package => $constraint) {
            if (! is_array($require) || ! isset($require[$package])) {
                $missing[] = $package . ':' . $constraint;
            }
        }

        if ($missing === []) {
            return;
        }

        $this->components->info('Installing Laravel Reverb.');

        $manual = 'composer require ' . implode(' ', $missing) . ' --with-all-dependencies';

        $this->runProcess(
            array_merge(['composer', 'require'], $missing, ['--with-all-dependencies', '--no-interaction', '--no-scripts']),
            600,
            'Unable to install Laravel Reverb. Run "' . $manual . '" manually.',
        );
    }

    private function discoverReverbPackage(): void
    {
        $this->runProcess(
            [PHP_BINARY, 'artisan', 'package:discover', '--ansi'],
            300,
            'Unable to discover the Laravel Reverb package.',
        );
    }

    private function installBroadcastingNodeDependencies(): void
    {
        $manifest = json_decode(File::get(base_path('package.json')), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($manifest)) {
            throw new RuntimeException('Invalid package.json.');
        }

        $installed = array_merge(
            is_array($manifest['dependencies'] ?? null) ? $manifest['dependencies'] : [],
            is_array($manifest['devDependencies'] ?? null) ? $manifest['devDependencies'] : [],
        );
        $missing = [];

        foreach (self::BROADCASTING_NODE_PACKAGES as $package => $constraint) {
            if (! isset($installed[$package])) {
                $missing[] = $package . '@' . $constraint;
            }
        }

        if ($missing === []) {
            return;
        }

        $this->components->info('Installing Laravel Echo and Pusher.');

        $manual = 'npm install --save-dev ' . implode(' ', $missing);

        $this->runProcess(
            array_merge(['npm', 'install', '--save-dev'], $missing, ['--no-audit', '--no-fund']),
            600,
            'Unable to install broadcasting JavaScript dependencies. Run "' . $manual . '" manually.',
        );
    }

    private function installBroadcastingApplication(bool $force): void
    {
        $source = base_path('stubs/broadcasting');

        if (! File::isDirectory($source)) {
            throw new RuntimeException('Broadcasting stubs are missing at stubs/broadcasting.');
        }

        $files = [
            'app/Support/BroadcastIdentity.php',
            'app/Http/Controllers/Broadcasting/IdentityController.php',
            'app/Http/Controllers/Broadcasting/AuthController.php',
            'app/Events/ServerCommand.php',
            'app/Console/Commands/BroadcastCommand.php',
            'config/broadcasting.php',
            'config/reverb.php',
            'routes/broadcasting.php',
            'resources/js/composables/useBroadcasting.ts',
            'resources/js/pages/broadcasting/Index.vue',
            'tests/Feature/BroadcastingTest.php',
        ];

        foreach ($files as $relativePath) {
            $sourceFile = $source . '/' . $relativePath;

            if (! File::exists($sourceFile)) {
                throw new RuntimeException('Broadcasting stub is missing at stubs/broadcasting/' . $relativePath . '.');
            }

            $targetFile = base_path($relativePath);

            if (File::exists($targetFile) && ! $force) {
                continue;
            }

            File::ensureDirectoryExists(dirname($targetFile));

            if (! File::copy($sourceFile, $targetFile)) {
                throw new RuntimeException('Unable to install broadcasting file ' . $relativePath . '.');
            }
        }
    }

    private function configureBroadcastingEnvironment(bool $force): void
    {
        $appId = $this->existingOrGenerateEnv(
            'REVERB_APP_ID',
            static fn (): string => (string) random_int(100000, 999999),
            $force,
        );
        $appKey = $this->existingOrGenerateEnv(
            'REVERB_APP_KEY',
            static fn (): string => Str::lower(Str::random(20)),
            $force,
        );
        $appSecret = $this->existingOrGenerateEnv(
            'REVERB_APP_SECRET',
            static fn (): string => Str::lower(Str::random(20)),
            $force,
        );

        $this->setEnv('REVERB_APP_ID', $appId);
        $this->setEnv('REVERB_APP_KEY', $appKey);
        $this->setEnv('REVERB_APP_SECRET', $appSecret);
        $this->setEnv('REVERB_HOST', '127.0.0.1');
        $this->setEnv('REVERB_PORT', '8080');
        $this->setEnv('REVERB_SCHEME', 'http');
        $this->setEnv('BROADCAST_CONNECTION', 'reverb');
        $this->setEnv('STARTER_KIT_BROADCASTING', 'true');
        $this->setEnv('VITE_REVERB_APP_KEY', '${REVERB_APP_KEY}');
        $this->setEnv('VITE_REVERB_HOST', $this->isDdev() ? '${DDEV_PROJECT}.ddev.site' : 'localhost');
        $this->setEnv('VITE_REVERB_PORT', $this->isDdev() ? (string) self::REVERB_HTTPS_PORT : '8080');
        $this->setEnv('VITE_REVERB_SCHEME', $this->isDdev() ? 'https' : 'http');
    }

    /**
     * @param callable(): string $generator
     */
    private function existingOrGenerateEnv(string $key, callable $generator, bool $force): string
    {
        $existing = $this->envValue($key);

        if (! $force && $existing !== null && $existing !== '') {
            return $existing;
        }

        return $generator();
    }

    private function configureBroadcastingDdev(): void
    {
        $this->addDdevWebExtraDaemon('reverb', self::DDEV_REVERB_COMMAND, '/var/www/html');
        $this->addDdevConfigListEntry('web_extra_exposed_ports', 'reverb', [
            '    - name: "reverb"',
            '      container_port: 8080',
            '      http_port: ' . self::REVERB_HTTP_PORT,
            '      https_port: ' . self::REVERB_HTTPS_PORT,
        ]);
        $this->installDdevWebCommand('reverb');
    }

    private function octaneConfigured(): bool
    {
        return $this->envValue('STARTER_KIT_OCTANE') === 'true'
            || $this->envValue('OCTANE_SERVER') !== null
            || File::exists(base_path('config/octane.php'));
    }

    private function configureOctane(bool $force): void
    {
        $this->installOctaneDependencies();
        $this->discoverOctanePackages();
        $this->installRoadRunnerBinary();
        $this->installOctaneApplication($force);

        $this->setEnv('STARTER_KIT_OCTANE', 'true');
        $this->setEnv('OCTANE_SERVER', 'roadrunner');

        if (! $this->isDdev()) {
            $this->components->warn('Laravel Octane is not managed by DDEV. Start it with "php artisan octane:start --server=roadrunner".');

            return;
        }

        $this->configureOctaneDdev($force);
        $this->octaneRestartRequired = true;
    }

    private function installOctaneDependencies(): void
    {
        $manifest = json_decode(File::get(base_path('composer.json')), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($manifest)) {
            throw new RuntimeException('Invalid composer.json.');
        }

        $require = $manifest['require'] ?? [];
        $missing = [];

        foreach (self::OCTANE_PACKAGES as $package => $constraint) {
            if (! is_array($require) || ! isset($require[$package])) {
                $missing[] = $package . ':' . $constraint;
            }
        }

        if ($missing === []) {
            return;
        }

        $this->components->info('Installing Laravel Octane and RoadRunner packages.');

        $manual = 'composer require ' . implode(' ', $missing) . ' --with-all-dependencies';

        $this->runProcess(
            array_merge(['composer', 'require'], $missing, ['--with-all-dependencies', '--no-interaction', '--no-scripts']),
            600,
            'Unable to install Laravel Octane dependencies. Run "' . $manual . '" manually.',
        );
    }

    private function discoverOctanePackages(): void
    {
        $this->runProcess(
            [PHP_BINARY, 'artisan', 'package:discover', '--ansi'],
            300,
            'Unable to discover the Laravel Octane package.',
        );
    }

    private function installRoadRunnerBinary(): void
    {
        $binary = base_path('rr');

        if (! File::exists($binary)) {
            $this->components->info('Downloading the RoadRunner binary.');

            $this->runProcess(
                [PHP_BINARY, 'vendor/bin/rr', 'get-binary', '-n', '--no-config', '--ansi'],
                600,
                'Unable to download the RoadRunner binary. Run "vendor/bin/rr get-binary" manually.',
            );
        }

        if (! File::exists($binary)) {
            throw new RuntimeException('The RoadRunner binary was not created at rr.');
        }

        if (! is_executable($binary) && ! @chmod($binary, 0755)) {
            throw new RuntimeException('Unable to make the RoadRunner binary executable.');
        }
    }

    private function installOctaneApplication(bool $force): void
    {
        $command = [PHP_BINARY, 'artisan', 'octane:install', '--server=roadrunner', '--no-interaction'];

        if ($force) {
            $command[] = '--force';
        }

        $this->runProcess(
            $command,
            300,
            'Unable to configure Laravel Octane. Run "php artisan octane:install --server=roadrunner" manually.',
        );
    }

    private function configureOctaneDdev(bool $force): void
    {
        $this->addDdevWebExtraDaemon('octane', self::DDEV_OCTANE_COMMAND, '/var/www/html');
        $this->installOctaneNginxConfig($force);
        $this->installDdevWebCommand('octane');
    }

    private function addDdevWebExtraDaemon(string $name, string $command, string $directory): void
    {
        $this->addDdevConfigListEntry('web_extra_daemons', $name, [
            '    - name: "' . $name . '"',
            '      command: "' . str_replace('"', '\\"', $command) . '"',
            '      directory: ' . $directory,
        ]);
    }

    /**
     * @param array<int, string> $entryLines
     */
    private function addDdevConfigListEntry(string $section, string $name, array $entryLines): void
    {
        $path = base_path('.ddev/config.yaml');

        if (! File::exists($path)) {
            throw new RuntimeException('DDEV configuration is missing at .ddev/config.yaml.');
        }

        $content = File::get($path);
        $lines = preg_split('/\R/', rtrim($content));

        if ($lines === false) {
            throw new RuntimeException('Unable to parse .ddev/config.yaml.');
        }

        $header = null;

        foreach ($lines as $index => $line) {
            if (preg_match('/^' . preg_quote($section, '/') . ':\s*\[\s*\]\s*(?:#.*)?$/', $line) === 1) {
                $lines[$index] = $section . ':';
                $header = $index;
                break;
            }

            if (preg_match('/^' . preg_quote($section, '/') . ':\s*(?:#.*)?$/', $line) === 1) {
                $header = $index;
                break;
            }
        }

        if ($header === null) {
            $lines[] = '';
            $lines[] = $section . ':';
            array_push($lines, ...$entryLines);
        } else {
            $blockEnd = count($lines);

            for ($index = $header + 1; $index < count($lines); $index++) {
                $line = $lines[$index];

                if ($line !== '' && ! str_starts_with($line, ' ') && ! str_starts_with($line, '#')) {
                    $blockEnd = $index;
                    break;
                }
            }

            $namePattern = '/^\s*-\s*name:\s*["\']?' . preg_quote($name, '/') . '["\']?\s*(?:#.*)?$/';

            for ($index = $header + 1; $index < $blockEnd; $index++) {
                if (preg_match($namePattern, $lines[$index]) === 1) {
                    return;
                }
            }

            $insertAt = $header + 1;

            for ($index = $header + 1; $index < $blockEnd; $index++) {
                if (trim($lines[$index]) !== '') {
                    $insertAt = $index + 1;
                }
            }

            array_splice($lines, $insertAt, 0, $entryLines);
        }

        if (File::put($path, implode("\n", $lines) . "\n") === false) {
            throw new RuntimeException('Unable to update .ddev/config.yaml.');
        }
    }

    private function installOctaneNginxConfig(bool $force): void
    {
        $path = base_path('.ddev/nginx_full/nginx-site.conf');
        $content = File::exists($path) ? File::get($path) : null;

        if ($content !== null && str_contains($content, 'proxy_pass http://127.0.0.1:8000') && ! $force) {
            return;
        }

        if ($content !== null && ! str_contains($content, '#ddev-generated') && ! $force) {
            throw new RuntimeException(
                'Custom Nginx configuration detected at .ddev/nginx_full/nginx-site.conf. '
                . 'Add the Octane proxy manually or rerun with --force to replace it.',
            );
        }

        $source = base_path('stubs/ddev/nginx-site.octane.conf');

        if (! File::exists($source)) {
            throw new RuntimeException('Octane Nginx stub is missing at stubs/ddev/nginx-site.octane.conf.');
        }

        File::ensureDirectoryExists(dirname($path));

        if (! File::copy($source, $path)) {
            throw new RuntimeException('Unable to install the Octane Nginx configuration.');
        }
    }

    private function installDdevWebCommand(string $name): void
    {
        $source = base_path('stubs/ddev/commands/web/' . $name);

        if (! File::exists($source)) {
            throw new RuntimeException('DDEV command stub is missing at stubs/ddev/commands/web/' . $name . '.');
        }

        $target = base_path('.ddev/commands/web/' . $name);
        File::ensureDirectoryExists(dirname($target));

        if (! File::copy($source, $target)) {
            throw new RuntimeException('Unable to install the ' . $name . ' DDEV command.');
        }

        if (! chmod($target, 0755)) {
            throw new RuntimeException('Unable to make the ' . $name . ' DDEV command executable.');
        }
    }

    /**
     * @param array<int, string> $command
     */
    private function runProcess(array $command, int $timeout, string $errorMessage): void
    {
        $result = Process::path(base_path())
            ->timeout($timeout)
            ->run($command);

        if ($result->failed()) {
            $details = trim($result->errorOutput() . PHP_EOL . $result->output());

            throw new RuntimeException(
                $errorMessage
                . ($details !== '' ? PHP_EOL . $details : ''),
            );
        }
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
     * @param array<int, string> $fontSubsets
     * @param array<int, string>|null $redisUsage
     */
    private function printSummary(bool $examples, array $fontSubsets, ?array $redisUsage, bool $octane, bool $broadcasting, bool $migrate): void
    {
        $this->newLine();
        $this->components->info('Starter kit installation complete.');
        $this->line('  Examples: ' . ($examples ? 'installed' : 'skipped'));
        $this->line('  Font subsets: ' . implode(', ', $fontSubsets));
        $this->line('  Redis: ' . ($redisUsage !== null ? implode(', ', $redisUsage) : 'skipped'));
        $this->line('  Octane: ' . ($octane ? 'roadrunner' : 'skipped'));
        $this->line('  Broadcasting: ' . ($broadcasting ? 'reverb' : 'skipped'));
        $this->line('  Migrations: ' . ($migrate ? 'completed' : 'skipped'));

        if ($redisUsage !== null && in_array('sessions', $redisUsage, true)) {
            $this->newLine();
            $this->components->warn('Session driver changed to Redis; existing sessions will be invalidated.');
        }

        $restartServices = [];

        if ($this->redisRestartRequired) {
            $restartServices[] = 'Redis';
        }

        if ($this->octaneRestartRequired) {
            $restartServices[] = 'Octane';
        }

        if ($this->broadcastingRestartRequired) {
            $restartServices[] = 'Reverb';
        }

        if ($restartServices !== []) {
            $this->newLine();

            $services = match (count($restartServices)) {
                1 => $restartServices[0],
                2 => $restartServices[0] . ' and ' . $restartServices[1],
                default => implode(', ', array_slice($restartServices, 0, -1)) . ', and ' . end($restartServices),
            };
            $settings = $this->octaneRestartRequired ? 'environment and Nginx settings' : 'environment settings';

            $this->components->warn('Run "ddev restart" to start ' . $services . ' and apply the new ' . $settings . '.');
        }

        $this->newLine();
        $this->line('Next steps:');
        $this->line($this->isDdev() ? '  ddev npm install' : '  npm install');

        if ($this->isDdev()) {
            $this->line('  Vite starts automatically as a DDEV daemon.');

            if ($octane) {
                $this->line('  Octane starts automatically as a DDEV daemon after ddev restart.');
            }

            if ($broadcasting) {
                $this->line('  Reverb starts automatically as a DDEV daemon after ddev restart.');
            }
        } else {
            $this->line('  npm run dev');

            if ($octane) {
                $this->line('  php artisan octane:start --server=roadrunner');
            }

            if ($broadcasting) {
                $this->line('  php artisan reverb:start --host=0.0.0.0 --port=8080');
            }
        }

        if ($broadcasting) {
            $this->line('  Open /broadcasting after logging in.');
        }

        if ($examples) {
            $this->line('  Open /examples after logging in.');
        }
    }
}
