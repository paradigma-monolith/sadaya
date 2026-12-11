<?php

namespace App\Support;

class ChatStickerCatalog
{
    /**
     * Allowed Live Chat sticker codes synced with resources/js/utils/chatStickers.js.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        return [
            'siap-laksana',
            'dokumen-clear',
            'pesawat-clear',
            'kapal-sandar',
            'siaga-medis',
            'cek-lapangan',
            'terima-kasih',
            'ok-sip',
            'mohon-pantau',
            'on-the-way',
            'urgent-cek',
            'selesai-baik',
            'jempol',
            'tepuk-tangan',
            'semangat',
            'salam-sehat',
            'kopi-siaga',
            'target-tercapai',
        ];
    }

    public static function isValid(?string $code): bool
    {
        return $code !== null && in_array($code, self::codes(), true);
    }
}
