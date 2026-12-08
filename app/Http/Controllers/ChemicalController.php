<?php

namespace App\Http\Controllers;

use App\Exports\ChemicalsExport;
use App\Models\Chemical;
use App\Models\ChemicalStockLog;
use App\Services\ActivityNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ChemicalController extends Controller
{
    public function index(): View
    {
        if (!Auth::user()?->isStaff()) {
            abort(403, 'Menu Stok Bahan Kimia tidak dapat diakses oleh Mahasiswa.');
        }

        return view('chemicals.index');
    }

    public function create(): View
    {
        if (!Auth::user()?->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat menambah bahan kimia.');
        }

        return view('chemicals.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (!Auth::user()?->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat menambah bahan kimia.');
        }
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:chemicals,code'],
            'name' => ['required', 'string', 'max:255'],
            'formula' => ['nullable', 'string', 'max:80'],
            'category' => ['required', 'string', 'max:80'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'expired_at' => ['nullable', 'date'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data) {
            $chemical = Chemical::create($data);

            if ((float) $chemical->stock_qty > 0) {
                ChemicalStockLog::create([
                    'chemical_id' => $chemical->id,
                    'user_id' => Auth::id(),
                    'type' => 'in',
                    'quantity' => $chemical->stock_qty,
                    'stock_before' => 0,
                    'stock_after' => $chemical->stock_qty,
                    'reference' => 'INIT-' . $chemical->code,
                    'notes' => 'Stok awal bahan kimia baru',
                ]);
            }

            ActivityNoteService::record(
                'aktivitas',
                'Bahan Kimia Ditambahkan: ' . $chemical->name,
                'Kode ' . $chemical->code . ', Stok awal ' . $chemical->stock_qty . ' ' . $chemical->unit . ', Harga Rp ' . number_format((float) $chemical->unit_price, 0, ',', '.'),
                'chemicals',
                $chemical->id
            );
        });

        return response()->redirectToRoute('chemicals.index')->with('success', 'Data bahan kimia berhasil ditambahkan.');
    }

    public function edit(Chemical $chemical): View
    {
        if (!Auth::user()?->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat mengubah data bahan kimia.');
        }

        return view('chemicals.edit', compact('chemical'));
    }

    public function update(Request $request, Chemical $chemical): RedirectResponse
    {
        if (!Auth::user()?->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat mengubah data bahan kimia.');
        }
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:chemicals,code,' . $chemical->id],
            'name' => ['required', 'string', 'max:255'],
            'formula' => ['nullable', 'string', 'max:80'],
            'category' => ['required', 'string', 'max:80'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'expired_at' => ['nullable', 'date'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $chemical->update($data);

        return response()->redirectToRoute('chemicals.index')->with('success', 'Data bahan kimia ' . $chemical->name . ' berhasil diperbarui.');
    }

    public function destroy(Chemical $chemical): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403);
        }

        $name = $chemical->name;
        $chemical->delete();

        return response()->redirectToRoute('chemicals.index')->with('success', 'Bahan kimia "' . $name . '" dihapus.');
    }

    public function logs(): View
    {
        if (!Auth::user()?->isStaff()) {
            abort(403, 'Menu Stok Bahan Kimia tidak dapat diakses oleh Mahasiswa.');
        }

        $logs = ChemicalStockLog::with(['chemical', 'user'])->latest()->paginate(20);
        return view('chemicals.logs', compact('logs'));
    }

    public function exportExcel()
    {
        if (!Auth::user()?->isStaff()) {
            abort(403, 'Menu Stok Bahan Kimia tidak dapat diakses oleh Mahasiswa.');
        }

        return Excel::download(new ChemicalsExport(), 'stok-bahan-kimia-soillab-' . date('Ymd') . '.xlsx');
    }
}
