<?php

namespace App\Support;

class IndihomeColumns
{
    public const HEADERS = [
        'NO', 'WONUM', 'CRMORDERTYPE', 'REGIONAL LAMA', 'DATEL BARU', 'STO', 'SCORDERNO', 'PACKAGE_NAME',
        'SERVICENUM', 'NCLI', 'FLAG_ORDER', 'CUSTOMER_NAME', 'CUSTOMER_ADDRESS', 'NO_HP', 'LATITUDE_INS',
        'LONGITUDE_INS', 'DATECREATED', 'TGL_MANJA', 'KETERANGAN_PI', 'FLAG_WSA', 'STATUS_TASK', 'TGL_PI_AWAL',
        'TGL_PI_AKHIR', 'AMCREW', 'PRODUCT', 'TGL_FALLOUT_AKHIR', 'CHIEF_CODE', 'CHIEF_NAME', 'STATUS',
        'STATUSDATE', 'ERRORCODE_AKHIR', 'SUBERRORCODE_AKHIR', 'ENGINEERMEMO_AKHIR', 'OWNERGROUP', 'MEASUREMENT',
        'ODP_NAME', 'CATATAN_TEKNISI', 'TIKET_ID',
    ];

    public const PRIVATE_FIELDS = [
        'servicenum', 'ncli', 'customer_name', 'customer_address', 'no_hp', 'latitude_ins', 'longitude_ins',
        'keterangan_pi', 'engineermemo_akhir', 'catatan_teknisi',
    ];

    public static function name(string $header): string
    {
        return strtolower(str_replace(' ', '_', $header));
    }
}
