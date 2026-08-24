# تعليمات العمل للـ AI Agent (Antigravity / Claude)

> هدف هذا الملف: توجيه أي AI Agent (زي Claude داخل Antigravity) يشتغل على المشروع ده بطريقة احترافية، منظمة، وقابلة للمراجعة خطوة بخطوة. اقرأ ملف `REQUIREMENTS.md` بالكامل الأول قبل ما تبدأ أي كود.

---

## 1. قاعدة العمل الأساسية: Module by Module

**متبنيش السيستم كله مرة واحدة.** اشتغل بالترتيب ده، ووقف بعد كل خطوة عشان المطور يراجع قبل ما تكمل:

1. **Setup:** Laravel project setup + Database connection + `.env` + الـ Migrations الأساسية.
2. **Users & Auth:** جدول `users`، نظام Login بسيط (Laravel Breeze/Fortify مناسب، بدون تسجيل عام - الحسابات بتتعمل يدويًا فقط للمالكين).
3. **Services & Packages:** الـ Models والـ Migrations والـ CRUD (Blade Views) لإدارة الخدمات والباقات، مرتبطة بالحلاق المسجل دخوله.
4. **Customers:** Model + Migration + CRUD، مع الـ Validation الخاصة بتحذير تكرار رقم التليفون (مش منع).
5. **Queue System:** جدول `queue_tickets` + منطق إضافة كوبون جديد + الـ Validation الخاصة بعدم تكرار الرقم بين الكوبونات الشغالة.
6. **صفحة الصالة (Live Queue View):** عرض الكوبونات الشغالة لكل حلاق + منطق الـ Modal (فاتورة / إلغاء).
7. **Invoicing:** جدول `invoices` + `invoice_items` + صفحة إنشاء الفاتورة مع الخصم والحساب التلقائي.
8. **Notifications:** منطق الـ Timer + جدول `notifications` + عرضها للحلاق.
9. **Reports:** صفحة التقارير مع الفلترة (يومي/أسبوعي/شهري).

**بعد كل مرحلة:** اعمل Commit منفصل، واكتب في رسالة الـ Commit إيه اللي اتعمل بالظبط.

---

## 2. Laravel Conventions المطلوب اتباعها

- **Form Requests:** أي عملية Validation (مش inline في الـ Controller) — استخدم `php artisan make:request`.
- **Eloquent Relationships:** استخدم العلاقات بشكل صريح (`hasMany`, `belongsTo`, `morphTo`) بدل الـ Raw Queries قدر الإمكان.
- **Service Classes:** أي منطق معقد (زي حساب الفاتورة، أو منطق إعادة استخدام أرقام الكوبونات) يتحط في Service Class منفصل جوه `app/Services/`، مش جوه الـ Controller مباشرة.
- **Route Naming:** استخدم Route Model Binding و Named Routes بشكل واضح (`barbers.queue.index` مثلًا).
- **Blade Components:** استخدم Blade Components (`<x-...>`) للعناصر المتكررة زي الـ Cards والـ Modals بدل تكرار الكود.
- **Authorization:** استخدم Laravel Policies للتأكد إن كل حلاق بيشوف بياناته هو بس (خدماته، صالته، فواتيره، تقاريره) — **ده مهم جدًا** لأن الاتنين نفس الصلاحيات لكن كل واحد لازم يشوف بياناته هو بس مش بيانات التاني.
- **Migrations:** كل Migration ليها اسم واضح ومنطقي، واستخدم Foreign Keys مع `onDelete` مناسب (Cascade أو Restrict حسب الحالة).

---

## 3. نقاط حرجة لازم الـ Agent ينتبهلها

- **عزل بيانات الحلاقين عن بعض:** ده أهم نقطة في السيستم كله. كل Query لازم يتفلتر بـ `user_id` بتاع الحلاق المسجل دخوله (Global Scope أو فلترة صريحة في كل Controller).
- **Uniqueness رقم الكوبون:** التحقق بيتم فقط ضد الكوبونات اللي `status IN ('waiting', 'serving')` في نفس اليوم لنفس الحلاق — مش ضد كل الأرقام التاريخية.
- **الـ Timer بتاع الإشعارات:** لازم يبدأ من لحظة تغيير حالة الكوبون لـ `serving`، مش من لحظة إنشاءه. فكر في استخدام Laravel Scheduled Jobs أو Queue Jobs للتحقق الدوري، مش Cron يدوي بسيط.
- **Snapshot الأسعار:** أي فاتورة لازم تحفظ السعر وقت البيع (`price_snapshot`) وليس تعتمد على سعر الخدمة الحالي، حتى لو الحلاق غيّر السعر الافتراضي بعدين.

---

## 4. Git Workflow

- Branch منفصل لكل Module (`feature/queue-system`, `feature/invoicing`... إلخ).
- Commit بعد كل خطوة منطقية صغيرة، مش كل السيستم مرة واحدة.
- **راجع كل Diff قبل الـ Merge على main/master.**
- متسيبش الـ Agent يعمل `migrate:fresh` على بيانات حقيقية — استخدم بيئة `.env.testing` منفصلة.

---

## 5. Testing (اختياري لكن موصى بيه)

- Feature Tests أساسية للـ Flows الحرجة (إنشاء كوبون، منع تكرار الرقم، إنشاء فاتورة، حساب الخصم).
- مفيش داعي لـ 100% Coverage في الـ MVP، بس الـ Flows دي بالذات لازم تتغطى لأنها قلب السيستم.

---

## 6. المكتبات والحزم المقترحة (Packages)

### 🔥 أساسية (استخدمها من البداية)
- **Laravel Livewire:** لصفحة "الصالة" (تحديث لحظي بدون Refresh عند إضافة/إلغاء كوبون) وعرض الإشعارات لحظيًا.
- **Laravel Notifications (مدمجة في Laravel، مفيش تنصيب إضافي):** استخدم الـ Database Channel للإشعارات الداخلية بدل ما تبني نظام مخصص من الصفر.
- **Laravel Task Scheduling + Queues (مدمجين، Database Queue Driver كافي):** لتشغيل الفحص الدوري لحساب هل عدّى وقت الـ Notification Delay ولا لأ.
- **propaganistas/laravel-phone:** للتحقق من صحة أرقام التليفونات المصرية (010/011/012/015) وقت تسجيل العميل.

### 🟡 مفيدة (حسب الحاجة)
- **barryvdh/laravel-dompdf:** لطباعة الفاتورة كـ PDF بشكل احترافي.
- **maatwebsite/laravel-excel:** لتصدير تقارير الحلاقين (Excel) لو احتاجوها.
- **spatie/laravel-activitylog:** لتسجيل من عمل إيه وإمتى (مفيد لو حصل خلاف على فاتورة اتلغت مثلاً).
- **Laravel Breeze:** لعمل الـ Login بتاع ابو آدم وابو مالك بسرعة (بدون حاجة لـ Package صلاحيات لأن الاتنين نفس الصلاحيات).

### 🔧 أدوات تطوير بس (مش هتتشحن في الإنتاج)
- **barryvdh/laravel-debugbar:** لمراجعة الـ Queries وأداء كل صفحة أثناء التطوير.

### ⚠️ ملاحظة تقنية مهمة (مش Package)
**تخزين كل القيم المالية (أسعار، خصومات، إجماليات) كـ Integer بالقرش وليس Decimal بالجنيه.** ده بيتجنب مشاكل التقريب الكلاسيكية (Floating Point Precision) اللي بتحصل في أي نظام فيه حسابات مالية وخصومات. التحويل للعرض بالجنيه بيتم بس وقت العرض في الـ View.

---

## 7. مرجع سريع: Database Schema

راجع قسم "Database Schema" في ملف `REQUIREMENTS.md` للتفاصيل الكاملة لكل Table والعلاقات بينها قبل كتابة أي Migration.
