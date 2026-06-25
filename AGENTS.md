# Filament 5 Boilerplate — Coding Conventions

This project follows the conventions used in **OWL Tracer**.

---

## 1. Filament Resource Structure

```
app/Filament/Resources/{Domain}/
├── {Domain}Resource.php       # Config: model, nav, form(), infolist(), table()
├── Pages/
│   ├── Create{Domain}.php
│   ├── Edit{Domain}.php
│   ├── List{Domain}.php
│   └── View{Domain}.php
├── Schemas/
│   ├── {Domain}Form.php       # Static configure(Schema): Schema
│   └── {Domain}Infolist.php   # Static configure(Schema): Schema
└── Tables/
    └── {Domain}sTable.php     # Static configure(Table): Table
```

### Resource class

- Delegates `form()` / `infolist()` / `table()` to dedicated classes.
- Navigation group via `navigationGroup`, sort by `navigationSort`.
- Localized labels via `modelLabel` / `pluralModelLabel`.

```php
class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;
    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationGroup = 'Events';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return CampaignForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CampaignInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampaignsTable::configure($table);
    }
}
```

---

## 2. Form Schemas

- One static `configure(Schema $schema): Schema` method.
- Sections grouped by domain logic, labeled in **Bahasa Indonesia**.
- Each Section has:
  - `->description()` explaining purpose
  - `->icon()` for visual context
  - `->columns(N)` for layout
  - `->columnSpanFull()` unless inside a grid
- `visible()` on sections for conditional display using `Get` utility.
- `live()` on selects that affect other fields, with `Set` in `afterStateUpdated`.
- Helper text (Indonesian) explaining field purpose.
- Validation messages in **Bahasa Indonesia**.

```php
Section::make('Judul Section')
    ->description('Penjelasan singkat')
    ->icon('heroicon-o-academic-cap')
    ->columns(2)
    ->columnSpanFull()
    ->visible(fn (Get $get): bool => $get('type') === 'something')
    ->schema([
        TextInput::make('field')
            ->label('Nama Field')
            ->required()
            ->placeholder('Contoh: isi field')
            ->helperText('Penjelasan tambahan')
            ->validationMessages([
                'required' => 'Field wajib diisi.',
            ]),

        Select::make('relation')
            ->relationship('relation', 'name')
            ->native(false)->searchable()->preload()
            ->live()
            ->afterStateUpdated(fn (Set $set) => $set('other', null)),
    ]),
```

---

## 3. Table Schemas

- One static `configure(Table $table): Table` method.
- Columns use `label()` in Indonesian.
- Filters for status/type with `SelectFilter`.
- Actions on table rows (Edit, View) + bulk delete.

```php
class CampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('campaign_type')
                    ->label('Jenis')
                    ->badge(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('campaign_type')
                    ->options([...]),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
```

---

## 4. Infolist (Detail View)

- One static `configure(Schema $schema): Schema` method.
- Sections matching form sections for consistency.
- `TextEntry` with `->badge()` for status/type fields.
- `IconEntry` with `->boolean()` for active/inactive.
- Labels in Indonesian, placeholder for null values.

```php
TextEntry::make('name')->label('Nama')->placeholder('-'),
IconEntry::make('is_active')->label('Aktif')->boolean(),
```

---

## 5. Service Layer

### Directory Structure

```
app/Services/{Domain}/
├── {Domain}Service.php        # Main service class
├── ...support classes
```

### Conventions

- Business logic lives in Services, not Controllers or Filament Pages.
- Constructor injection for dependencies (other services).
- Returns arrays or typed objects (not Eloquent collections outside repository boundaries).
- Thin controllers — one method call to service, handle exception.

```php
class TraceabilityService
{
    public function __construct(
        private readonly TimelineCardBuilder $cardBuilder,
    ) {}

    public function forQrCode(string $qrCodeId): array
    {
        // Business logic here
    }
}
```

### Example Services from OWL Tracer

| Service | Domain | Responsibility |
|---------|--------|----------------|
| `TraceabilityService` | Trace | Full container trace timeline |
| `ScanEventWriter` | Trace | Write scan events atomically |
| `ContainerStateMachine` | Trace | Container state transitions |
| `QrGeneratorService` | QrCode | Generate QR codes |
| `StatsService` | Dashboard | Dashboard statistics aggregation |
| `CampaignResolverService` | Campaign | Resolve campaign rules per scan |
| `VoucherRedemptionService` | Campaign | Voucher redemption logic |
| `DistributorPointService` | Distributor | Point calculation & tracking |
| `DistributorLuckyRewardService` | Distributor | Lucky draw weighted random picks |
| `CustodyTransferService` | Custody | Chain of custody transfers |
| `BatchService` | Batch | Batch CRUD operations |
| `ImportRunExecutor` | Import | CSV/Excel import pipeline |

---

## 6. Enums

- Backed enums (`string`) with `label()` for display in UI.
- Located in `app/Enums/`.

```php
<?php

namespace App\Enums;

enum CampaignTargetType: string
{
    case Product = 'product';
    case ProductVariant = 'product_variant';
    case ProductBatch = 'product_batch';
    case QrCode = 'qr_code';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produk',
            self::ProductVariant => 'Varian Produk',
            self::ProductBatch => 'Batch Produk',
            self::QrCode => 'QR Code',
        };
    }
}
```

---

## 7. Navigation Groups Convention

Use `navigationGroup` constants in `AdminPanelProvider`:

```php
NavigationGroup::make('Master Data')
    ->icon('heroicon-o-database'),
NavigationGroup::make('Events')
    ->icon('heroicon-o-megaphone'),
NavigationGroup::make('Operations')
    ->icon('heroicon-o-cog-6-tooth'),
NavigationGroup::make('Reports')
    ->icon('heroicon-o-chart-bar'),
NavigationGroup::make('Settings')
    ->icon('heroicon-o-cog')
    ->collapsed(),
```

---

## 8. Model Conventions

- `protected $fillable` with all DB columns.
- `protected $casts` for type casting (boolean, datetime, array).
- `FilamentUser` contract with `canAccessPanel()` checking `is_active`.
- `HasRoles` from Spatie Permission.

```php
class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'is_active'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }
}
```

---

## 9. Theme Customization

Kustomisasi tampilan Admin Panel cukup edit **satu file**:  
`resources/css/filament/admin/theme.css`

### Cara Kerja

Theme CSS di-boilerplate ini cuma berisi **class hooks kosong** — komentar + selector doang, **tanpa nilai styling**. Tugas kamu tinggal isi nilai warna, font, shadow sesuai brand.

### Class Hooks yang Tersedia

File theme.css udah nyediain selector buat semua komponen utama Filament:

#### Layout Shell
```css
.fi-topbar {}            /* navbar atas */
.fi-sidebar {}           /* sidebar kiri */
.fi-sidebar-header {}
.fi-sidebar-nav {}
.fi-sidebar-nav-item {}  /* item navigasi */
.fi-sidebar-nav-item-active {}  /* item aktif */
.fi-main {}              /* konten utama */
body.fi-body {}          /* body global */
```

#### Containers & Cards  
```css
.fi-section {}           /* card wrapper form/table */
.fi-card {}              /* standalone card */
.fi-g-card {}            /* grid card */
.fi-widget-card {}       /* dashboard widget */
.fi-ta-ctn {}            /* table container */
.fi-modal-window {}      /* modal dialog */
.fi-dropdown-panel {}    /* dropdown popup */
```

#### Forms & Inputs
```css
.fi-input-wrp {}         /* wrapper input */
.fi-input-wrp:focus-within {}
.fi-fo-field-label {}    /* label form */
```

#### Buttons
```css
.fi-btn {}               /* tombol dasar */
.fi-btn:hover {}
.fi-btn:active {}
.fi-color-primary .fi-btn {}  /* tombol primary */
.fi-color-success .fi-btn {}  /* tombol success */
.fi-ac-btn-action {}     /* tombol aksi */
.fi-icon-btn {}          /* tombol icon doang */
```

#### Tables
```css
.fi-ta-table {}          /* tabel */
.fi-ta-header-cell {}    /* header kolom */
.fi-ta-row {}            /* baris */
.fi-ta-cell {}           /* sel */
.fi-ta-pagination-item {} /* tombol pagination */
```

#### Badges & Filters
```css
.fi-badge {}                     /* label status */
.fi-ta-active-filter-indicator {} /* filter aktif */
```

#### Empty State
```css
.fi-ta-empty-state {}
.fi-ta-empty-state-heading {}
.fi-ta-empty-state-description {}
```

#### Auth / Login
```css
.fi-simple-layout {}     /* background halaman login */
.fi-simple-main {}       /* card login */
.fi-simple-header-heading {}   /* judul "Sign in" */
```

#### Notifications
```css
.fi-toast {}
.fi-toast-success {}
.fi-toast-danger {}
.fi-toast-warning {}
```

### Design Tokens (CSS Variables)

Custom variable bisa kamu definisiin di `:root {}` di bagian atas theme.css:

```css
:root {
    --color-primary:   rgb(134, 125, 186);
    --color-secondary: rgb(139, 210, 207);
    --color-accent:    #FFEB3B;
    --color-border:    rgba(0, 0, 0, 0.1);
    --bg-body:         #ffffff;
}
```

### Step-by-step Kustomisasi

1. Isi nilai CSS variables di `:root {}`.
2. Tulis override buat class hooks yang pengin diubah (misal `.fi-topbar { background: var(--bg-body); }`).
3. Build CSS: `npm run build` atau `php artisan filament:assets`.
4. Refresh browser — perubahan langsung kelihatan.
5. Untuk tiap project baru, tinggal copy paste theme.css dan ganti warnanya.

### Contoh Real: 2 Project Berbeda

| Project | Primary | Background | Corner | Approach |
|---------|---------|------------|--------|----------|
| **OWL Tracer** | Purple gradient | Gradient + noise | Rounded (8px) | Soft modern |
| **Kas-Tiy** | Yellow (`#FFEB3B`) | Cream (`#FFFBEA`) | Rounded (8px) | Neubrutalist |

Keduanya pake theme.css — yang beda cuma nilai CSS di `:root {}` dan selector override. Struktur filenya tetap sama.

### Catatan Penting

- **Jangan** pakai `!important` sembarangan — cukup pake selector specificity yang tepat. Kalau tetap gak jalan, `!important` di selector Filament class udah cukup.
- Gunakan `@source` directive (di `theme.css` lines 3-5) kalo ada Blade views baru yang perlu di-scan Tailwind.
- File `app.css` atau `filament/app.css` bisa kamu pake buat daftarin design system via `@theme {}` directive Tailwind kalo pake Tailwind v4.
- Referensi: lihat `resources/css/filament/admin/theme.css` di repository OWL Tracer atau Kas-Tiy buat contoh implementasi.

---

## 10. Quick Scaffold — Resource Baru 30 Detik

Copy resource yang udah ada, ganti namespace, selesai.

### Manual (recommended — paling cepet)

```bash
# 1. Copy folder resource existing
cp -r app/Filament/Resources/Example app/Filament/Resources/Campaign

# 2. Ganti namespace di semua file
# app/Filament/Resources/Campaign/CampaignResource.php
# app/Filament/Resources/Campaign/Schemas/CampaignForm.php
# dst...

# 3. Update model di Resource class
protected static ?string $model = Campaign::class;
protected static ?string $navigationGroup = 'Master Data';
protected static ?int $navigationSort = 2;

# 4. Register di AdminPanelProvider navigationGroups

# 5. Generate permissions
php artisan shield:generate --all
```

### Via Makefile

```bash
make resource
# Masukin nama: Campaign
# → otomatis generate resource kosong
# → tinggal isi form/infolist/table
```

### Pasti Tiap Resource Baru

- [ ] Model sudah dibuat + migrasi sudah jalan
- [ ] Fillable, casts, relasi diisi
- [ ] Permission di-seed (atau `shield:generate --all`)
- [ ] Navigation group + sort ditentukan
- [ ] Form/table/infolist diisi minimal

---

## 11. Permission Workflow — Shield Auto

### 3 Langkah Tiap Resource Baru

```php
// 1. Daftarin permission baru di PermissionSeeder (optional — shield auto-generate bisa)
// Tapi kalau mau explicit:

use Spatie\Permission\Models\Permission;

// Di PermissionSeeder::run() tambahin:
$resources = ['Campaign', 'Voucher', 'Batch', 'Distributor'];
$actions = ['view', 'create', 'update', 'delete'];

foreach ($resources as $resource) {
    foreach ($actions as $action) {
        Permission::firstOrCreate(['name' => "$action::$resource", 'guard_name' => 'web']);
    }
}

// 2. Generate shield
php artisan shield:generate --all

// 3. Assign role ke user
$user = User::find(1); // Super Admin
$user->assignRole('super_admin');
```

### Shield Best Practice

| Best Practice | Keterangan |
|---------------|------------|
| `shield:generate --all` | Generate permissions dari semua resource + policies yang ada |
| Jangan hapus role `super_admin` | Dia punya akses ke semua |
| Naming convention | `action::resource` (lowercase) |
| Tambah permission di seeder | Baru jalankan shield generate |
| Widget permission | `widget::StatsOverview` |

---

## 12. Form Field Patterns — Copy-Paste Siap Pakai

Snippet paling sering dipake sehari-hari:

### Select Relasi

```php
Select::make('user_id')
    ->relationship('user', 'name')
    ->native(false)               // custom dropdown, bukan native browser
    ->searchable()                // bisa search
    ->preload()                   // load data sejak awal (biar gak loading tiap klik)
    ->required(),
```

### Select Enum

```php
Select::make('status')
    ->options(CampaignStatus::class)  // backed enum langsung
    ->native(false)
    ->required(),
```

### Toggle + Conditional Visible

```php
Toggle::make('is_active')
    ->label('Aktif')
    ->default(true)
    ->live(),  // penting biar bisa trigger visibility

TextInput::make('deactivated_at')
    ->label('Tanggal Nonaktif')
    ->visible(fn (Get $get): bool => !$get('is_active')),
```

### Money / Rupiah

```php
TextInput::make('price')
    ->label('Harga')
    ->numeric()
    ->prefix('Rp')
    ->minValue(0)
    ->required(),
```

### TextInput dengan Icon

```php
TextInput::make('phone')
    ->label('No. Telepon')
    ->tel()
    ->prefixIcon('heroicon-o-phone')
    ->placeholder('08xxxxxxxxxx'),
```

### DatePicker Range

```php
DatePicker::make('start_date')
    ->label('Tanggal Mulai')
    ->required(),

DatePicker::make('end_date')
    ->label('Tanggal Selesai')
    ->afterOrEqual('start_date')   // validasi minimal
    ->required(),
```

### Textarea

```php
Textarea::make('notes')
    ->label('Catatan')
    ->rows(3)
    ->columnSpanFull()
    ->placeholder('Isi catatan...'),
```

### Repeater (hasMany)

```php
Repeater::make('items')
    ->label('Item')
    ->relationship('items')          // nama relasi hasMany
    ->schema([
        TextInput::make('name')->required(),
        TextInput::make('qty')->numeric()->required(),
        TextInput::make('price')->numeric()->prefix('Rp'),
    ])
    ->columns(3)
    ->addActionLabel('Tambah Item'),
```

### Key-Value (JSON metadata)

```php
KeyValue::make('metadata')
    ->label('Metadata')
    ->addActionLabel('Tambah Field')
    ->keyLabel('Key')
    ->valueLabel('Value'),
```

### Color Picker

```php
ColorPicker::make('color')
    ->label('Warna')
    ->required(),
```

### Rich Editor (WYSIWYG)

```php
RichEditor::make('content')
    ->label('Konten')
    ->columnSpanFull()
    ->toolbarButtons([
        'bold', 'italic', 'underline', 'link',
        'orderedList', 'unorderedList', 'h2', 'h3',
    ]),
```

---

## 13. Actions & Notifications

### Table Row Action

```php
->actions([
    Tables\Actions\EditAction::make()
        ->color('warning'),

    Tables\Actions\ViewAction::make(),

    Tables\Actions\Action::make('send_notification')
        ->label('Kirim Notif')
        ->icon('heroicon-o-bell')
        ->color('success')
        ->requiresConfirmation()
        ->action(function (Model $record) {
            $record->notify(...);
            Notification::make()
                ->success()
                ->title('Notifikasi terkirim')
                ->send();
        }),
])
```

### Bulk Action

```php
->bulkActions([
    BulkActionGroup::make([
        Tables\Actions\DeleteBulkAction::make(),

        Tables\Actions\BulkAction::make('activate')
            ->label('Aktifkan')
            ->icon('heroicon-o-check')
            ->action(fn (Collection $records) => $records->each->update(['is_active' => true])),
    ]),
])
```

### Header Action (Tombol di Atas Halaman)

```php
// Di List{Resource}.php
protected function getHeaderActions(): array
{
    return [
        Action::make('export')
            ->label('Export Excel')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->action(function () {
                // export logic
            }),

        Actions\CreateAction::make(),  // tombol "Buat Baru" standar
    ];
}
```

### Notification Types

```php
use Filament\Notifications\Notification;

// Success
Notification::make()
    ->success()
    ->title('Data berhasil disimpan')
    ->body('Data sudah masuk ke database')
    ->send();

// Error
Notification::make()
    ->danger()
    ->title('Gagal menyimpan data')
    ->body($e->getMessage())
    ->send();

// Warning + redirect
Notification::make()
    ->warning()
    ->title('Data duplikat terdeteksi')
    ->actions([
        Action::make('view')
            ->label('Lihat Duplikat')
            ->url(route('filament.admin.resources.duplicates.index')),
    ])
    ->send();
```

### Slide-over (Create dari dalam Edit)

```php
// Di form, tombol buka slide-over untuk create relasi
Select::make('category_id')
    ->label('Kategori')
    ->relationship('category', 'name')
    ->createOptionForm([
        TextInput::make('name')->required(),
        Textarea::make('description'),
    ])
    ->createOptionAction(fn (Action $action) => $action->modalWidth('lg')),
```

---

## 14. Query Optimization — Jaga Performa

### Eager Loading di Resource

```php
// App\Filament\Resources\Campaign\CampaignResource
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()->with(['user', 'items', 'category']);
}
```

### Select Kolom Saja (gak perlu semua kolom)

```php
// Untuk dropdown
Select::make('user_id')
    ->relationship('user', 'name')
    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->name} ({$record->email})")
    ->searchable(['name', 'email']),
```

### Search Multiple Columns

```php
TextColumn::make('name')
    ->searchable(),

// atau search di relasi
TextColumn::make('user.name')
    ->searchable(),
```

### Filter dengan WhereHas

```php
Filter::make('archived')
    ->query(fn (Builder $query): Builder => $query->where('is_active', false)),

SelectFilter::make('role')
    ->relationship('roles', 'name')
    ->multiple()
    ->preload(),
```

### Pagination (biar gak overload)

```php
// Di resource / pages — defaultnya sih udah 10 per page
// Tapi bisa diatur:
protected static ?int $defaultPaginationPageOption = 25;
// atau:
$table->defaultPaginationPageOption(50);
```

### Global Scope untuk Soft Deletes / Tenant

```php
// App\Models\Scopes\ActiveScope
return (new class extends Scope {
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where('is_active', true);
    }
});

// Di Model:
protected static function booted(): void
{
    static::addGlobalScope(new ActiveScope);
}
```

---

## 15. Dashboard Widget Kit

### 1. Stats Overview (Angka)

```bash
php artisan make:filament-widget StatsOverview --stats-overview
```

```php
class StatsOverview extends StatsOverviewWidget
{
    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Total Campaign', Campaign::count())
                ->icon('heroicon-o-megaphone')
                ->color('primary'),

            Stat::make('User Aktif', User::where('is_active', true)->count())
                ->icon('heroicon-o-users')
                ->color('success'),

            Stat::make('Scan Hari Ini', ScanEvent::whereDate('created_at', today())->count())
                ->icon('heroicon-o-qr-code')
                ->color('warning'),
        ];
    }
}
```

### 2. Chart (Apex)

```bash
php artisan make:filament-widget CampaignChart --chart
```

```php
class CampaignChart extends ChartWidget
{
    protected static ?string $heading = 'Campaign per Bulan';

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Campaign',
                    'data' => [10, 20, 15, 30, 25],  // data tiap bulan
                ],
            ],
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei'],
        ];
    }

    protected function getType(): string
    {
        return 'line'; // bar, pie, area, line
    }
}
```

### 3. Table Widget (Rekap Terbaru)

```bash
php artisan make:filament-widget RecentCampaigns --table-widget
```

```php
class RecentCampaigns extends TableWidget
{
    protected function getTableQuery(): Builder
    {
        return Campaign::query()->latest()->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('name')->label('Nama'),
            TextColumn::make('status')->label('Status')->badge(),
            TextColumn::make('created_at')->label('Dibuat')->date(),
        ];
    }
}
```

### Daftarin Widget di Dashboard

```php
// App\Filament\Pages\Dashboard
class Dashboard extends DashboardPage
{
    protected function getWidgets(): array
    {
        return [
            StatsOverview::class,
            CampaignChart::class,
            RecentCampaigns::class,
        ];
    }
}
```

---

## 16. Error Handling + Debug

### Service Layer Exception

```php
class CampaignResolverService
{
    public function resolveRules(string $campaignId): array
    {
        try {
            $campaign = Campaign::findOrFail($campaignId);
            // business logic...
            return $result;
        } catch (ModelNotFoundException $e) {
            Log::warning('Campaign not found', ['id' => $campaignId, 'qr' => $qrCodeId ?? null]);
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Campaign resolve failed', [
                'id' => $campaignId,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Gagal memproses campaign: ' . $e->getMessage());
        }
    }
}
```

### Filament Try-Catch di Action

```php
Tables\Actions\Action::make('process')
    ->action(function (Model $record) {
        try {
            app(ProcessingService::class)->execute($record);
            Notification::make()->success()->title('Berhasil')->send();
        } catch (\Throwable $e) {
            Log::error('Process failed', ['record' => $record->id, 'error' => $e->getMessage()]);
            Notification::make()
                ->danger()
                ->title('Gagal memproses')
                ->body($e->getMessage())
                ->send();
        }
    });
```

### Activity Log (spatie)

```php
// Di model
use Spatie\Activitylog\Traits\LogsActivity;

class Campaign extends Model
{
    use LogsActivity;

    protected static $logAttributes = ['name', 'status', 'is_active'];
    protected static $logOnlyDirty = true;    // cuma log perubahan
}

// Cek history:
$campaign->activities; // collection activity log
```

### "Breadcrumb" Debug

```php
// Simulasi di endpoint /debug
Route::get('/system/debug', function () {
    dd([
        'php_version' => PHP_VERSION,
        'laravel_version' => app()->version(),
        'db_driver' => DB::connection()->getDriverName(),
        'app_debug' => config('app.debug'),
        'env' => app()->environment(),
        'filament_plugins' => array_keys(app()->getLoadedProviders()),
    ]);
});

// Cek query log
\DB::listen(fn ($query) => \Log::info($query->sql, $query->bindings));
```