<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use App\Models\TenantUser;
use RuntimeException;

/** Tenant semasa untuk permintaan ini. Ditetapkan HANYA oleh middleware selepas keahlian disahkan. */
class TenantContext
{
    private ?Tenant $tenant = null;

    private ?TenantUser $membership = null;

    private ?array $permissions = null;

    public function set(Tenant $tenant, ?TenantUser $membership = null, ?array $permissions = null): void
    {
        $this->tenant = $tenant;
        $this->membership = $membership;
        $this->permissions = $permissions;
    }

    /** Akses sokongan Super Admin (tiada keahlian): kebenaran baca terhad sahaja. */
    public function isSupportAccess(): bool
    {
        return $this->tenant !== null && $this->membership === null && $this->permissions !== null;
    }

    public function clear(): void
    {
        $this->tenant = $this->membership = null;
        $this->permissions = null;
    }

    /**
     * Jalankan kerja bagi pihak satu tenant tanpa memerlukan permintaan HTTP.
     *
     * Digunakan oleh webhook bayaran, cron dan pekerja baris gilir — di sana
     * tiada pengguna log masuk, jadi TenantContext kosong dan model yang guna
     * `BelongsToTenant` akan menolak penciptaan rekod (atau menapis semua baris).
     * Keadaan asal dipulihkan selepas kerja selesai, termasuk jika ia membaling.
     *
     * @template T
     * @param  callable():T  $kerja
     * @return T
     */
    public function runAs(Tenant $tenant, callable $kerja): mixed
    {
        $asal = [$this->tenant, $this->membership, $this->permissions];

        $this->set($tenant);

        try {
            return $kerja();
        } finally {
            [$this->tenant, $this->membership, $this->permissions] = $asal;
        }
    }

    public function has(): bool
    {
        return $this->tenant !== null;
    }

    public function tenant(): Tenant
    {
        return $this->tenant ?? throw new RuntimeException('Tiada tenant aktif.');
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function membership(): ?TenantUser
    {
        return $this->membership;
    }

    /** Kunci kebenaran pengguna dalam tenant ini. */
    public function permissions(): array
    {
        if ($this->permissions !== null) {
            return $this->permissions;
        }
        if (! $this->membership) {
            return $this->permissions = [];
        }

        // OAM: warisan peranan, kebenaran ditolak & tamat tempoh keahlian dikira di satu tempat.
        return $this->permissions = app(\App\Services\AccessService::class)->permissionsFor($this->membership);
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
