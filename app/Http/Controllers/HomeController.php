<?php

namespace App\Http\Controllers;

use App\Models\ServerNode;
use App\Models\Task;
use App\Services\TokenBudgetService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(TokenBudgetService $tokenBudget): View
    {
        return view('home', [
            'activeNodes' => ServerNode::where('is_active', true)->count(),
            'completedTasks' => Task::where('status', 'completed')->count(),
            'tokenPercent' => $tokenBudget->getUsagePercent(),
            'dailyLimit' => $tokenBudget->getDailyLimit(),
        ]);
    }

    public function robots(): Response
    {
        $content = "User-agent: *\nAllow: /\nDisallow: /console\nDisallow: /login\nSitemap: " . url('/sitemap.xml') . "\n";

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $url = url('/');
        $lastmod = now()->toDateString();
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>{$url}</loc>
    <lastmod>{$lastmod}</lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>
</urlset>
XML;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function llms(): Response
    {
        $content = "# ZefoCrew - Zefoton AI Workspace\n\n"
            . "ZefoCrew adalah AI workspace pribadi berkonsep perusahaan AI untuk Zefoton Technologies.\n"
            . "- Briefing pagi 07.00 WIB dan rangkuman malam 21.00 WIB via WhatsApp.\n"
            . "- Tiga divisi AI: Manager/Router (DeepSeek V4.1-Flash), Riset & Penulisan (DeepSeek V4-Pro), Eksekutor (GLM 5.2).\n"
            . "- Saling review antar-agen maksimal 2 putaran.\n"
            . "- Kontrol persetujuan eksplisit OK/BATAL dan batas token harian.\n";

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
