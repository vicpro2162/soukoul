<?php

namespace App\Services\Admissions;

use App\Models\AdmissionApplication;
use App\Models\AdmissionAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AttachmentStorageService
{
    /**
     * @param  array<int, array{type: string, file: UploadedFile}>  $files
     */
    public function store(
        AdmissionApplication $application,
        array $files,
        ?User $uploader,
        bool $requestedResponse,
    ): void {
        $storedPaths = [];
        $databaseWriteCompleted = false;

        try {
            DB::transaction(function () use ($application, $files, $uploader, $requestedResponse, &$storedPaths): void {
                foreach ($files as $item) {
                    $file = $item['file'];
                    $path = $file->store('admissions/'.$application->id, 'local');

                    if ($path === false) {
                        throw new RuntimeException('Le stockage privé de la pièce jointe a échoué.');
                    }

                    $storedPaths[] = $path;

                    AdmissionAttachment::create([
                        'admission_application_id' => $application->id,
                        'uploaded_by_user_id' => $uploader?->id,
                        'type' => $item['type'],
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => $this->safeOriginalName($file),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                        'is_requested_response' => $requestedResponse,
                    ]);
                }
            });

            $databaseWriteCompleted = true;
        } finally {
            if (! $databaseWriteCompleted) {
                Storage::disk('local')->delete($storedPaths);
            }
        }
    }

    private function safeOriginalName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'document';

        return mb_substr($name, 0, 255);
    }
}
