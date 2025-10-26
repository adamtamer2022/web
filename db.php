<?php
try {
    $pdo = new PDO('sqlite:subs.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// 1. تعديل جدول الاشتراكات (إضافة حقول جديدة)
try {
    $pdo->exec("ALTER TABLE subscriptions ADD COLUMN domain VARCHAR(255)");
    $pdo->exec("ALTER TABLE subscriptions ADD COLUMN category VARCHAR(50)");
} catch (PDOException $e) {
    // تجاهل الخطأ لو الحقول موجودة بالفعل
}

// 2. إنشاء جدول الاشتراكات (بالتعديلات الجديدة لو مش موجود)
$pdo->exec("CREATE TABLE IF NOT EXISTS subscriptions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    cost DECIMAL(10, 2) NOT NULL,
    plan_details TEXT,
    renewal_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active', 
    reminder_days INTEGER DEFAULT 5, -- تم التعديل إلى 5 أيام
    domain VARCHAR(255),
    category VARCHAR(50)
)");

// 3. إنشاء جدول الملاحظات (كما هو)
$pdo->exec("CREATE TABLE IF NOT EXISTS notes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    subscription_id INTEGER,
    type VARCHAR(20) NOT NULL DEFAULT 'review',
    content TEXT NOT NULL,
    is_resolved BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id)
)");

// 4. إنشاء جدول الخدمات المقترحة (الجديد)
$pdo->exec("CREATE TABLE IF NOT EXISTS suggested_services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    domain VARCHAR(255)
)");

// 5. إضافة اقتراحات (هنركز على الفيديو)
try {
    // هنحذف القدام عشان نضمن الاقتراحات الجديدة بس
    $pdo->exec("DELETE FROM suggested_services"); 
    
    // إضافة اقتراحات الفيديو
    $pdo->exec("INSERT INTO suggested_services (name, description, category, domain) 
                VALUES 
                ('Netflix', 'خدمة بث أفلام ومسلسلات عالمية', 'Video', 'netflix.com'),
                ('Shahid', 'محتوى عربي أصلي ومسلسلات', 'Video', 'shahid.net'),
                ('Watch IT', 'محتوى مصري حصري', 'Video', 'watchit.com'),
                ('OSN+', 'أفلام هوليوود ومحتوى HBO', 'Video', 'osnplus.com'),
                ('Yango Play', 'أفلام وموسيقى في تطبيق واحد', 'Video', 'play.yango.com'),
                ('Prime Video', 'خدمة أمازون للأفلام والمسلسلات', 'Video', 'primevideo.com'),
                ('Apple TV+', 'محتوى أصلي من أبل', 'Video', 'tv.apple.com'),
                ('Disney+', 'أفلام ديزني ومارفل وستار وورز', 'Video', 'disneyplus.com')
                ");
} catch (PDOException $e) {
    // تجاهل الخطأ
}
// 6. إضافة حقل التقييم (النجوم)
try {
    // تقييم افتراضي 5 نجوم
    $pdo->exec("ALTER TABLE subscriptions ADD COLUMN rating INTEGER DEFAULT 5");
} catch (PDOException $e) {
    // تجاهل الخطأ لو الحقل موجود بالفعل
}

// 7. تعديل جدول الملاحظات (Notes)
try {
    // parent_note_id لربط التحديثات بالمشكلة الأصلية
    $pdo->exec("ALTER TABLE notes ADD COLUMN parent_note_id INTEGER DEFAULT NULL");
    
    // status بدلاً من is_resolved لإضافة حالات مختلفة
    // (open, in_progress, resolved)
    $pdo->exec("ALTER TABLE notes ADD COLUMN status VARCHAR(20) DEFAULT 'open'");
    
    // (اختياري) نقل البيانات القديمة من is_resolved إلى status
    $pdo->exec("UPDATE notes SET status = 'resolved' WHERE is_resolved = 1 AND status = 'open'");
    $pdo->exec("UPDATE notes SET status = 'open' WHERE is_resolved = 0 AND status = 'open'");

} catch (PDOException $e) {
    // تجاهل الخطأ لو الحقول موجودة
}

// 8. إنشاء جدول المرفقات (الجديد)
$pdo->exec("CREATE TABLE IF NOT EXISTS attachments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    note_id INTEGER,
    file_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (note_id) REFERENCES notes(id)
)");

// 9. التأكد من وجود مجلد UPLOADS
if (!is_dir('uploads')) {
    mkdir('uploads', 0755, true);
}
?>