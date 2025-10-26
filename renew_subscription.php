<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id']) && isset($_POST['duration'])) {
    $subscription_id = $_POST['id'];
    $duration = $_POST['duration']; // مثل: +1 month, +3 months

    // قائمة بالمدد المسموح بها للأمان
    $allowed_durations = ['+1 month', '+3 months', '+6 months', '+1 year'];

    if (in_array($duration, $allowed_durations)) {
        
        // 1. جلب تاريخ التجديد الحالي
        $stmt = $pdo->prepare("SELECT renewal_date FROM subscriptions WHERE id = ?");
        $stmt->execute([$subscription_id]);
        $sub = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($sub) {
            // 2. إضافة المدة المحددة على التاريخ الحالي
            $sql = "UPDATE subscriptions SET renewal_date = DATE(renewal_date, ?) WHERE id = ?";
            $stmt_update = $pdo->prepare($sql);
            
            try {
                $stmt_update->execute([$duration, $subscription_id]);
            } catch (PDOException $e) {
                die("Error renewing subscription: " . $e->getMessage());
            }
        }
    } else {
        die("Invalid duration selected.");
    }
}

// 3. ارجع للصفحة الرئيسية
header("Location: index.php");
exit;
?>