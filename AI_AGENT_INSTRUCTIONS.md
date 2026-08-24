# تعليمات العمل للـ AI Agent (Antigravity / Claude)

> هدف الملف: توجيه أي AI Agent يشتغل على المشروع بطريقة منظمة وقابلة للمراجعة خطوة بخطوة. اقرأ `REQUIREMENTS.md` بالكامل الأول قبل أي كود.

---

## 1. قاعدة العمل الأساسية: Module by Module

**متبنيش السيستم كله مرة واحدة.** اشتغل بالترتيب ده، ووقف بعد كل خطوة للمراجعة:

1. **Setup:** Laravel project + Database + `.env` + الـ Migrations الأساسية.
2. **Users & Auth:** جدول `users` (+ عمود `notification_delay_minutes`)، Login بسيط (Breeze/Fortify)، الحسابات يدويًا للمالكين بس (Seeder).
3. **Services & Packages:** Models + Migrations + CRUD (Blade) للخدمات والباقات، مرتبطة بالحلاق المسجّل دخوله (`user_id`).
4. **Customers:** Model + Migration + CRUD، مع `user_id` (per-barber)، و Validation تحذير تكرار التليفون (مش منع، وضمن عملاء الحلاق نفسه).
5. **Queue System:** جدول `queue_tickets` + منطق إضافة كوبون + Validation عدم تكرار الرقم بين الكوبونات الشغالة + طباعة الكبون (PDF).
6. **صفحة الصالة (Live Queue - Livewire):** عرض كوبونات الحلاق live + أكشنز (بدأ الحلاقة / نادي اللي بعده / لغي / فاتورة).
7. **Invoicing:** `invoices` + `invoice_items` (بـ `quantity`) + إنشاء الفاتورة مع الخصم والحساب + التعديل والإلغاء (Void).
8. **Notifications:** الزرار اليدوي "نادي اللي بعده" + الـ backup timer + جدول `notifications` + عرضها live.
9. **Reports & Daily Closure:** التقارير بالفلترة (يومي/أسبوعي/شهري) + زرار قفل اليوم وإعادة الفتح (`daily_closures`).

**بعد كل مرحلة:** Commit منفصل بوصف واضح للي اتعمل.

---

## 2. Laravel Conventions المطلوب اتباعها

- **Form Requests:** أي Validation في Form Request (`php artisan make:request`)، مش inline.
- **Eloquent Relationships:** `hasMany`, `belongsTo`, `morphTo` (لـ `invoice_items` polymorphic) بدل Raw Queries.
- **Service Classes:** أي منطق معقد (حساب الفاتورة، منطق أرقام الكوبونات، قفل اليوم) في `app/Services/`، مش في الـ Controller.
- **Route Naming:** Route Model Binding + Named Routes واضحة (`barbers.queue.index`).
- **Blade Components:** `<x-...>` للعناصر المتكررة (Cards, Modals).
- **Authorization (Policies):** كل حلاق يشوف بياناته هو بس (خدماته، عملاءه، صالته، فواتيره، تقاريره، إشعاراته). **ده أهم نقطة** — نفس الصلاحيات لكن عزل كامل للبيانات.
- **Migrations:** أسماء واضحة، Foreign Keys مع `onDelete` مناسب.

---

## 3. نقاط حرجة لازم الـ Agent ينتبهلها

- **عزل بيانات الحلاقين:** أهم نقطة. كل Query يتفلتر بـ `user_id` بتاع الحلاق المسجّل دخوله (Global Scope أو فلترة صريحة). **ده بيشمل `customers`** كمان (per-barber).
- **Uniqueness رقم الكوبون:** التحقق ضد الكوبونات `status IN ('waiting','serving')` في نفس اليوم لنفس الحلاق بس — مش ضد كل الأرقام التاريخية. والأرقام قابلة لإعادة الاستخدام بعد `completed`/`cancelled`.
- **تكرار تليفون العميل:** تحذير بس (مش منع، ومش unique constraint). الفحص application-level وضمن عملاء الحلاق نفسه.
- **الإشعار (يدوي + backup):**
  - الأساس زرار "نادي اللي بعده" → يعلّم أصغر كوبون `waiting` بـ `notified_at` ويطلّع `tel:`/`wa.me` للعميل.
  - الـ backup timer: Scheduled/Queue Job يفحص التذاكر `serving` اللي عدّى على `serving_started_at` بتاعها `notification_delay_minutes` (per-barber) **ولسه محدش اتنده** → يبعت إشعار تذكير. استخدم Task Scheduling، مش Cron يدوي.
- **Snapshot الأسعار:** الفاتورة تحفظ `price_snapshot` + `quantity` وقت البيع، مش تعتمد على سعر الخدمة الحالي.
- **إلغاء الفاتورة = Void مش Delete:** `status = voided` (+ `voided_at`)، وتتشال من حسابات الإيراد بس تفضل في الداتا. التقارير تحسب الفواتير `active` بس.
- **قفل اليوم per-barber:** `daily_closures` بـ `user_id` + `closure_date`، قابل لإعادة الفتح.

---

## 4. Git Workflow

- Branch لكل Module (`feature/queue-system`, `feature/invoicing`...).
- Commit بعد كل خطوة منطقية صغيرة.
- **راجع كل Diff قبل الـ Merge.**
- متسيبش الـ Agent يعمل `migrate:fresh` على بيانات حقيقية — استخدم `.env.testing`.

---

## 5. Testing (موصى بيه)

Feature Tests للـ Flows الحرجة: إنشاء كوبون، منع تكرار الرقم الشغّال، إعادة استخدام الرقم، إنشاء فاتورة + حساب الخصم، Void الفاتورة، وعزل بيانات الحلاقين (حلاق مايشوفش بيانات التاني). مش لازم 100% Coverage في الـ MVP.

---

## 6. المكتبات والحزم المقترحة (Packages)

### 🔥 أساسية
- **Laravel Livewire:** لصفحة الصالة (تحديث live) وعرض الإشعارات لحظيًا.
- **Laravel Task Scheduling + Queues** (Database Driver كافي): للـ backup timer بتاع الإشعار.
- **barryvdh/laravel-dompdf:** **طباعة الكبون (رقم الدور) والفاتورة** كـ PDF.
- **propaganistas/laravel-phone:** التحقق من أرقام التليفونات المصرية (010/011/012/015).

### 🟡 مفيدة
- **spatie/laravel-activitylog:** تسجيل تعديل/إلغاء الفواتير (مهم مع دعم الـ edit/void).
- **maatwebsite/laravel-excel:** تصدير تقارير الحلاقين لو احتاجوها.

### 🔧 تطوير بس
- **barryvdh/laravel-debugbar:** مراجعة الـ Queries والأداء.

### ملاحظة عن الإشعارات (قرار)
**استخدم جدول `notifications` مخصص** (أعمدة صريحة: `user_id`, `queue_ticket_id`, `message`, `is_read`) مش Laravel Notifications المدمج — أوضح وأسهل تعمله join مع الطابور وتعرضه بـ Livewire لنوع إشعار واحد زي ده.

### ⚠️ ملاحظة مالية مهمة
**خزّن كل القيم المالية كـ Integer بالقرش** مش Decimal بالجنيه — لتجنب مشاكل الـ Floating Point في الخصومات والإجماليات. التحويل للجنيه وقت العرض بس.

---

## 7. مرجع سريع: Database Schema

راجع قسم "Database Schema" في `REQUIREMENTS.md` للتفاصيل الكاملة قبل كتابة أي Migration.
