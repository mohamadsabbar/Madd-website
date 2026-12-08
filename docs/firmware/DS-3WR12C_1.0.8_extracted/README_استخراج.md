# استخراج firmware راوتر Hikvision DS-3WR12C

**الملف المصدر:** DS-3WR12C_EN_STD_1.0.8_250830_release.bin (النسخة المفكوكة)
**تاريخ الاستخراج:** 2026-12-08

## بنية الـ firmware
- ترويسة RTK0 (معالج Realtek، MIPS little-endian)
- كتلة واحدة مضغوطة LZMA: 1.74MB → 6.33MB
- **نظام التشغيل: eCos** (نظام أحادي الصورة — ليس Linux، لا يوجد squashfs منفصل)
- واجهة الويب (تطبيق React) وكل الأصول مدمجة كبيانات داخل صورة eCos

## ما تم استخراجه
- html/ : صفحات ووثائق HTML (13 ملف) — أهمها login/index
- js/   : كتل JavaScript من حزم React المصغّرة (93 ملف)
- css/  : أنماط الواجهة (5 ملف)
- img/  : صور (PNG 375×667 + أيقونات JPEG)

## قائمة أصول الواجهة (كما هي داخل الـ firmware)
تطبيق React/webpack بالصفحات: login.html, index.html, quickset.html,
network-diagnose.html, loginsuccess.html, loginerror.html, /auth/dynamic.html
وملفات JS مقسّمة (code-splitting):
  /css/0.7c8f.min.css
  /css/27.4f9e.min.css
  /css/30.666e.min.css
  /css/31.d200.min.css
  /css/33.92ae.min.css
  /css/34.b880.min.css
  /css/35.f044.min.css
  /css/36.5f87.min.css
  /css/38.becd.min.css
  /css/39.7659.min.css
  /js/0.7c8f.js
  /js/1.658b.js
  /js/10.08c7.js
  /js/11.80b2.js
  /js/12.5f68.js
  /js/13.5b13.js
  /js/14.ea58.js
  /js/15.8805.js
  /js/16.088a.js
  /js/17.19d1.js
  /js/18.941e.js
  /js/19.3f02.js
  /js/2.b38b.js
  /js/20.02d7.js
  /js/21.7dc4.js
  /js/22.a03d.js
  /js/23.6e98.js
  /js/24.e24d.js
  /js/25.986f.js
  /js/26.38a8.js
  /js/27.4f9e.js
  /js/28.5902.js
  /js/29.c28e.js
  /js/3.5340.js
  /js/30.666e.js
  /js/31.d200.js
  /js/32.708d.js
  /js/33.92ae.js
  /js/34.b880.js
  /js/35.f044.js
  /js/36.5f87.js
  /js/37.5fc3.js
  /js/38.becd.js
  /js/39.7659.js
  /js/4.b373.js
  /js/5.cf15.js
  /js/6.5fa7.js
  /js/7.df5b.js
  /js/8.0758.js
  /js/9.a965.js

## ملاحظات مهمة
- هذه الملفات **للقراءة والفهم فقط**. المحتوى مصغّر (minified) ومجمّع، وليس شجرة ملفات أصلية.
- النسخة المشفّرة (_crypt.bin) هي ما يَقبله الراوتر عند الترقية، وتحتاج مفتاح Hikvision.
- لا يمكن إعادة تجميع هذه الملفات في firmware يُركّب على الجهاز بدون المفتاح + خطر تعطيل الراوتر.
