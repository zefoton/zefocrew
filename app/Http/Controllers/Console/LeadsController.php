<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadsController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $query = Lead::query()->latest('updated_at');
        if ($status !== 'all' && $status !== '') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('contact', 'like', "%{$search}%");
            });
        }

        return view('console.leads', [
            'leads' => $query->paginate($perPage)->withQueryString(),
            'statuses' => ['new', 'contacted', 'follow_up_h3', 'follow_up_h7', 'qualified', 'won', 'lost'],
            'status' => $status,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('leads'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'company' => ['nullable', 'string', 'max:160'],
            'contact' => ['required', 'string', 'max:160'],
            'status' => ['required', 'in:new,contacted,follow_up_h3,follow_up_h7,qualified,won,lost'],
            'business_profile' => ['nullable', 'string', 'max:4000'],
            'draft_offer' => ['nullable', 'string', 'max:4000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        $lead = Lead::create($validated);
        AuditLogService::record('lead_created', ['lead_id' => $lead->id, 'name' => $lead->name]);

        return back()->with('status', "Lead '{$lead->name}' berhasil ditambahkan.");
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('leads'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'company' => ['nullable', 'string', 'max:160'],
            'contact' => ['required', 'string', 'max:160'],
            'status' => ['required', 'in:new,contacted,follow_up_h3,follow_up_h7,qualified,won,lost'],
            'business_profile' => ['nullable', 'string', 'max:4000'],
            'draft_offer' => ['nullable', 'string', 'max:4000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        $lead->update($validated);
        AuditLogService::record('lead_updated', ['lead_id' => $lead->id, 'name' => $lead->name]);

        return back()->with('status', "Lead '{$lead->name}' diperbarui.");
    }

    public function destroy(Request $request, Lead $lead): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('leads'), 403);

        $name = $lead->name;
        $id = $lead->id;
        $lead->delete();

        AuditLogService::record('lead_deleted', ['lead_id' => $id, 'name' => $name]);

        return back()->with('status', "Lead '{$name}' dihapus.");
    }
}
