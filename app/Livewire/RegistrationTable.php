<?php

namespace App\Livewire;

use App\Models\LabRegistration;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class RegistrationTable extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    protected $paginationTheme = 'bootstrap';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();

        $query = LabRegistration::with(['student', 'labRoom', 'plpApprover', 'kpsApprover', 'invoice', 'clearanceForm'])
            ->latest();

        if ($user && $user->role === 'mahasiswa') {
            $query->where('user_id', $user->id);
        }

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('registration_code', 'like', $term)
                    ->orWhere('student_name', 'like', $term)
                    ->orWhere('student_nim', 'like', $term)
                    ->orWhere('university', 'like', $term)
                    ->orWhere('research_title', 'like', $term)
                    ->orWhere('sample_type', 'like', $term);
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        return view('livewire.registration-table', [
            'registrations' => $query->paginate(10),
            'statuses' => LabRegistration::STATUS_META,
        ]);
    }
}
