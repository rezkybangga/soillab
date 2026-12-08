<?php

namespace App\Livewire;

use App\Models\Chemical;
use App\Models\ChemicalStockLog;
use App\Services\ActivityNoteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ChemicalInventoryTable extends Component
{
    use WithPagination;

    public string $search = '';
    public string $category = '';
    public bool $onlyLowStock = false;

    public ?int $adjustId = null;
    public string $adjustName = '';
    public string $adjustUnit = '';
    public string $adjustType = 'in';
    public string $adjustQty = '';
    public string $adjustRef = '';
    public string $adjustNotes = '';

    protected $paginationTheme = 'bootstrap';

    public function mount(): void
    {
        if (!Auth::user()?->isStaff()) {
            abort(403, 'Menu Stok Bahan Kimia tidak dapat diakses oleh Mahasiswa.');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategory(): void
    {
        $this->resetPage();
    }

    public function updatingOnlyLowStock(): void
    {
        $this->resetPage();
    }

    public function openAdjust(int $id, string $type = 'in'): void
    {
        if (!Auth::user()?->canManageLabData()) {
            abort(403, 'Mahasiswa hanya dapat melihat stok bahan kimia.');
        }

        $chem = Chemical::findOrFail($id);
        $this->adjustId = $chem->id;
        $this->adjustName = $chem->name . ' (' . $chem->code . ')';
        $this->adjustUnit = $chem->unit;
        $this->adjustType = $type;
        $this->adjustQty = '';
        $this->adjustRef = '';
        $this->adjustNotes = '';
    }

    public function closeAdjust(): void
    {
        $this->adjustId = null;
    }

    public function saveAdjust(): void
    {
        if (!Auth::user()?->canManageLabData()) {
            abort(403, 'Mahasiswa tidak diperbolehkan mengubah stok bahan kimia.');
        }

        $this->validate([
            'adjustId' => ['required', 'exists:chemicals,id'],
            'adjustType' => ['required', 'in:in,out'],
            'adjustQty' => ['required', 'numeric', 'min:0.01'],
        ]);

        $chem = Chemical::findOrFail($this->adjustId);
        $qty = (float) $this->adjustQty;

        if ($this->adjustType === 'out' && $qty > (float) $chem->stock_qty) {
            $this->addError('adjustQty', 'Jumlah keluar melebihi stok tersedia (' . $chem->stock_qty . ' ' . $chem->unit . ').');
            return;
        }

        DB::transaction(function () use ($chem, $qty) {
            $before = (float) $chem->stock_qty;
            $after = $this->adjustType === 'in' ? $before + $qty : $before - $qty;

            $chem->update(['stock_qty' => $after]);

            ChemicalStockLog::create([
                'chemical_id' => $chem->id,
                'user_id' => Auth::id(),
                'type' => $this->adjustType,
                'quantity' => $qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'reference' => $this->adjustRef ?: strtoupper($this->adjustType) . '-' . date('YmdHis'),
                'notes' => $this->adjustNotes ?: 'Penyesuaian stok cepat oleh ' . Auth::user()?->name,
            ]);

            ActivityNoteService::record(
                'aktivitas',
                'Mutasi Stok Kimia: ' . $chem->name,
                ($this->adjustType === 'in' ? 'Penambahan +' : 'Pemakaian -') . $qty . ' ' . $chem->unit . '. Stok akhir: ' . $after . ' ' . $chem->unit . '.',
                'chemicals',
                $chem->id
            );
        });

        $this->adjustId = null;
        session()->flash('success', 'Stok bahan kimia ' . $chem->name . ' berhasil diperbarui.');
    }

    public function render()
    {
        $query = Chemical::orderBy('code');

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('formula', 'like', $term)
                    ->orWhere('storage_location', 'like', $term);
            });
        }

        if ($this->category !== '') {
            $query->where('category', $this->category);
        }

        if ($this->onlyLowStock) {
            $query->whereColumn('stock_qty', '<=', 'min_stock');
        }

        $allChemicals = Chemical::all();

        return view('livewire.chemical-inventory-table', [
            'chemicals' => $query->paginate(12),
            'categories' => Chemical::select('category')->distinct()->orderBy('category')->pluck('category'),
            'lowStockCount' => $allChemicals->filter->isLowStock()->count(),
            'totalValuation' => $allChemicals->sum->totalValue(),
        ]);
    }
}
