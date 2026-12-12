<?php

namespace App\Services;

class ContactSharing
{
    public function detectCaption(string $text): ?string
    {
        if (preg_match('/\b(?:zero|oh|one|two|three|four|five|six|seven|eight|nine)(?:[\s,.\p{Pd}]+(?:zero|oh|one|two|three|four|five|six|seven|eight|nine)){8,}\b/iu', $text)) {
            return 'spoken phone-like number';
        }

        return $this->detect($text);
    }

    public function detect(string $text): ?string
    {
        $text = mb_convert_kana($text, 'as');
        $text = preg_replace('/[\p{Cf}\x{00AD}]/u', '', $text);
        $text = preg_replace('/\s*(?:\[\s*dot\s*\]|\(\s*dot\s*\)|\[\.\]|\(\.\)|\bdot\b)\s*/iu', '.', $text);
        $text = preg_replace('/\s*(?:\[\s*at\s*\]|\(\s*at\s*\)|\[@\]|\(@\))\s*/iu', '@', $text);

        if (preg_match('/(?<![\p{L}\p{N}])(?:[\p{L}\p{N}._+%-]+\s*@\s*[\p{L}\p{N}-]+\s*\.\s*[\p{L}]{2,}|@[\p{L}\p{N}_][\p{L}\p{N}_.-]{1,})/iu', $text)) {
            return 'contact address or handle';
        }

        if (preg_match('~(?:\b(?:https?|ftp|hxxps?)\s*:\s*[/\\\\]{2}|\bwww\s*\.|
            (?<![\p{L}\p{N}-])[\p{L}\p{N}][\p{L}\p{N}-]*\s*\.\s*(?:com|org|net|edu|gov|in|uk|io|ai|me|co|ly|app|info|xyz|to|gg|link|be|chat|social|tv|us)(?![\p{L}\p{N}-]))~iux', $text)) {
            return 'external link';
        }

        if (preg_match('/\b(?:whats[\s._-]*app|instagram|insta|facebook|telegram|snapchat|discord|signal|fb)\b\s*(?:id\b|username\b|handle\b|number\b|:)|\b(?:message|text|dm|add|follow|contact|find|reach)\s+me\s+(?:on|via)\s+(?:whats[\s._-]*app|instagram|insta|facebook|telegram|snapchat|discord|signal|fb)\b/iu', $text)) {
            return 'off-platform contact';
        }

        if (preg_match('/(?<!\p{Nd})(?:\+\s*)?\p{Nd}(?:[\s().\p{Pd}]*\p{Nd}){8,}(?!\p{Nd})/u', $text)) {
            return 'phone-like number';
        }

        return null;
    }
}
