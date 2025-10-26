<?php
// 1. جلب ملف الاتصال بقاعدة البيانات
require 'db.php';

// 2. التأكد أن البيانات جاية من الفورم (بطريقة POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 3. سحب كل البيانات اللي جاية من الفورم
    $name = $_POST['name'];
    $domain = $_POST['domain'];
    $cost = $_POST['cost'];
    $renewal_date = $_POST['renewal_date'];
    $status = $_POST['status'];
    $reminder_days = $_POST['reminder_days'];
    
    // (((( تعديل 1: جلب تفاصيل الباقة من الفورم ))))
    // لو الخانة فاضية، حط قيمة افتراضية
    $plan_details = $_POST['plan_details'];
    if (empty($plan_details)) {
        $plan_details = "باقة أساسية"; 
    }

    // (((( تعديل 2: تحديد الفئة (مؤقتاً) ))))
    // ممكن لاحقاً تضيف خانة للفئة برضه
    $category = "Video"; // قيمة افتراضية

    // 4. تجهيز جملة الإدخال (INSERT) بطريقة آمنة
    $sql = "INSERT INTO subscriptions (name, domain, cost, renewal_date, status, plan_details, category, reminder_days) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    
    // 5. تنفيذ الإدخال
    try {
        $stmt->execute([$name, $domain, $cost, $renewal_date, $status, $plan_details, $category, $reminder_days]);
        
        // 6. بعد ما الإضافة تنجح، رجّع المستخدم للصفحة الرئيسية
        header("Location: index.php");
        exit; // مهم جداً نوقف الكود بعد التحويل

    } catch (PDOException $e) {
        // لو حصل خطأ في الإدخال
        die("خطأ في إضافة الاشتراك: " . $e->getMessage());
    }

} else {
    // لو حد حاول يفتح الملف ده مباشر من المتصفح
    echo "This page cannot be accessed directly.";
    // رجّعه للرئيسية برضه
    header("Location: index.php");
    exit;
}
?>