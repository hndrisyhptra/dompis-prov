<?php

namespace App\Services\Sheets;

class IndihomeSheetSource
{
    public static function spreadsheetId(): ?string
    {
        $value = config('olo.indihome.spreadsheet_id');
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        if (preg_match('/\A[a-zA-Z0-9_-]{10,200}\z/', $value)) {
            return $value;
        }

        return preg_match('~\Ahttps://docs\.google\.com/spreadsheets/(?:u/[0-9]+/)?d/([a-zA-Z0-9_-]{10,200})(?:[/?#]|\z)~', $value, $matches)
            ? $matches[1] : null;
    }

    public static function sheetName(): string
    {
        $name = config('olo.indihome.sheet_name');

        return is_string($name) ? trim($name) : '';
    }

    public static function configurationError(): ?string
    {
        return match (true) {
            self::spreadsheetId() === null => 'INDIHOME_SPREADSHEET_ID belum valid. Isi dengan ID atau URL Google Sheets, lalu muat ulang konfigurasi Laravel dan worker.',
            self::sheetName() === '' => 'INDIHOME_SHEET_NAME belum diisi. Masukkan nama tab sumber IndiHome.',
            default => null,
        };
    }
}
