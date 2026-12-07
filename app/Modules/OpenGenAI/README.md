# OpenGenAI

Enjin generatif pelbagai provider (teks/imej/video/audio). Berasal daripada https://github.com/Anil-matcha/Open-Generative-AI

## Struktur

```
app/Modules/OpenGenAI/
├── <Modul>ServiceProvider.php
├── config/                       # Konfigurasi modul
├── Models/                       # Model Eloquent (dengan BelongsToTenant)
├── Services/                    # Logik domain
├── Http/Controllers/             # API controller
├── routes/api.php                # Laluan API (middleware perm + tenant)
└── database/migrations/          # Migrasi jadual modul
```

## Konfigurasi imej platform

| Kunci | Env | Lalai | Maksud |
|---|---|---|---|
| `open_gen_ai.replicate_api_key` | `REPLICATE_API_KEY` | — | Kunci platform, dibaca dari config sahaja (tidak disimpan dalam DB) |
| `open_gen_ai.image_model` | `OPEN_GEN_AI_IMAGE_MODEL` | `black-forest-labs/flux-schnell` | Model Replicate untuk imej |
| `open_gen_ai.image.monthly_cap` | `OPEN_GEN_AI_IMAGE_MONTHLY_CAP` | `200` | Had job imej setiap tenant setiap bulan |
| `open_gen_ai.image.cost_rm` | `OPEN_GEN_AI_IMAGE_COST_RM` | `0.05` | Kos rata setiap imej (RM) |
| `open_gen_ai.image.formats` | — | `ig_post`, `story`, `fb_link` | Nisbah & saiz setiap format |

Migrasi `2026_11_08_000200_seed_platform_image_provider.php` mencipta provider
"Replicate (platform)" bagi setiap tenant **hanya** jika `REPLICATE_API_KEY`
ditetapkan. Provider itu menyimpan `api_key = null`; adapter menggunakan kunci
platform melalui `GenAiProvider::kunciBerkesan()`.

## API

Prefix: `/api/v1/<prefix>`

Semua laluan dilindungi middleware `perm:<modul>.<tindakan>` dan `tenant`.

Lihat dokumentasi penuh: [docs/INTEGRASI-SUMBER-TERBUKA.md](../../../docs/INTEGRASI-SUMBER-TERBUKA.md)

