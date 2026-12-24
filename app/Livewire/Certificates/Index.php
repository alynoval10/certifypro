<?php

namespace App\Livewire\Certificates;

use App\Support\NotifiesUsers;
use App\Models\Certificate;
use App\Models\Company;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use NotifiesUsers;

    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    public string $companyFilter = '';

    /** @var list<int|string> */
    public array $selectedIds = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCompanyFilter(): void
    {
        $this->resetPage();
        $this->selectedIds = [];
    }

    public function printCompanyCertificates(): mixed
    {
        if (! ctype_digit($this->companyFilter) || ! Company::query()->whereKey((int) $this->companyFilter)->exists()) {
            $this->toastWarning('Pilih mitra DUDI terlebih dahulu.');

            return null;
        }

        $ids = Certificate::query()
            ->whereHas('internship', fn (Builder $internships) => $internships
                ->where('company_id', (int) $this->companyFilter)
                ->where('academic_year_id', AcademicPeriod::yearId())
                ->where('semester', AcademicPeriod::semester()))
            ->where('status', 'issued')
            ->latest('issued_at')->latest('id')
            ->limit(200)
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->all();

        if ($ids === []) {
            $this->toastWarning('DUDI ini belum memiliki sertifikat terbit pada tahun ajaran dan semester aktif.');

            return null;
        }

        return redirect()->route('certificates.print-batch', ['ids' => implode(',', $ids)]);
    }

    public function updatedSelectedIds(): void
    {
        $this->selectedIds = array_values(array_unique(array_map('strval', $this->selectedIds)));

        if (count($this->selectedIds) > 200) {
            $this->selectedIds = array_slice($this->selectedIds, 0, 200);
            $this->toastWarning('Cetak massal dibatasi 200 sertifikat per sekali cetak.');
        }
    }

    public function toggleAllCertificates(): void
    {
        $query = $this->filteredCertificates()->where('status', 'issued');
        $totalIssued = (clone $query)->count();
        $eligibleIds = $query->latest('issued_at')->latest('id')->limit(200)->pluck('id')->map(fn ($id): string => (string) $id)->all();
        $selectedIds = array_map('strval', $this->selectedIds);

        if ($eligibleIds !== [] && array_diff($eligibleIds, $selectedIds) === []) {
            $this->selectedIds = [];

            return;
        }

        $this->selectedIds = $eligibleIds;
        if ($totalIssued > 200) {
            $this->toastWarning('Cetak massal dibatasi 200 sertifikat. Dipilih 200 sertifikat terbit terbaru dari '.$totalIssued.' hasil.');
        }
    }

    public function clearSelection(): void
    {
        $this->selectedIds = [];
    }

    public function delete(int $certificateId): void
    {
        $certificate = $this->filteredCertificates()->findOrFail($certificateId);
        $certificateNumber = $certificate->certificate_number;
        $certificate->delete();

        $this->selectedIds = array_values(array_diff(array_map('strval', $this->selectedIds), [(string) $certificateId]));
        $this->resetPage();
        $this->toastSuccess('Sertifikat '.$certificateNumber.' berhasil dihapus.');
    }

    public function deleteSelected(): void
    {
        $ids = collect($this->selectedIds)
            ->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->take(200)
            ->all();

        if ($ids === []) {
            return;
        }

        $deletedCount = $this->filteredCertificates()->whereKey($ids)->delete();
        $this->selectedIds = [];
        $this->resetPage();
        $this->toastSuccess($deletedCount.' sertifikat berhasil dihapus.');
    }

    public function render(): View
    {
        $certificates = $this->filteredCertificates()
            ->with(['internship.student', 'internship.company'])
            ->latest('issued_at')->latest('id')->paginate(12);
        $eligibleIds = $this->filteredCertificates()
            ->where('status', 'issued')
            ->latest('issued_at')->latest('id')->limit(200)
            ->pluck('id')->map(fn ($id): string => (string) $id)->all();
        $totalIssued = $this->filteredCertificates()->where('status', 'issued')->count();
        $selectedIds = array_map('strval', $this->selectedIds);

        return view('livewire.certificates.index', [
            'certificates' => $certificates,
            'allSelectableIdsSelected' => $eligibleIds !== [] && array_diff($eligibleIds, $selectedIds) === [],
            'selectableCount' => count($eligibleIds),
            'totalIssued' => $totalIssued,
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
        ])->layout('layouts.app', ['title' => 'Sertifikat', 'breadcrumb' => 'Sertifikat']);
    }

    private function filteredCertificates(): Builder
    {
        $search = trim($this->search);

        return Certificate::query()
            ->whereHas('internship', fn (Builder $internships) => $internships->where('academic_year_id', AcademicPeriod::yearId())->where('semester', AcademicPeriod::semester()))
            ->when($this->companyFilter !== '' && ctype_digit($this->companyFilter), fn (Builder $query) => $query->whereHas('internship', fn (Builder $internships) => $internships->where('company_id', (int) $this->companyFilter)))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $scope) use ($search): void {
                    $scope->where('certificate_number', 'like', "%{$search}%")
                        ->orWhereHas('internship.student', fn (Builder $students) => $students->where('name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($this->statusFilter, ['issued', 'revoked'], true), fn (Builder $query) => $query->where('status', $this->statusFilter));
    }
}
