<?php

namespace App\Http\Requests\Tickets;

final class AttachmentRules
{
    public const MAX_FILES = 5;

    public const MAX_KILOBYTES = 5120;

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => [
                'file',
                'max:'.self::MAX_KILOBYTES,
                // Images, documents and logs; no executables or HTML.
                'mimes:jpg,jpeg,png,gif,webp,pdf,txt,log,csv,docx,xlsx,zip',
            ],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return ['attachments' => 'Anhänge', 'attachments.*' => 'Anhang'];
    }
}
