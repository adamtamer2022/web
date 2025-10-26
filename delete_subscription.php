<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $subscription_id = $_POST['id'];

    try {
        // 1. (مهم) امسح الملاحظات المتعلقة بالاشتراك ده الأول
        $stmt_notes = $pdo->prepare("DELETE FROM notes WHERE subscription_id = ?");
        $stmt_notes->execute([$subscription_id]);

        // 2. امسح الاشتراك نفسه
        $stmt_subs = $pdo->prepare("DELETE FROM subscriptions WHERE id = ?");
        $stmt_subs->execute([$subscription_id]);

    } catch (PDOException $e) {
        die("Error deleting subscription: " . $e->getMessage());
    }
}

// 3. ارجع للصفحة الرئيسية
header("Location: index.php");
exit;
?>