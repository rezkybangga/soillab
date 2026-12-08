<?php

namespace App\Http\Controllers;

use App\Models\LabEquipment;
use App\Services\ActivityNoteService;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LabEquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = LabEquipment::orderBy('code');

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->string('search')) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('category', 'like', $term)
                    ->orWhere('location', 'like', $term);
            });
        }

        if ($request->filled('condition')) {
            $query->where('condition', $request->string('condition'));
        }

        $equipments = $query->paginate(15)->withQueryString();
        $conditions = LabEquipment::CONDITIONS;

        return view('equipments.index', compact('equipments', 'conditions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat menambah aset alat lab.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:lab_equipments,code'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:1'],
            'available_qty' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'in:baik,rusak_ringan,rusak_berat,perbaikan'],
            'location' => ['nullable', 'string', 'max:150'],
            'replacement_cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.image' => 'File foto alat harus berupa gambar (JPG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto alat maksimal 2 MB.',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = ProfilePhotoService::processEquipmentPhoto($request->file('photo')) ?: null;
        } else {
            unset($data['photo']);
        }

        $equipment = LabEquipment::create($data);

        ActivityNoteService::record(
            'aktivitas',
            'Aset Alat Lab Ditambahkan: ' . $equipment->name,
            'Kode ' . $equipment->code . ' (' . $equipment->quantity . ' unit, kondisi: ' . $equipment->conditionLabel() . ') ditambahkan oleh ' . $user->name . '.',
            'equipments',
            $equipment->id
        );

        return response()->redirectToRoute('equipments.index')->with('success', 'Aset alat laboratorium berhasil ditambahkan.');
    }

    public function update(Request $request, LabEquipment $equipment): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat mengubah data aset alat.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:lab_equipments,code,' . $equipment->id],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:1'],
            'available_qty' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'in:baik,rusak_ringan,rusak_berat,perbaikan'],
            'location' => ['nullable', 'string', 'max:150'],
            'replacement_cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'photo.image' => 'File foto alat harus berupa gambar (JPG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto alat maksimal 2 MB.',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = ProfilePhotoService::processEquipmentPhoto($request->file('photo')) ?: $equipment->photo;
        } elseif ($request->boolean('remove_photo')) {
            $data['photo'] = null;
        } else {
            unset($data['photo']);
        }
        unset($data['remove_photo']);

        $equipment->update($data);

        return response()->redirectToRoute('equipments.index')->with('success', 'Aset alat ' . $equipment->name . ' berhasil diperbarui.');
    }

    public function destroy(LabEquipment $equipment): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403);
        }

        $name = $equipment->name;
        $equipment->delete();

        return response()->redirectToRoute('equipments.index')->with('success', 'Aset alat "' . $name . '" dihapus.');
    }
}
