<?php
require 'db.php';

if (isset($_GET['id'])) {
    $suggestion_id = $_GET['id'];

    // 1. جلب بيانات الخدمة المقترحة
    $stmt = $pdo->prepare("SELECT * FROM suggested_services WHERE id = ?");
    $stmt->execute([$suggestion_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($service) {
        // 2. إضافة الخدمة لجدول اشتراكاتك
        $sql = "INSERT INTO subscriptions (name, domain, cost, renewal_date, status, plan_details, category) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        // 3. بنحطها كـ "بفكر فيه" بقيم افتراضية
        $stmt->execute([
            $service['name'],
            $service['domain'],
            0, // تكلفة 0
            date('Y-m-d'), // تاريخ اليوم
            'considering', // الحالة: بفكر فيه
            'باقة افتراضية (تحتاج تعديل)',
            $service['category']
        ]);
    }
}

// 4. ارجع للصفحة الرئيسية
header("Location: index.php");
exit;
?>