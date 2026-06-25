# Laravel Filament 5 Boilerplate

Setup Filament 5 + Shield + custom theme dalam satu jalan.

---

## Cara Pake

```bash
# 1. Buat project Laravel dulu
composer create-project laravel/laravel nama-project

# 2. Masuk folder + install package
cd nama-project
composer require robbyfebrian/laravel-filament5-boilerplate

# 3. Setup
php artisan filament5:setup

# 4. Jalanin
make serve
```

Buka http://localhost:8000/admin — langsung login.

---

## Yang Didapet

| Item | Lokasi |
|------|--------|
| AdminPanelProvider | `app/Providers/Filament/AdminPanelProvider.php` |
| User model (FilamentUser + HasRoles) | `app/Models/User.php` |
| PermissionSeeder (4 roles) | `database/seeders/PermissionSeeder.php` |
| DatabaseSeeder (3 demo users) | `database/seeders/DatabaseSeeder.php` |
| Service Layer | `app/Services/BaseService.php` + `Example/` |
| Custom Theme CSS | `resources/css/filament/admin/theme.css` |
| Coding Conventions | `AGENTS.md` |
| Makefile | `Makefile` |

---

## Akun Demo

| Email | Password | Role |
|-------|----------|------|
| admin@example.com | password | Super Admin |
| admin2@example.com | password | Admin |
| editor@example.com | password | Editor |

---

## Command

| Command | Fungsi |
|---------|--------|
| `php artisan filament5:setup` | Setup boilerplate |
| `php artisan filament5:setup --fresh` | Ulang dari awal (overwrite) |
| `php artisan filament5:setup --fast` | Skip composer, setup file doang |
| `make serve` | Jalanin dev server |
| `make reset` | Reset DB + seed ulang |
| `make resource` | Buat resource baru (interactive) |
| `make shield` | Generate Shield permissions |
| `make cache` | Clear cache |

---

## Service Layer

```
app/Services/
├── BaseService.php         # Base class
├── Example/                # Contoh domain
│   └── ExampleService.php
└── {Domain}/               # Domain kamu
    └── {Domain}Service.php
```

Baca `AGENTS.md` buat panduan lengkap.

---

## Custom Theme CSS

Utility classes siap pake — gak perlu override manual:

| Class | Buat |
|-------|------|
| `.fi-gradient-btn` | Tombol gradient |
| `.fi-brand-badge` | Badge brand |
| `.fi-card-frosted` | Card blur |
| `.fi-card-noise` | Card noise texture |
| `.fi-text-gradient` | Teks gradient |
| `.fi-status-dot--active` | Status dot |

---

## License

MIT
