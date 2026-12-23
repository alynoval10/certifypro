<?php

namespace App\Livewire\Backups;

use App\Support\NotifiesUsers;
use App\Services\DatabaseBackupService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use RuntimeException;

class Index extends Component
{
    use NotifiesUsers;

    public function createBackup(DatabaseBackupService $backups): void
    {
        try {
            $filename = $backups->create();
            $this->toastSuccess('Backup berhasil dibuat: '.$filename);
        } catch (\Throwable $exception) {
            report($exception);
            $this->toastError($exception instanceof RuntimeException ? $exception->getMessage() : 'Backup gagal dibuat. Periksa log aplikasi.');
        }
    }

    public function restoreBackup(string $filename, DatabaseBackupService $backups): void
    {
        try {
            $safetyBackup = $backups->restore($filename);
            $this->toastSuccess('Database dipulihkan. Salinan database sebelum pemulihan tersimpan sebagai '.$safetyBackup.'.');
        } catch (\Throwable $exception) {
            report($exception);
            $this->toastError($exception instanceof RuntimeException ? $exception->getMessage() : 'Pemulihan gagal. Periksa log aplikasi.');
        }
    }

    public function downloadBackup(string $filename, DatabaseBackupService $backups)
    {
        try {
            $path = $backups->pathFor($filename);
            abort_unless(is_file($path), 404);

            return Storage::disk('local')->download('backups/database/'.$filename);
        } catch (RuntimeException) {
            abort(404);
        }
    }

    public function render(DatabaseBackupService $backups): View
    {
        return view('livewire.backups.index', [
            'backups' => $backups->all(),
            'databaseDriver' => config('database.default'),
        ])->layout('layouts.app', ['title' => 'Backup data', 'breadcrumb' => 'Backup data']);
    }
}
