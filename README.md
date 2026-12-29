# GamiMath

Sistem e-pembelajaran Matematik Tahap 1 berasaskan gamifikasi. Laravel 13, Blade, Tailwind CSS, DaisyUI, MySQL dan Google OAuth 2.0 (Socialite).

## Modul

| Modul | Kod utama |
|---|---|
| 01 Pengesahan dan Pengurusan Akses | `AuthController`, `EnsureRole`, `GuruSeeder` |
| 02 Pengurusan Topik dan Aras DSKP | `Guru/TopicController`, `TopicRequest` (soalan rawak atau soalan sendiri) |
| 03 Enjin Penjanaan Soalan Dinamik | `Services/MathQuestionGenerator`, `Murid/QuizController` |
| 04 Gamifikasi: XP, tahap dan lencana | `Services/RewardService`, `Services/LevelSystem`, `BadgeSeeder` |
| 05 Papan Pendahulu | `Murid/RewardController` |
| 06 Papan Pemuka Analitik | `Guru/AnalyticsController` |
| Belajar kira (berpandu) | `Murid/LearnController`, `resources/js/learn.js` |
| Latihan Bebas | `Murid/FreePracticeController` |

## Jalankan

Mulakan MySQL dalam Laragon dahulu. Gunakan PHP Laragon, kerana PHP di `D:\PHP` tiada sambungan yang diperlukan.

```powershell
D:\laragon\bin\php\PHP\php.exe artisan migrate --seed
D:\laragon\bin\php\PHP\php.exe artisan serve
```

Buka http://localhost:8000 (bukan 127.0.0.1, supaya sepadan dengan alamat callback Google).

Selepas mengubah CSS, JS atau Blade: `npm run build`, atau biarkan `npm run dev` berjalan.

## Bentuk lazim, suara dan muzik

- `Services/StandardForm` menghasilkan susunan bentuk lazim dan setiap langkah pengiraan. `resources/js/lazim.js` memaparkannya.
- Suara ialah klip Melayu dalam `public/audio/suara.mp3`, jadi ia berfungsi dalam semua pelayar tanpa internet. Ayat lazim dirakam penuh, dan ayat lain dicantum daripada perkataan. `resources/js/suara.json` menyimpan kedudukan setiap klip dan `resources/js/voice.js` memainkannya.
- Klip dijana dengan [Piper](https://github.com/OHF-voice/piper1-gpl). Jika ayat baharu ditambah, tambah frasanya dalam `resources/suara/frasa.json` dan jalankan `resources/suara/jana.py` (arahan ada di dalam fail itu). `VoiceClipsTest` akan gagal jika ada perkataan tanpa klip.
- Piper belum ada suara Melayu, jadi suara Indonesia `id_ID-news_tts-medium` digunakan dengan peraturan sebutan Bahasa Melayu. Data suara: [INDspeech_NEWS_TTS](https://github.com/s-sakti/data_indsp_news_tts), lesen CC BY-NC-SA 4.0: kegunaan bukan komersial sahaja dan perlu dikreditkan.
- `public/audio/muzik-santai.mp3` ialah muzik asal yang dijana untuk GamiMath, tanpa sampel atau lagu orang lain.
- Pilihan 🔊 dan 🎵 murid disimpan dalam pelayar.

## Ganjaran

XP, bonus harian, tahap dan bilangan soalan gelembung ditetapkan dalam `config/gamimath.php`. Lencana ditetapkan dalam `BadgeSeeder`. Topik yang sudah dijawab tidak boleh dipadam, supaya rekod analitik kekal.

Untuk menunjukkan papan pendahulu dan analitik dengan enam murid rekaan (berlabel "contoh"):

```powershell
D:\laragon\bin\php\PHP\php.exe artisan db:seed --class=ContohKelasSeeder
```

## Latihan Bebas

Pemanasan badan tanpa had masa dan tanpa penghujung. Jawapan salah dibetulkan serta-merta. Markah tidak disimpan di mana-mana, termasuk dalam sesi. Soalan menggunakan julat "Mudah" dalam `config/gamimath.php`, jadi tidak bergantung pada topik guru.

## Tetapan `.env`

- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`: dari Google Cloud Console. Redirect URI: `http://localhost:8000/auth/google/callback`
- `GURU_EMAILS`: e-mel guru yang diluluskan, dipisahkan dengan koma. Kemudian jalankan `php artisan db:seed`. E-mel lain tidak sekali-kali menjadi guru.
- `MURID_DELIMA_ONLY`: `true` bermaksud hanya ID DELIMa murid (`m-nombor@moe-dl.edu.my`) boleh masuk sebagai murid. Tukar kepada `false` untuk menguji dengan Gmail biasa. ID guru (`g-nombor`) yang belum didaftarkan sentiasa ditolak.
- `DEMO_LOGIN`: butang log masuk demo, hanya apabila `APP_ENV=local`.

## Maksud julat topik

- Tambah: setiap nombor >= minimum, jumlah <= maksimum.
- Tolak: kedua-dua nombor dalam julat, jawapan tidak negatif.
- Darab: kedua-dua nombor sifir dalam julat.
- Bahagi: pembahagi dan jawapan dalam julat, tiada baki.

Nombor terbesar: Tahun 1 = 100, Tahun 2 = 1000, Tahun 3 = 10 000 (`config/gamimath.php`).

## Ujian

```powershell
D:\laragon\bin\php\PHP\php.exe -d extension=pdo_sqlite vendor/bin/phpunit
```

Ujian menggunakan SQLite dalam memori, jadi data MySQL tidak disentuh.
