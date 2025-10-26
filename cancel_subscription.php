<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subscription_id = $_POST['subscription_id'];
    $reason = $_POST['reason'];

    if (empty($reason)) {
        $reason = "تم الإلغاء بدون ذكر سبب.";
    }

    try {
        // 1. تغيير حالة الاشتراك إلى "ملغي"
        $sql_sub = "UPDATE subscriptions SET status = 'cancelled' WHERE id = ?";
        $stmt_sub = $pdo->prepare($sql_sub);
        $stmt_sub->execute([$subscription_id]);

        // 2. إضافة السبب كملاحظة من نوع "رأي"
        $sql_note = "INSERT INTO notes (subscription_id, type, content, is_resolved) 
                     VALUES (?, 'review', ?, 1)";
        $stmt_note = $pdo->prepare($sql_note);
        $stmt_note->execute([$subscription_id, "سبب الإلغاء: " . $reason]);

    } catch (PDOException $e) {
        die("Error cancelling subscription: " . $e->getMessage());
    }
}

// 3. ارجع للصفحة الرئيسية
header("Location: index.php");
exit;
?>