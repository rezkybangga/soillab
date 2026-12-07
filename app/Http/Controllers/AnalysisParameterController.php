<?php

namespace App\Http\Controllers;

use App\Models\AnalysisParameter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnalysisParameterController extends Controller
{
    public function index(): View
    {
        $parameters = AnalysisParameter::orderBy('code')->paginate(15);
        return view('parameters.index', compact('parameters'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->isStaff()) {
            abort(403);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:analysis_parameters,code'],
            'name' => ['required', 'string', 'max:255'],
            'method' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'estimated_days' => ['required', 'integer', 'min:1'],
        ]);

        AnalysisParameter::create(array_merge($data, ['is_active' => true]));

        return back()->with('success', 'Parameter uji analisis tanah berhasil ditambahkan.');
    }

    public function update(Request $request, AnalysisParameter $parameter): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->isStaff()) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'method' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'estimated_days' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $parameter->update([
            'name' => $data['name'],
            'method' => $data['method'],
            'unit' => $data['unit'],
            'price' => $data['price'],
            'estimated_days' => $data['estimated_days'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Parameter uji berhasil diperbarui.');
    }
}
