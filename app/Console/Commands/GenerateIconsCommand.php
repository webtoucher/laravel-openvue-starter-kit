<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class GenerateIconsCommand extends Command
{
    protected $signature = 'icons:generate';

    protected $description = 'Generate the Icon enum from @lucide/vue';

    public function handle(): int
    {
        Process::path(base_path())->run(['node', 'scripts/generate-icons.mjs'])->throw();

        $this->components->info('The Icon enum is in sync with @lucide/vue.');

        return self::SUCCESS;
    }
}
