# فاز ۳ — پاک‌سازی مکانیکی کد (phpcbf)

این فاز صرفاً **قالب‌بندی و سبک** است. هدفش این نبود که منطق برنامه تغییر کند؛ هدف این بود که بک‌لاگ عظیم تخلفات سبک کنار برود تا در فازهای بعد فقط چیزهایی بمانند که **واقعاً** به تصمیم انسانی نیاز دارند.

## نتیجه

| سنجه | قبل | بعد |
|---|---|---|
| مجموع تخلفات PHPCS | ۵۰٬۴۱۰ | **۳٬۷۸۷** |
| کاهش | — | **۹۲٫۵٪** |
| فایل‌های دارای تخلف | ۱۸۳ | ۱۶۲ |
| فایل‌های بازنویسی‌شده | — | ۱۷۵ |
| خطای نحوی (`php -l`) | ۰ | **۰** (۱۸۸ فایل) |

بیشترین قواعدی که صفر شدند:

| قاعده | قبل | بعد |
|---|---|---|
| `Generic.WhiteSpace.DisallowSpaceIndent.SpacesUsed` | ۱۳٬۰۸۶ | ۰ |
| `WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned` | ۸٬۹۰۶ | ۰ |
| `Universal.Arrays.DisallowShortArraySyntax.Found` | ۴٬۵۱۶ | ۰ |
| `PEAR.Functions.FunctionCallSignature.SpaceAfterOpenBracket` | ۳٬۱۹۹ | ۰ |
| `PEAR.Functions.FunctionCallSignature.SpaceBeforeCloseBracket` | ۳٬۱۹۵ | ۰ |
| `Squiz.WhiteSpace.SuperfluousWhitespace.EndLine` | ۱٬۳۶۴ | ۰ |

## روش اعتبارسنجی

بازنویسی ۱۷۵ فایل بدون تست دستی خطرناک است، بنابراین سه بررسی مستقل انجام شد:

1. **نحو:** `php -l` روی تمام ۱۸۸ فایل — پاک.
2. **HTML خروجی:** محتوای همهٔ بلوک‌های `T_INLINE_HTML` هر فایل، قبل و بعد از بازنویسی، پس از حذف فاصله‌ها مقایسه شد — **در ۱۷۵ فایل بایت‌به‌بایت یکسان**. یعنی هیچ مارک‌آپی از قلم نیفتاده و هیچ `?>`ای گم نشده.
3. **جریان توکن:** ساختار توکن هر فایل (با نرمال‌سازی `array()`↔`[]`، `""`↔`''`، `intval()`↔`(int)`، `else if`↔`elseif`، فاصله و کامنت) مقایسه شد. جای `++`/`--` در هیچ فایلی عوض نشده و `echo sprintf(...)`→`printf(...)` معادل است.

## تغییرهای معنایی (آگاهانه، همه بی‌خطر)

| نوع | مثال | چرا بی‌خطر است |
|---|---|---|
| `[]` → `array()` | `return ['techt-category']` | معادل کامل |
| حذف `\` از `use` | `use \Elementor\Control_Select2;` | `use` همیشه مطلق است |
| `else if` → `elseif` | `} else if ( 1 === $layout ) {` | معادل کامل |
| `! ! $x` → `(bool) $x` | `$has_image = (bool) ...` | معادل کامل در مقدار بولی |
| `echo sprintf(...)` → `printf(...)` | `class-techt-core-utility.php` | خروجی یکسان |
| `?>` حذف‌شده در پایان فایل | `templates/testimonial-1/index.php` | بی‌اثر؛ whitespace انتهایی حذف می‌شود |
| `(boolean)` → `(bool)`، `Class`→`class`، `NULL`→`null` | چند فایل | یکسان‌سازی حروف |

## کاری که انجام **نشد**

- هیچ بازآرایی منطقی، تغییر شرط، یا جابه‌جایی حلقه انجام نشد.
- `continue-on-error` در CI **هنوز** برداشته نشده؛ بعد از رسیدن تخلفات به صفر منطقی‌تر است.
- ۳٬۷۸۷ مورد باقی‌مانده عمداً دست‌نخورده ماندند چون خودکار قابل رفع نیستند.

## باقی‌مانده — دسته‌بندی برای فاز بعد

| تعداد | قاعده | ماهیت |
|---|---|---|
| ۷۷۷ | `PrefixAllGlobals.NonPrefixedVariableFound` | متغیرهای سراسری بدون پیشوند |
| ۶۱۶ | `StrictComparisons.LooseEqual` | مقایسهٔ `==` که باید `===` شود |
| ۶۱۱ | `EscapeOutput.OutputNotEscaped` | خروجی escape‌نشده — **امنیتی** |
| ۵۳۶ | `YodaConditions.NotYoda` | سبک؛ کم‌اهمیت |
| ۱۹۹ | `PrefixAllGlobals.NonPrefixedHooknameFound` | نام hook بدون پیشوند |
| ۱۵۱ | `Squiz.PHP.CommentedOutCode.Found` | کد کامنت‌شده |
| ۱۳۲ | `StrictComparisons.LooseNotEqual` | مقایسهٔ `!=` |
| ۵۴ | `NonceVerification.Recommended` | بررسی nonce — **امنیتی** |

اولویت فاز بعد: **`EscapeOutput` (۶۱۱) و `NonceVerification` (۵۴)** چون اثر امنیتی دارند؛ بقیه سبکی‌اند.
