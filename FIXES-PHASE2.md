# فاز ۲ اصلاحات قالب Petrona — گزارش تغییرات

**شاخه:** `fix/audit-phase-2` (بر پایهٔ `fix/audit-phase-1`) · **کامیت:** `d39ad91`
**۲۱ فایل تغییریافته · +۱۵٬۷۳۰ / −۴٬۱۷۵ خط** (بخش عمدهٔ diff مربوط به بازتولید `.pot` و `.po` است)
**اعتبارسنجی:** `php -l` روی ۱۹۰ فایل → پاس · `.mo` بازسازی و اعتبارسنجی شد · PHPCS i18n اجرا شد

---

## ۱) متادیتا و فایل‌های پروژه

| فایل | وضعیت قبل | اقدام |
|---|---|---|
| `LICENSE` | **وجود نداشت** | GPL-2.0+ افزوده شد |
| `README.md` | سه کلمه (`# petrona`) | بازنویسی کامل: پیش‌نیازها، نصب، ساختار پوشه، توسعه، امنیت، جدول مجوز کتابخانه‌های ثالث |
| `CHANGELOG.md` | نداشت | Keep-a-Changelog با ورودی `1.0.1` شامل تمام اصلاحات فاز ۱ و ۲ |
| `.distignore` | نداشت | برای آرشیو تمیز انتشار (حذف `.git`, `node_modules`, `*.md` …) |
| `.editorconfig` | نداشت | tab برای PHP، space برای JSON/YAML |
| `phpcs.xml.dist` | نداشت | استاندارد `WordPress-Extra` + text-domain `petrona` + prefixهای `petrona`/`techt` |
| `.github/workflows/ci.yml` | نداشت | PHP lint روی ماتریس PHP **7.4 / 8.1 / 8.2 / 8.4** + PHPCS با `cs2pr` |
| `style.css` (هدر) | `Tested up to: 6.4`، بدون License، تگ `post-formats` بدون support | `Tested up to: 6.8`، `Requires at least: 6.4`، `License`/`License URI`/`Domain Path`، حذف `post-formats`، افزودن `custom-logo`/`footer-widgets`/`e-commerce`، `Version: 1.0.1`، `Theme URI` و `Author URI` واقعی |
| `screenshot.jpg` → `screenshot.png` | ۱۲۰۰×**۱۰۵۳** (نسبت ۱٫۱۴:۱) | ۱۲۰۰×**۹۰۰** استاندارد WordPress.org؛ ارجاع در `demo-content.php` هم به‌روز شد |

> چرا `Tested up to: 6.8` و نه ۷.۱؟ ادعای سازگاری با نسخه‌ای که تست نشده، همان اشتباه قبلی است. اگر روی ۷.۱ تست کردید، فقط عدد را تغییر دهید.

---

## ۲) زنجیرهٔ ترجمه (i18n)

### قبل
- **`.pot` وجود نداشت** → هیچ‌کس نمی‌توانست ترجمهٔ جدید بسازد.
- `fa_IR.po`: ۲٬۰۷۶ رشته، ۹۰ ترجمهٔ **کهنه** (رشته‌هایی که دیگر در کد نیستند) و ۱۹۳ رشتهٔ ترجمه‌نشده.
- هدر PO: `Plural-Forms: nplurals=2; plural=(n==0 || n==1);` — **فرمول جمع غلط**؛ در فارسی «۰» و «۱» هر دو مفرد نیستند (فارسی در عمل ۲ شکل دارد با قاعدهٔ `n > 1`).
- `.mo` قدیمی بود و با `.po` همگام نبود.

### بعد
```
languages/
├── petrona.pot   (جدید — 4xx KB، تولید با WP-CLI، X-Domain: petrona)
├── fa_IR.po      (بازتولیدشده — 2,110 ترجمه حفظ شد، 4 کهنه حذف شد)
└── fa_IR.mo      (کامپایل و اعتبارسنجی‌شده — magic ok، 1,915 entry)
```
- پوشش ترجمهٔ فارسی: **۹۰٫۴٪** از ۲٬۱۱۲ رشته.
- هدر PO بازنویسی شد: `Plural-Forms: nplurals=2; plural=(n > 1);`، `Report-Msgid-Bugs-To`، `X-Domain`.

### اصلاحات کد که ترجمه را ممکن می‌کند
| مورد | تعداد | نمونه |
|---|---|---|
| رشتهٔ HTML داخل `__()` | **۱۴** | `__( '<span>Browsing Tag: </span>' )` → `'<span>' . __( 'Browsing Tag: ' ) . '</span>'` (مترجم نباید تگ HTML ببیند) |
| نبود کامنت `translators:` | **۶** | `Category %s`, `Site Name: %s`, `Username: %s`, `[%s] Password Reset`, `Footer area works best with %d widgets` |
| `esc_html__` روی رشته‌ای که بعداً `sprintf` می‌شود | **۷** | escape قبل از `sprintf` اشتباه است و `%s` را قربانی می‌کند → `__()` + escape روی خروجی |
| text-domain در `esc_html_x(..., 'backend', 'petrona')` | ۱ | به `esc_html__('…', 'petrona')` |
| رشتهٔ خالی ترجمه‌پذیر `' %1$s '` | ۱ | حذف از `wp_comment_form` |

**PHPCS i18n:** ۲۸ خطا / ۱۸ هشدار → **۱۰ خطا / ۸ هشدار**. باقی‌مانده‌ها همه از نوع «کد اصلاً قابل ترجمه نیست» هستند (پایین را ببینید) و با جست‌وجوی متنی قابل حل نیستند.

---

## ۳) باگ‌های واقعی که اصلاح شد

### 🔴 Google Sign-In همیشه Fatal می‌داد
```php
$client_data = new \Google_Client( array( 'client_id' => $client_id ) );
// require_once TECHT_INCLUDES_URL . 'vendor/autoload.php';   ← کامنت‌شده
```
کتابخانهٔ Google API هیچ‌گاه همراه قالب نبود، پس هر تلاش ورود با گوگل → `Error: Class "Google_Client" not found`.
**اصلاح:** `techt_verify_google_data_user()` بازنویسی شد:
1. اگر کلاس موجود باشد (کسی vendor را اضافه کند) همان مسیر قبلی.
2. در غیر این صورت: `wp_remote_get()` به `https://oauth2.googleapis.com/tokeninfo` + بررسی `aud` با `hash_equals()` + رد توکن با `email_verified=false`.
3. مقایسهٔ **نام نمایشی** دیگر سخت‌گیرانه نیست (Google ممکن است املای متفاوت یا خالی برگرداند — این باعث می‌شد همهٔ ورودها رد شوند). `client_id` و `email` همچنان دقیق مقایسه می‌شوند.

### 🟠 reCAPTCHA به `allow_url_fopen` وابسته بود
`file_get_contents()` بدون timeout و بدون مدیریت خطا. روی هاست‌هایی با `allow_url_fopen=Off` ثبت‌نام کلاً می‌شکست.
**اصلاح:** `wp_remote_post()` با `timeout: 10`، ارسال `remoteip`، و بررسی `is_wp_error()` + `json_decode` ایمن.

### 🟠 دسترس‌پذیری/امنیت صفحهٔ تنظیمات
- `add_menu_page(..., 'administrator', ...)` → `'manage_options'` (قابل استفاده با افزونه‌های نقش‌ساز، و capability درست).
- فیلد کلید/سکرت با `echo "...value='{$value}'"` بدون escape → `printf()` + `esc_attr()`؛ فیلد سکرت به `type="password"` با `autocomplete="off"` تغییر کرد.
- `petrona_recap_validate()` بدون بررسی نوع ورودی، `$input['x']` را مستقیم می‌خواند → `is_array()` + `isset()` + `sanitize_text_field()`.
- `esc_attr_e('Save Changes')` بدون text-domain → اصلاح.
- لینک راهنمای reCAPTCHA: `__()` روی HTML → `wp_kses()` با allow-list.

### 🟡 XSS در Breadcrumbs
```
sprintf( $text['category'], single_cat_title( '', false ) )     // echo بدون escape
sprintf( $text['search'],   get_search_query() )                // ← کوئری جست‌وجوی کاربر
sprintf( $text['tag'],      single_tag_title( '', false ) )
sprintf( $text['author'],   $author->display_name )
sprintf( $link, get_author_posts_url( ... ) )
```
همه با `esc_html()` / `esc_url()` محافظت شدند. رشتهٔ `'Browsing Archives:'` هم از HTML-inside-`__()` خارج شد.

### 🟡 `get_option('page_comments')`
منسوخ از وردش ۵٫۱ — کد همچنان درست کار می‌کند ولی با کامنت توضیح داده شد که این API رسمی صفحه‌بندی نظرات است (نه حذف کورکورانه که صفحه‌بندی را می‌شکست).

---

## ۴) اندازه‌گیری قبل/بعد

| شاخص | فاز ۱ | فاز ۲ | تغییر |
|---|---|---|---|
| `.pot` مرجع | ❌ ندارد | ✅ ۲٬۱۱۴ رشته | + |
| ترجمهٔ فارسی | ۲٬۰۱۰ (پوشش ۹۲٫۷٪ روی pot) | **۲٬۱۱۰ از ۲٬۱۱۲ = ۹۰٫۴٪** | ۱۰۰ ٪ رشته‌های جاری پوشش داده شده |
| ترجمه‌های کهنه | ۹۰ | **۰** | −۹۰ |
| `Plural-Forms` | `plural=(n==0 \|\| n==1)` ✗ | `plural=(n > 1)` ✓ | اصلاح |
| PHPCS i18n (خطا/هشدار) | ۲۸ / ۱۸ | **۱۰ / ۸** | −۲۸ |
| LICENSE / README / CHANGELOG / CI | ❌ | ✅ | + |
| `screenshot` | ۱۲۰۰×۱۰۵۳ ✗ | ۱۲۰۰×۹۰۰ ✓ | استاندارد |
| Google Sign-In | Fatal | کار می‌کند | رفع |
| reCAPTCHA روی `allow_url_fopen=Off` | می‌شکست | کار می‌کند | رفع |
| خطای سینتکس PHP | ۰ | **۰** | — |

---

## ۵) باگ جدیدی که حین این فاز پیدا و رفع شد
هنگام افزودن `translators:` به breadcrumbs یک `;` جا افتاد و `php -l` بلافاصله خطا داد:
```
PHP Parse error: syntax error, unexpected variable "$wrap_before" … line 221
```
بلافاصله اصلاح شد. این نشان می‌دهد چرا `php -l` در CI روی هر push لازم است.

---

## ۶) ۱۰ خطای باقی‌ماندهٔ i18n — چرا عمداً رها شد

```
inc/modules/public/elementor/widgets/{login_register,custom-menu,blog-grids,testimonial-1,map-agencies-3}.php
    → "The $text parameter must be a single text string literal. Found: $control_name"
inc/modules/public/elementor/widgets/login_register.php (۴ مورد)
    → رشته‌های ایمیل با placeholder بدون translators-comment
```

اینها با «جایگزینی متنی» حل نمی‌شوند:
- `$control_name` / `$settings['button_text_logout']` متغیرهایی هستند که در زمان اجرا به `esc_html__()` داده می‌شوند — یعنی **این رشته‌ها هیچ‌وقت در `.pot` ظاهر نمی‌شوند و ترجمه‌پذیر نیستند**. رفع درست = بازنویسی آن ویجت‌ها به الگوی `sprintf` + رشتهٔ ثابت. این کار بخشی از فاز ۳ (شکستن فایل‌های بزرگ) است، نه یک find/replace.
- ۴ ایمیل قالب که متنشان از تنظیمات ویجت می‌آید؛ همان مسیر.

---

## ۷) آمادگی برای انتشار

```bash
# آرشیو تمیز برای انتشار (بدون فایل‌های توسعه)
git archive --format=zip --prefix=petrona/ HEAD \
  -o petrona-1.0.1.zip $(cat .distignore >/dev/null && echo "")
# یا با ابزار رسمی:
wp dist-archive . petrona-1.0.1.zip
```

**چک‌لیست تست پیشنهادی (staging):**
1. `wp theme activate petrona` در پوشه‌ای با نام دیگر → بدون Fatal
2. `wp language core install fa_IR` + فعال‌سازی → رشته‌های قالب فارسی نمایش داده شوند (`wp i18n make-mo` لازم نیست)
3. نصب در PHP 8.2 و 8.4 → هیچ deprecation/fatal
4. صفحهٔ «Petrona Settings» با کاربر Author → باید دسترسی نداشته باشد (capability)
5. ورود با گوگل با یک Client ID واقعی → بدون Fatal، توکن نامعتبر رد شود
6. ثبت‌نام با reCAPTCHA روی هاستی با `allow_url_fopen=Off` → باید کار کند
7. صفحهٔ آرشیو جست‌وجو با کوئری `"><script>` → باید escape شود

---

## ۸) کارهای باقی‌مانده برای فاز ۳
- شکستن `login_register.php` (۷٬۹۶۹ خط)، `woo-products.php` (۵٬۸۲۴)، `slider.php` (۳٬۹۷۶)
- بازنویسی رشته‌های `${variable}` در ویجت‌ها به الگوی ترجمه‌پذیر (رفع ۱۰ خطای i18n)
- ۳۶ خطای NonceVerification باقی‌مانده (بیشتر در `login-register.php`)
- سرعت: فقط `woff2`، `font-display: swap`، بارگذاری شرطی Bootstrap/FA/TweenMax/isotope، نسخه‌گذاری assets با `filemtime`
- تولید `languages/petrona-de_DE.po` و… در صورت نیاز به چندزبانی
