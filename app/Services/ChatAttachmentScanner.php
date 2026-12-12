<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ExceptionInterface;

class ChatAttachmentScanner
{
    public function __construct(private ContactSharing $contactSharing) {}

    public function check(UploadedFile $file, string $field): void
    {
        $path = $file->getPathname();
        $scanner = config('chat-attachments.scanner');
        $ocr = config('chat-attachments.ocr');
        if (!$scanner || ($field === 'image' && !$ocr)) {
            throw ValidationException::withMessages([$field => 'Attachment scanning is unavailable. Send a text message instead.']);
        }

        try {
            $scan = Process::timeout(20)->run([$scanner, '--no-summary', '--fail-if-cvd-older-than=3', $path]);
            if ($scan->exitCode() === 1) {
                throw ValidationException::withMessages([$field => 'This attachment failed the malware check.']);
            }
            if (!$scan->successful()) {
                throw ValidationException::withMessages([$field => 'The malware check could not be completed.']);
            }

            if ($field === 'image') {
                $result = Process::timeout(15)->run([$ocr, $path, 'stdout']);
                if (!$result->successful()) {
                    throw ValidationException::withMessages([$field => 'The photo could not be checked for contact details.']);
                }
                $text = $result->output();
            } else {
                $text = file_get_contents($path);
                if ($text === false || !mb_check_encoding($text, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text)) {
                    throw ValidationException::withMessages([$field => 'Upload a UTF-8 plain-text document.']);
                }
            }
        } catch (ExceptionInterface $exception) {
            throw ValidationException::withMessages([$field => 'Attachment scanning could not be completed.']);
        }

        if ($this->contactSharing->detect($text) !== null) {
            throw ValidationException::withMessages([$field => 'Remove contact details and external links from the attachment.']);
        }
    }
}
