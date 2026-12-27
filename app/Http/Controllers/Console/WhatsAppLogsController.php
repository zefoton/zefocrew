<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppLogsController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $direction = (string) $request->query('direction', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Message::where('channel', 'whatsapp');

        if (in_array($direction, ['in', 'out'], true)) {
            $query->where('direction', $direction);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('wa_message_id', 'ilike', "%{$search}%")
                    ->orWhere('sender_number', 'ilike', "%{$search}%")
                    ->orWhere('recipient_number', 'ilike', "%{$search}%")
                    ->orWhere('body', 'ilike', "%{$search}%");
            });
        }

        return view('console.whatsapp-logs', [
            'logs' => $query->latest()->paginate($perPage)->withQueryString(),
            'perPage' => $perPage,
            'direction' => $direction,
            'search' => $search,
        ]);
    }
}
