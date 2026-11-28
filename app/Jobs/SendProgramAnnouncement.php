<?php

namespace App\Jobs;

use App\Models\Business;
use App\Models\Membership;
use App\Models\Program;
use App\Models\User;
use App\Notifications\CardUpdate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendProgramAnnouncement implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $businessId,
        public int $programId,
        public string $title,
        public string $message,
    ) {}

    public function handle(): void
    {
        $program = Program::where('business_id', $this->businessId)
            ->whereIn('business_id', Business::whereNull('demo_group')->where('status', 'active')->select('id'))->find($this->programId);
        if (! $program) {
            return;
        }
        User::where('role', 'customer')->where('active', true)->whereNull('demo_group')
            ->whereIn('id', Membership::where('business_id', $this->businessId)->where('program_id', $program->id)->select('user_id'))
            ->chunkById(100, function ($customers) {
                foreach ($customers as $customer) {
                    if ($customer->preferences['marketing'] ?? false) {
                        $customer->notify(new CardUpdate($this->title, $this->message));
                    }
                }
            });
    }
}
