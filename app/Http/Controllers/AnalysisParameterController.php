<?php

namespace App\Http\Controllers;

use App\Models\AnalysisParameter;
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

        $parameters = AnalysisParameter::orderBy('code')->paginate(15);
        return view('parameters.index', compact('parameters'));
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
        ]);

        $parameter = AnalysisParameter::create(array_merge($data, ['is_active' => true]));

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
}
