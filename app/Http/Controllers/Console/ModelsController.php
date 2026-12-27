<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModelsController extends Controller
{
    public function index(): View
    {
        return view('console.models', [
            'models' => AiModel::with('provider')->orderBy('display_name')->get(),
            'providers' => AiProvider::orderBy('name')->get(),
            'categories' => ['general', 'chat', 'reasoning', 'coding'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('models'), 403);

        $validated = $request->validate([
            'provider_id' => ['required', 'integer', 'exists:ai_providers,id'],
            'model_id' => ['required', 'string', 'max:160'],
            'display_name' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(['general', 'chat', 'reasoning', 'coding'])],
        ]);

        AiModel::updateOrCreate(
            ['provider_id' => $validated['provider_id'], 'model_id' => $validated['model_id']],
            [
                'display_name' => $validated['display_name'],
                'category' => $validated['category'],
                'is_active' => true,
            ]
        );

        return back()->with('status', "Model '{$validated['display_name']}' berhasil disimpan.");
    }

    public function update(Request $request, AiModel $model): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('models'), 403);

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:160'],
            'model_id' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(['general', 'chat', 'reasoning', 'coding'])],
            'is_active' => ['required', 'boolean'],
        ]);

        $model->update($validated);

        return back()->with('status', "Model '{$model->display_name}' diperbarui.");
    }

    public function destroy(Request $request, AiModel $model): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('models'), 403);

        $name = $model->display_name;
        $model->delete();

        return back()->with('status', "Model '{$name}' dihapus.");
    }

    public function batch(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('models'), 403);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'category', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:ai_models,id'],
            'category' => ['nullable', Rule::in(['general', 'chat', 'reasoning', 'coding'])],
        ]);

        $ids = $validated['ids'];
        $count = count($ids);

        match ($validated['action']) {
            'activate' => AiModel::whereIn('id', $ids)->update(['is_active' => true]),
            'deactivate' => AiModel::whereIn('id', $ids)->update(['is_active' => false]),
            'category' => AiModel::whereIn('id', $ids)->update(['category' => $validated['category'] ?? 'general']),
            'delete' => AiModel::whereIn('id', $ids)->delete(),
        };

        $label = match ($validated['action']) {
            'activate' => 'diaktifkan',
            'deactivate' => 'dinonaktifkan',
            'category' => 'diubah kategorinya',
            'delete' => 'dihapus',
        };

        return back()->with('status', "{$count} model berhasil {$label}.");
    }
}
