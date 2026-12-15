<?php

namespace App\Events;

use App\Support\BroadcastIdentity;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServerCommand implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param array<array-key, mixed> $payload
     */
    public function __construct(
        public string $command,
        public array $payload = [],
        public ?string $browserId = null,
        public ?string $tabId = null,
    ) {
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    public static function toGlobal(string $command, array $payload = []): self
    {
        return new self($command, $payload);
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    public static function toBrowser(string $browserId, string $command, array $payload = []): self
    {
        return new self($command, $payload, $browserId);
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    public static function toTab(string $tabId, string $command, array $payload = []): self
    {
        return new self($command, $payload, null, $tabId);
    }

    public function broadcastOn(): Channel
    {
        if ($this->tabId !== null) {
            return new PrivateChannel(BroadcastIdentity::tabChannel($this->tabId));
        }

        if ($this->browserId !== null) {
            return new PrivateChannel(BroadcastIdentity::browserChannel($this->browserId));
        }

        return new Channel(BroadcastIdentity::globalChannel());
    }

    public function broadcastAs(): string
    {
        return 'command';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'command' => $this->command,
            'payload' => $this->payload,
            'sentAt' => now()->toIso8601String(),
        ];
    }
}
