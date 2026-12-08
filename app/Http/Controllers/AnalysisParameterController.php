<?php

namespace App\Http\Controllers;

use App\Models\AnalysisParameter;
use App\Models\Chemical;
use App\Services\ActivityNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnalysisParameterController extends Controller
{
    public function index(): View
    {
        if (!Auth::user()?->isStaff()) {
            abort(403, 'Menu Parameter & Tarif Uji tidak dapat diakses oleh Mahasiswa.');
        }

        $parameters = AnalysisParameter::with('chemicals')->orderBy('code')->paginate(15);
        $allChemicals = Chemical::orderBy('name')->get();
        return view('parameters.index', compact('parameters', 'allChemicals'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat menambah parameter uji.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:analysis_parameters,code'],
            'name' => ['required', 'string', 'max:255'],
            'method' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'estimated_days' => ['required', 'integer', 'min:1'],
            'chemicals' => ['nullable', 'array'],
            'chemicals.*.selected' => ['nullable', 'boolean'],
            'chemicals.*.chemical_id' => ['nullable', 'exists:chemicals,id'],
            'chemicals.*.default_quantity' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $parameter = AnalysisParameter::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'method' => $data['method'],
            'unit' => $data['unit'],
            'price' => $data['price'],
            'estimated_days' => $data['estimated_days'],
            'is_active' => true,
        ]);

        $syncData = $this->extractChemicalSyncData($request->input('chemicals', []));
        if (!empty($syncData)) {
            $parameter->chemicals()->sync($syncData);
        }

        ActivityNoteService::record(
            'aktivitas',
            'Parameter Uji Ditambahkan: ' . $parameter->name,
            'Kode ' . $parameter->code . ' (Rp ' . number_format((float) $parameter->price, 0, ',', '.') . ') ditambahkan oleh ' . $user->name . '.',
            'parameters',
            $parameter->id
        );

        return back()->with('success', 'Parameter uji analisis tanah berhasil ditambahkan.');
    }

    public function update(Request $request, AnalysisParameter $parameter): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat mengubah parameter uji.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:analysis_parameters,code,' . $parameter->id],
            'name' => ['required', 'string', 'max:255'],
            'method' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'estimated_days' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'chemicals' => ['nullable', 'array'],
            'chemicals.*.selected' => ['nullable', 'boolean'],
            'chemicals.*.chemical_id' => ['nullable', 'exists:chemicals,id'],
            'chemicals.*.default_quantity' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $parameter->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'method' => $data['method'],
            'unit' => $data['unit'],
            'price' => $data['price'],
            'estimated_days' => $data['estimated_days'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->has('chemicals_submitted')) {
            $syncData = $this->extractChemicalSyncData($request->input('chemicals', []));
            $parameter->chemicals()->sync($syncData);
        }

        ActivityNoteService::record(
            'aktivitas',
            'Parameter Uji Diperbarui: ' . $parameter->name,
            'Parameter ' . $parameter->code . ' diperbarui oleh ' . $user->name . '.',
            'parameters',
            $parameter->id
        );

        return back()->with('success', 'Parameter uji ' . $parameter->name . ' berhasil diperbarui.');
    }

    public function destroy(AnalysisParameter $parameter): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat menghapus parameter uji.');
        }

        if ($parameter->formItems()->exists()) {
            return back()->with('error', 'Parameter uji "' . $parameter->name . '" sudah dipakai pada FORM Analisis mahasiswa sehingga tidak dapat dihapus. Anda dapat menonaktifkannya lewat tombol Edit.');
        }

        $name = $parameter->name;
        $code = $parameter->code;
        $parameter->delete();

        ActivityNoteService::record(
            'aktivitas',
            'Parameter Uji Dihapus: ' . $name,
            'Parameter ' . $code . ' (' . $name . ') dihapus oleh ' . $user->name . '.',
            'parameters'
        );

        return back()->with('success', 'Parameter uji "' . $name . '" berhasil dihapus.');
    }

    private function extractChemicalSyncData(array $rawChemicals): array
    {
        $syncData = [];
        foreach ($rawChemicals as $chemId => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $isSelected = filter_var($entry['selected'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $resolvedId = (int) ($entry['chemical_id'] ?? $chemId);
            if (!$isSelected || $resolvedId <= 0) {
                continue;
            }
            $qty = max(0.01, (float) ($entry['default_quantity'] ?? 1));
            $syncData[$resolvedId] = [
                'default_quantity' => $qty,
                'notes' => isset($entry['notes']) ? trim((string) $entry['notes']) : null,
            ];
        }

        return $syncData;
    }
}
