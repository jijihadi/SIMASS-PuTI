<?php

namespace App\Events;

use App\Enums\RealtimeChannel;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

final class PublicNetworkStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public bool $afterCommit = true;

    public function __construct(
        public readonly string $overallStatus,
        public readonly string $severity,
        public readonly string $label,
        public readonly string $area,
        public readonly string $triggeredAt,
    ) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel(RealtimeChannel::PublicNetworkStatus->value)];
    }

    public function broadcastAs(): string
    {
        return 'public.network.status.updated';
    }

    /**
     * Strictly sanitized public payload with zero IPs, asset codes, or ticket URLs.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'overall_status' => $this->overallStatus,
            'severity' => $this->severity,
            'label' => $this->label,
            'area' => $this->area,
            'triggered_at' => $this->triggeredAt,
        ];
    }
}
