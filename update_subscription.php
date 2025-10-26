<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. جلب كل البيانات من الفورم
    $id = $_POST['id'];
    $name = $_POST['name'];
    $domain = $_POST['domain'];
    $cost = $_POST['cost'];
    $plan_details = $_POST['plan_details'];
    $renewal_date = $_POST['renewal_date'];
    $status = $_POST['status'];
    $rating = $_POST['rating']; // (((( إضافة: جلب التقييم ))))

    // 2. تحديث البيانات في قاعدة البيانات
    $sql = "UPDATE subscriptions SET 
                name = ?, domain = ?, cost = ?, 
                plan_details = ?, renewal_date = ?, status = ?,
                rating = ?  /* (((( إضافة: تحديث التقييم )))) */
            WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    
    try {
        // (((( إضافة: تمرير التقييم للـ execute ))))
        $stmt->execute([$name, $domain, $cost, $plan_details, $renewal_date, $status, $rating, $id]);
    } catch (PDOException $e) {
        die("Error updating subscription: " . $e->getMessage());
    }
}

// 3. ارجع للصفحة الرئيسية
header("Location: index.php");
exit;
?>