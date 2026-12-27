<?php

namespace App\Jobs;

use App\Services\EmailCenterDispatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendEmailCenterDispatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $dispatchId, public int $companyId) {}

    public function handle(EmailCenterDispatchService $service): void
    {
        $service->process($this->companyId, $this->dispatchId);
    }
}
