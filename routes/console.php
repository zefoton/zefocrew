<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('zefocrew:briefing morning')
    ->dailyAt('07:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('zefocrew:briefing evening')
    ->dailyAt('21:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('zefocrew:tick')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('zefocrew:backup')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
