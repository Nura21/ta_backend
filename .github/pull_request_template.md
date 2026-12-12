## Ringkasan

<!-- Jelaskan secara singkat apa yang berubah dan alasannya. -->

## Jenis Perubahan

- [ ] `feat` — fitur baru / endpoint baru
- [ ] `fix` — perbaikan bug
- [ ] `refactor` — perbaikan struktur kode tanpa mengubah kontrak API
- [ ] `test` — penambahan atau pembaruan unit/feature/performance test
- [ ] `chore` / `docs` — konfigurasi, CI/CD, atau dokumentasi

## Cara Verifikasi

<!-- Langkah singkat agar reviewer dapat menguji perubahan ini secara lokal. -->

## Checklist

- [ ] `./vendor/bin/pint --test` lolos tanpa pelanggaran code style
- [ ] `php artisan test` lolos 100% (Unit & Feature tests)
- [ ] `php artisan l5-swagger:generate` lolos tanpa error (jika ada perubahan kontrak API)
- [ ] `php artisan ta:setup --fresh` berjalan bersih (jika ada perubahan migrasi atau seeder)
- [ ] Tidak ada data sensitif (`.env`, `JWT_SECRET`, kredensial DB) yang ikut ter-commit
