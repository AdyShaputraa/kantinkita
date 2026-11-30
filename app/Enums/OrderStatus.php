<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Diproses = 'diproses';
    case SiapDiambil = 'siap_diambil';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => __('Menunggu Konfirmasi'),
            self::Diproses => __('Diproses'),
            self::SiapDiambil => __('Siap Diambil'),
            self::Selesai => __('Selesai'),
            self::Dibatalkan => __('Dibatalkan'),
        };
    }

    public function isActive(): bool
    {
        return ! $this->isTerminal();
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Selesai, self::Dibatalkan], true);
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::MenungguKonfirmasi => in_array($target, [self::Diproses, self::Dibatalkan], true),
            self::Diproses => $target === self::SiapDiambil,
            self::SiapDiambil => $target === self::Selesai,
            self::Selesai, self::Dibatalkan => false,
        };
    }
}
