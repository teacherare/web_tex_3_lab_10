# 10-laboratoriya ishi

**Laravel AI SDK yordamida turli manbalardan ma’lumotlarni olish, qayta ishlash va web-ilovaga integratsiya qilish**

Ushbu yo‘riqnoma loyihani Windows tizimida OSPanel, MySQL va Visual Studio Code yordamida ishga tushirish uchun mo‘ljallangan. Buyruqlar PowerShell terminalida bajariladi.

## 1. Loyiha fayllarini tayyorlash

GitHub sahifasida **Code → Download ZIP** tanlanadi. Arxiv alohida papkaga chiqariladi. VS Code orqali `artisan` va `composer.json` fayllari joylashgan papka ochiladi. **Terminal → New Terminal** orqali terminal ishga tushiriladi.

Laboratoriyada PHP 8.4, Composer va MySQL ishlatilgan. PHP hamda Composer mavjudligi tekshiriladi.

```powershell
php -v
composer --version
```

Quyidagi buyruqlar loyiha papkasida bajariladi.

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Faqat yangi lokal nusxada, `APP_KEY` bo‘sh bo‘lsa, dastur kaliti yaratiladi.

```powershell
php artisan key:generate
```

Agar loyiha Vite orqali yig‘iladigan resurslardan foydalansa va ular tayyorlanmagan bo‘lsa, Node.js hamda npm o‘rnatilgan muhitda quyidagi buyruqlar bajariladi.

```powershell
npm install
npm run build
```

## 2. MySQL bazasini ulash

OSPanel’da MySQL ishga tushiriladi. Avvalgi laboratoriya ma’lumotlarini saqlash uchun `portfolio_lab10` nomli yangi, bo‘sh baza yaratiladi. Loyiha papkasidagi `.env` faylida mavjud parametrlar quyidagi namunaga moslab tahrirlanadi.

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.1.18
DB_PORT=3306
DB_DATABASE=portfolio_lab10
DB_USERNAME=root
DB_PASSWORD=
QUEUE_CONNECTION=database
```

`DB_HOST`, port, foydalanuvchi nomi va parol OSPanel’dagi haqiqiy MySQL sozlamalariga mos bo‘lishi kerak. Namunadagi IP manzil boshqa kompyuterda farq qilishi mumkin.

## 3. Gemini xizmatini sozlash

Sun’iy intellekt yordamida matn, rasm va PDF hujjatlarini tahlil qilish uchun [Google AI Studio](https://aistudio.google.com/apikey) orqali shaxsiy API kaliti olinadi. Kalitni olish tartibi 8-laboratoriya ishida bayon etilgan.

`.env` faylida quyidagi parametrlar to‘ldiriladi. Asosiy va zaxira modellar hisob uchun mavjud bo‘lgan, topshiriqqa mos ikkita turli modeldan tanlanadi. Quyida laboratoriyada ishlatilgan model nomlari keltirilgan.

```dotenv
GEMINI_API_KEY=
GEMINI_MODEL=gemini-4-hydrogen
GEMINI_FALLBACK_MODEL=gemini-3.1-flash-lite
```

> API kaliti faqat lokal `.env` fayliga yoziladi. Ushbu fayl GitHub’ga yuklanmaydi. Sinov uchun ochiq yoki tashqi xizmatga yuborishga ruxsat etilgan materiallardan foydalaniladi.

## 4. Jadvallar va administrator hisobini yaratish

`.env` saqlangach, quyidagi buyruqlar ketma-ket bajariladi.

```powershell
php artisan config:clear
php artisan migrate
php artisan storage:link
```

Tayyor loyihada AI SDK migratsiyalari mavjud bo‘lsa, ularni qayta nashr qilish talab etilmaydi. `storage:link` ommaviy fayllar va rasmlarni brauzer orqali ochish uchun bog‘lanish yaratadi.

6-laboratoriyadagi lokal administrator hisobini yaratish buyrug‘i bajariladi.

```powershell
php artisan db:seed --class=AdminSeeder
```

Terminaldagi so‘rovlarga muvofiq ism, foydalanuvchi nomi, elektron pochta manzili va parol kiritiladi. Avval yaratilgan administrator hisobi mavjud bo‘lsa, ushbu amal o‘tkazib yuboriladi.

## 5. Loyihani ishga tushirish

VS Code’da loyiha papkasidan uchta alohida terminal ochiladi. Har birida jadvaldagi tegishli buyruq bajariladi. Jarayonlar ishlashi uchun terminal oynalari ochiq qoldiriladi.

| Terminal | Buyruq | Vazifasi |
|---|---|---|
| 1 | `php artisan serve` | Lokal web-serverni ishga tushiradi |
| 2 | `php artisan queue:work database --queue=default --sleep=3 --tries=1` | Navbatga qo‘yilgan vazifalarni bajaradi |
| 3 | `php artisan schedule:work` | Rejalashtirilgan vazifalarni belgilangan vaqtda ishga tushiradi |

- [Bosh sahifa](http://127.0.0.1:8000)
- [Administrator bo‘limi](http://127.0.0.1:8000/admin)

Agar birinchi terminalda boshqa port ko‘rsatilsa, havolalardagi `8000` shu port bilan almashtiriladi. Ish tugagach, har bir terminaldagi jarayon `Ctrl+C` orqali to‘xtatiladi.

## 6. Natijani tekshirish

1. **Publications** bo‘limida yangi nashr qo‘shish sahifasi ochiladi. AI yordamida to‘ldirish oynasida **Matn** tanlanadi va quyidagi namuna kiritiladi.

   > Karimov A., Salimov B. Web dasturlash asoslari. O‘quv qo‘llanma. Toshkent, Ilm nashriyoti, 2025. 248 bet.

2. Tahlildan so‘ng nom, mualliflar, yil va sahifalar soni manba bilan solishtiriladi. Manbada DOI berilmaganligi sababli bu maydon bo‘sh qolishi kerak. Kerakli qiymatlar tanlanib, formaga joylashtiriladi. Yozuv administrator tasdiqlagandan keyin saqlanadi.
3. **Scientific Metrics** bo‘limida ochiq ilmiy profil havolasi saqlanadi. Ikkinchi terminalda vazifa bajarilishi, administrator sahifasida yangilanish holati va bosh sahifada olingan natijalar tekshiriladi.

Statistikani rejalashtirilgan vaqtni kutmasdan yangilash uchun qo‘shimcha terminalda `php artisan scientific-metrics:refresh` bajariladi. Rejani ko‘rish uchun `php artisan schedule:list` ishlatiladi.

**Natijani talqin qilish.** Profil havolasi saqlangan bo‘lsa ham, tashqi platforma statistikani bermasligi mumkin. Scopus va Web of Science uchun alohida foydalanish huquqi talab qilinishi mumkin. Yillik qiymatlar olinmasa, diagramma ko‘rsatilmaydi. Administrator bo‘limida oxirgi yangilanish holati tekshiriladi.

## 7. Ko‘p uchraydigan muammolar

| Holat | Tekshiriladigan amal |
|---|---|
| `vendor/autoload.php` topilmadi | Loyiha papkasida `composer install` bajariladi. |
| MySQL ulanishni rad etdi | OSPanel’da MySQL ishga tushganligi, `DB_HOST` va `DB_PORT` tekshiriladi. |
| Jadval yoki ustun topilmadi | Baza nomi va `php artisan migrate:status` natijasi tekshiriladi. Kutilayotgan migratsiyalar `php artisan migrate` orqali bajariladi. |
| `Table already exists` | Baza va migratsiyalar tarixi solishtiriladi. Mavjud ma’lumotlarni saqlash uchun `migrate:fresh` ishlatilmaydi. |
| Vazifa `queued` holatida qolmoqda | Ikkinchi terminaldagi Worker ishlayotgani va navbat nomi tekshiriladi. |
| Gemini sozlamalari o‘zgardi | `php artisan config:clear` bajariladi. Ishlayotgan Worker to‘xtatilib, qayta ishga tushiriladi. |
| Rasmlar ko‘rinmayapti | `public/storage` bog‘lanishi va `storage/app/public` ichida asl fayllar borligi tekshiriladi. |

GitHub’dan yuklangan yangi nusxada muallifning lokal bazasidagi yozuvlar va shaxsiy yuklamalar bo‘lmasligi mumkin. Bunday holda sinov ma’lumotlari administrator bo‘limi orqali kiritiladi.
