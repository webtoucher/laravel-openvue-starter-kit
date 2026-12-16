<?php

namespace App\Console\Commands;

use App\Events\ServerCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use JsonException;
use Throwable;

class BroadcastCommand extends Command
{
    protected $signature = 'app:broadcast
        {name : Command name to broadcast}
        {--payload= : JSON payload to send with the command}
        {--title= : Toast title for the message command}
        {--text= : Toast text for the message command}
        {--severity= : Toast severity for the message command (success, info, warn, error, secondary, contrast)}
        {--global : Send to all connected clients}
        {--browser= : Send to all tabs of a browser ID}
        {--tab= : Send to a specific tab ID}';

    protected $description = 'Broadcast a server command to connected clients';

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));

        if ($name === '') {
            $this->components->error('The command name cannot be empty.');

            return self::INVALID;
        }

        $payloadOption = $this->option('payload');
        $payload = [];

        if (is_string($payloadOption) && trim($payloadOption) !== '') {
            try {
                $decoded = json_decode($payloadOption, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->components->error('The --payload option must be valid JSON.');

                return self::INVALID;
            }

            if (! is_array($decoded)) {
                $this->components->error('The --payload option must be a JSON object or array.');

                return self::INVALID;
            }

            $payload = $decoded;
        }

        $titleOption = $this->option('title');
        $textOption = $this->option('text');
        $severityOption = $this->option('severity');
        $title = is_string($titleOption) ? $titleOption : null;
        $text = is_string($textOption) ? $textOption : null;
        $severity = is_string($severityOption) ? strtolower(trim($severityOption)) : null;
        $allowedSeverities = ['success', 'info', 'warn', 'error', 'secondary', 'contrast'];

        if ($name === 'message') {
            if ($title !== null || $text !== null) {
                if ($title === null || $text === null) {
                    $this->components->error('The --title and --text options must be used together.');

                    return self::INVALID;
                }

                $payload['title'] = $title;
                $payload['text'] = $text;
            }

            $payloadTitle = $payload['title'] ?? null;
            $payloadText = $payload['text'] ?? null;

            if (! is_string($payloadTitle) || trim($payloadTitle) === '' || ! is_string($payloadText) || trim($payloadText) === '') {
                $this->components->error('The message command requires non-empty title and text.');

                return self::INVALID;
            }

            $payload['title'] = trim($payloadTitle);
            $payload['text'] = trim($payloadText);

            if ($severity !== null) {
                if (! in_array($severity, $allowedSeverities, true)) {
                    $this->components->error('The --severity option must be one of: ' . implode(', ', $allowedSeverities) . '.');

                    return self::INVALID;
                }

                $payload['severity'] = $severity;
            }

            $payloadSeverity = $payload['severity'] ?? 'info';

            if (! is_string($payloadSeverity) || ! in_array(strtolower(trim($payloadSeverity)), $allowedSeverities, true)) {
                $this->components->error('The message severity must be one of: ' . implode(', ', $allowedSeverities) . '.');

                return self::INVALID;
            }

            $payload['severity'] = strtolower(trim($payloadSeverity));
        } elseif ($title !== null || $text !== null) {
            $this->components->error('The --title and --text options can only be used with the message command.');

            return self::INVALID;
        } elseif ($severity !== null) {
            $this->components->error('The --severity option can only be used with the message command.');

            return self::INVALID;
        }

        $browserOption = $this->option('browser');
        $tabOption = $this->option('tab');
        $browserId = is_string($browserOption) ? trim($browserOption) : null;
        $tabId = is_string($tabOption) ? trim($tabOption) : null;
        $targets = ((bool) $this->option('global') ? 1 : 0)
            + ($browserId !== null ? 1 : 0)
            + ($tabId !== null ? 1 : 0);

        if ($targets > 1) {
            $this->components->error('Use only one of --global, --browser, or --tab.');

            return self::INVALID;
        }

        if ($browserId !== null && ! Str::isUuid($browserId)) {
            $this->components->error('The --browser option must be a valid UUID.');

            return self::INVALID;
        }

        if ($tabId !== null && ! Str::isUuid($tabId)) {
            $this->components->error('The --tab option must be a valid UUID.');

            return self::INVALID;
        }

        if ($tabId !== null) {
            $event = ServerCommand::toTab($tabId, $name, $payload);
            $target = 'tab ' . $tabId;
        } elseif ($browserId !== null) {
            $event = ServerCommand::toBrowser($browserId, $name, $payload);
            $target = 'browser ' . $browserId;
        } else {
            $event = ServerCommand::toGlobal($name, $payload);
            $target = 'all clients';
        }

        try {
            event($event);
        } catch (Throwable $exception) {
            $this->components->error('Unable to broadcast the command: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Broadcast command [{$name}] to {$target}.");

        return self::SUCCESS;
    }
}
