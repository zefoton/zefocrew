<?php

namespace App\Console\Commands;

use App\Services\BriefingService;
use App\Services\GowaService;
use Illuminate\Console\Command;

class RunBriefingCommand extends Command
{
    protected $signature = 'zefocrew:briefing {type : morning or evening}';

    protected $description = 'Send scheduled morning briefing (07:00 WIB) or evening summary (21:00 WIB) to founder WhatsApp.';

    public function handle(BriefingService $briefing, GowaService $gowa): int
    {
        $type = $this->argument('type');
        $text = $type === 'evening'
            ? $briefing->buildEveningSummary()
            : $briefing->buildMorningBriefing();

        $gowa->sendToOwner($text, ['type' => "briefing_{$type}"]);
        $this->info("Briefing ({$type}) diproses.");

        return self::SUCCESS;
    }
}
