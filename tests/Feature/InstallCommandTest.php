<?php

namespace Tests\Feature;

use Symfony\Component\Console\Command\Command;
use Tests\TestCase;

class InstallCommandTest extends TestCase
{
    public function test_octane_options_are_mutually_exclusive(): void
    {
        $this->artisan('app:install', [
            '--octane' => true,
            '--no-octane' => true,
        ])->assertExitCode(Command::INVALID);
    }

    public function test_broadcasting_options_are_mutually_exclusive(): void
    {
        $this->artisan('app:install', [
            '--broadcasting' => true,
            '--no-broadcasting' => true,
        ])->assertExitCode(Command::INVALID);
    }

    public function test_unknown_font_subsets_are_rejected(): void
    {
        $this->artisan('app:install', [
            '--font-subsets' => 'latin,klingon',
            '--no-migrate' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('Unknown font subset: klingon.')
            ->assertExitCode(Command::INVALID);
    }

    public function test_optional_features_are_skipped_by_default_non_interactively(): void
    {
        $this->artisan('app:install', [
            '--no-migrate' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('Example pages: skipped.')
            ->expectsOutputToContain('Font subsets: latin.')
            ->expectsOutputToContain('Redis: skipped.')
            ->expectsOutputToContain('Laravel Octane: skipped.')
            ->expectsOutputToContain('Broadcasting: skipped.')
            ->assertExitCode(Command::SUCCESS);
    }
}
