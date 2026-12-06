# BERHIAS (Layanan Publik & ZI) Implementation Plan

**Goal:** Add the digital **Formulir Pemeriksaan Kebersihan dan Kerapian Kantor (BERHIAS)** module under **Layanan Publik & ZI** (`/layanan-publik/berhias`) with persistent CRUD, automatic scoring (`>= 90%` target), follow-up action plan tracking, multi-photo evidence upload, digital signatures, official A4 PDF printout, and Excel export.

**Architecture:** Laravel Inertia module backed by `berhias_inspections` table (`BerhiasInspection` model + JSON `checklist`, `follow_ups`, `foto_dokumentasi`, `signatures`), `BerhiasInspectionController`, DomPDF view (`resources/views/pdf/berhias-inspection-pdf.blade.php`), PhpSpreadsheet workbook export (`app/Exports/BerhiasWorkbookExport.php`), pure JS scoring helpers (`resources/js/utils/berhiasUtils.js`), and Vue 3 SFC (`resources/js/Pages/LayananPublik/Berhias/Index.vue` + modal/drawer subcomponents if needed) wired into `AdminSidebar.vue`, `HybridNavbar.vue`, `CommandPalette.vue`, and `GlobalSearchController.php`.

## Tasks
1. **Pure Frontend Utilities (`resources/js/utils/berhiasUtils.js`)**: 10 canonical criteria from PDF, score normalization (`2/1/0/TB`), recap calculation (`kriteria_berlaku`, `skor_diperoleh`, `skor_maksimum`, `nilai_persen`, `target_tercapai >= 90`), mandatory `TB` reason validation, follow-up summary counts. Verified by `tests/Frontend/berhiasUtils.test.mjs`.
2. **Backend Schema, Model, Controller, Export & PDF**:
   - Migration `create_berhias_inspections_table.php`
   - `App\Models\BerhiasInspection` (`CRITERIA`, score computation helper, scopes, `LogsActivity`, `SoftDeletes`)
   - `App\Http\Controllers\BerhiasInspectionController` (`index`, `store`, `update`, `updateFollowUp`, `destroy`, `pdf`, `export`)
   - `App\Exports\BerhiasWorkbookExport` & `resources/views/pdf/berhias-inspection-pdf.blade.php`
   - Routes under `/layanan-publik/berhias` in `routes/web.php`
   - Verified by `tests/Feature/BerhiasInspectionTest.php`.
3. **Frontend UI & Navigation Wiring**:
   - `resources/js/Pages/LayananPublik/Berhias/Index.vue` (KPIs, filter bar, trend/area chart, inspections & follow-ups tabs, full Bagian A-G interactive form modal with SignatureCanvasBox & photo upload, detail modal)
   - Wire navigation/search in `AdminSidebar.vue`, `HybridNavbar.vue`, `CommandPalette.vue`, `GlobalSearchController.php`
   - Verify with `npm run check`, `npm test`, `php artisan test`, and `npm run build`.
