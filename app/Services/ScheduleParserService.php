<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Carbon;

class ScheduleParserService
{
    public function hasRecurringKeyword(string $text): bool
    {
        return (bool) preg_match(
            '/\b(tiap|setiap|rutin|berulang|harian|mingguan|bulanan|per\s+hari|per\s+minggu|per\s+bulan|per\s+jam|every)\b/iu',
            $text
        );
    }

    public function hasScheduledTimeKeyword(string $text): bool
    {
        if ($this->hasRecurringKeyword($text)) {
            return true;
        }

        return (bool) preg_match(
            '/\b(besok|lusa|tanggal\s+\d{1,2}|tgl\s+\d{1,2}|jam\s+\d{1,2}|pukul\s+\d{1,2})\b|\b\d{1,2}[:.]\d{2}\b/iu',
            $text
        );
    }

    /**
     * Parse natural-language Indonesian scheduling text into a 5-field cron expression + run_once flag.
     *
     * @return array{cron: string, run_once: bool, name: string}
     */
    public function parseToSchedule(string $text, ?string $timezone = null): array
    {
        $tz = $timezone ?: AppSetting::getSystemTimezone();
        $now = Carbon::now($tz);
        $lower = mb_strtolower($text);

        $isRecurring = $this->hasRecurringKeyword($text);
        $runOnce = ! $isRecurring;

        // 1. Extract hour & minute (default 08:00)
        $hour = 8;
        $minute = 0;

        if (preg_match('/\b(?:jam|pukul)\s*(\d{1,2})(?:[:.](\d{2}))?\s*(pagi|siang|sore|malam)?\b/iu', $lower, $tm)) {
            $hour = (int) $tm[1];
            $minute = isset($tm[2]) && $tm[2] !== '' ? (int) $tm[2] : 0;
            $period = $tm[3] ?? '';

            if (in_array($period, ['siang', 'sore', 'malam'], true) && $hour >= 1 && $hour <= 11) {
                if ($period === 'siang' && $hour < 12) {
                    $hour += 12;
                } elseif (in_array($period, ['sore', 'malam'], true)) {
                    $hour += 12;
                }
            }
        } elseif (preg_match('/\b(\d{1,2})[:.](\d{2})\b/', $lower, $tm)) {
            $hour = (int) $tm[1];
            $minute = (int) $tm[2];
        }

        $hour = max(0, min(23, $hour));
        $minute = max(0, min(59, $minute));

        // 2. Day of week (Indonesian)
        $dayMap = [
            'minggu' => 0,
            'ahad' => 0,
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            "jum'at" => 5,
            'sabtu' => 6,
        ];

        $dow = '*';
        foreach ($dayMap as $dayName => $dayNum) {
            if (preg_match('/\b' . preg_quote($dayName, '/') . '\b/iu', $lower)) {
                $dow = (string) $dayNum;
                break;
            }
        }

        // 3. Specific date (besok / lusa / tanggal N)
        $dom = '*';
        $month = '*';

        if (preg_match('/\bbesok\b/iu', $lower)) {
            $target = $now->copy()->addDay();
            $dom = (string) $target->day;
            $month = (string) $target->month;
            $dow = '*';
        } elseif (preg_match('/\blusa\b/iu', $lower)) {
            $target = $now->copy()->addDays(2);
            $dom = (string) $target->day;
            $month = (string) $target->month;
            $dow = '*';
        } elseif (preg_match('/\b(?:tanggal|tgl)\s*(\d{1,2})\b/iu', $lower, $dm)) {
            $d = max(1, min(31, (int) $dm[1]));
            $dom = (string) $d;
            if (! $isRecurring) {
                $targetMonth = $d < $now->day ? $now->copy()->addMonthNoOverflow()->month : $now->month;
                $month = (string) $targetMonth;
                $dow = '*';
            }
        } elseif ($runOnce && $dow === '*') {
            // One-time today (or tomorrow if time already passed today)
            $candidate = $now->copy()->setTime($hour, $minute, 0);
            if ($candidate->lte($now)) {
                $candidate->addDay();
            }
            $dom = (string) $candidate->day;
            $month = (string) $candidate->month;
        }

        $cron = "{$minute} {$hour} {$dom} {$month} {$dow}";

        $cleanName = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
        $name = mb_substr($cleanName, 0, 80) ?: 'Tugas Terjadwal';

        return [
            'cron' => $cron,
            'run_once' => $runOnce,
            'name' => $name,
        ];
    }
}
