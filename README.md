# Petrona

قالب چندمنظورهٔ وردپرس برای سایت‌های طراحی داخلی، پورتفولیو و وبلاگ. شامل مجموعه‌ای از ویجت‌های اختصاصی المنتور، پشتهٔ تایپوگرافی فارسی (RTL) و یکپارچگی عمیق با ووکامرس.

**نسخه:** 1.0.1 · **مجوز:** [GPLv2 یا بالاتر](LICENSE) · **Text Domain:** `petrona`

---

## پیش‌نیازها

| مورد | حداقل |
|---|---|
| WordPress | 6.4 |
| PHP | 7.4 (سازگار با 8.4 تست شده) |
| Elementor | 3.x — **اجباری**؛ اکثر بخش‌های قالب (هدر، اسلایدر، پورتفولیو، فرم ورود) ویجت المنتور هستند |
| WooCommerce | اختیاری — برای فروشگاه |

> **توجه:** نسخه‌های قبلی این قالب به افزونهٔ PHP `ionCube Loader` نیاز داشتند. از نسخهٔ 1.0.1 این وابستگی و فایل مشفر مربوط به آن **کامل حذف شده**.

## نصب

1. پوشهٔ قالب را در `wp-content/themes/petrona` قرار دهید (نام پوشه **مهم نیست**؛ مسیرها به‌صورت داینامیک با `get_template_directory()` ساخته می‌شوند).
2. از پیشخوان: **نمایش → پوسته‌ها** → فعال‌سازی Petrona.
3. افزونه‌های پیشنهادی را نصب کنید (اعلان TGM): **Elementor** (اجباری)، **Contact Form 7** (اختیاری).
4. محتوای نمونه را از **نمایش → Import Demo Content** وارد کنید (اختیاری — نیازمند اتصال به `demo.technotheme.ir`).

## ساختار پوشه‌ها

```
petrona/
├── functions.php              نقطهٔ ورود؛ بارگذاری ماژول‌ها
├── style.css                  هدر قالب + استایل پایه
├── inc/
│   ├── classes/               تنظیمات، سایدبارها، enqueue
│   ├── customizer/            کنترل‌های سفارشی‌ساز
│   ├── functions/             توابع کمکی (تمپلیت، فونت، پست)
│   ├── modules/               ← در عمل یک افزونهٔ مستقل
│   │   ├── admin/             متاباکس‌ها، پنل تنظیمات
│   │   ├── includes/          لاگین/ثبت‌نام، دانلود، CPT، رزایزر تصویر
│   │   └── public/
│   │       └── elementor/     ۳۹ ویجت + قالب‌های المنتور
│   └── libs/                  TGM Plugin Activation (کتابخانهٔ ثالث)
├── template-parts/            قطعات تمپلیت
├── woocommerce/               بازنویسی تمپلیت‌های ووکامرس
└── languages/                 fa_IR.po / fa_IR.mo
```

## توسعه

```bash
# لینت تمام فایل‌های PHP
find . -name "*.php" -not -path "./.git/*" -print0 | xargs -0 -n1 php -l

# استانداردهای وردپرس (نیازمند composer)
composer install
vendor/bin/phpcs --standard=WordPress-Extra --extensions=php .
```

CI همین دو دستور را روی هر push و pull request اجرا می‌کند (`.github/workflows/ci.yml`).

## امنیت

* تمام endpointهای AJAX نیازمند nonce و capability هستند.
* ثبت‌نام عمومی فقط نقش‌های کم‌مجوز را می‌پذیرد (whitelist قابل تغییر با فیلتر `petrona_allowed_self_registration_roles`).
* لینک دانلود فایل (ویجت دکمهٔ دانلود) رمزدار است و وضعیت پست والد را رعایت می‌کند.

گزارش بررسی امنیتی و اصلاحات: [`petrona-audit.md`](https://github.com/iman-taheri59/petrona) و [`FIXES.md`](FIXES.md).

## مجوز

این قالب تحت [GNU General Public License v2.0 یا بالاتر](LICENSE) منتشر می‌شود.

کتابخانه‌های ثالث موجود در مخزن مجوز خودشان را دارند:

| کتابخانه | مسیر | مجوز |
|---|---|---|
| TGM Plugin Activation 2.6.1 | `inc/libs/tgm-plugin-activation/` | GPL-2.0+ |
| Aqua Resizer 1.2.1 | `inc/modules/includes/aq_resizer.php` | WTFPL |
| Bootstrap 4.6.0 | `assets/css/bootstrap.min.css` | MIT |
| Font Awesome 6.5.1 | `assets/css/fontawesome.min.css` | CC BY 4.0 / SIL OFL 1.1 / MIT |
| Vazir Font | `assets/fonts/` | SIL OFL 1.1 |
| GSAP/TweenMax | `assets/js/TweenMax.min.js` | GSAP Standard License |
| Isotope, Magnific Popup | `assets/js/` | GPL-3.0 / MIT |
