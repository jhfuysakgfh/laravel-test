<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ExceptionInterface;

class ChatAttachmentScanner
{
    public function __construct(private ContactSharing $contactSharing) {}

    public function checkDocument(UploadedFile $file): void
    {
        $path = $file->getPathname();
        $scanner = config('chat-attachments.scanner');
        if (! $scanner) {
            throw ValidationException::withMessages(['document' => 'Attachment scanning is unavailable. Send a text message instead.']);
        }

        try {
            $scan = Process::timeout(20)->run([$scanner, '--no-summary', '--fail-if-cvd-older-than=3', $path]);
            if ($scan->exitCode() === 1) {
                throw ValidationException::withMessages(['document' => 'This attachment failed the malware check.']);
            }
            if (!$scan->successful()) {
                throw ValidationException::withMessages(['document' => 'The malware check could not be completed.']);
            }
        } catch (ExceptionInterface $exception) {
            throw ValidationException::withMessages(['document' => 'Attachment scanning could not be completed.']);
        }

        $text = file_get_contents($path);
        if ($text === false || !mb_check_encoding($text, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text)) {
            throw ValidationException::withMessages(['document' => 'Upload a UTF-8 plain-text document.']);
        }
        if ($this->contactSharing->detect($text) !== null) {
            throw ValidationException::withMessages(['document' => 'Remove contact details and external links from the attachment.']);
        }
    }
}
