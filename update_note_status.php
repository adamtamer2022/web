<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $note_id = $_POST['note_id'];
    $subscription_id = $_POST['subscription_id'];
    $new_status = $_POST['new_status']; // (open, in_progress, resolved)

    // التأكد أن الحالة المرسلة مسموح بها
    if (!in_array($new_status, ['open', 'in_progress', 'resolved'])) {
        header("Location: view_subscription.php?id=" . $subscription_id);
        exit;
    }

    try {
        // 1. جلب بيانات الملاحظة (لمعرفة حالتها وهل هي أساسية أم لا)
        $stmt_check = $pdo->prepare("SELECT status, parent_note_id FROM notes WHERE id = ?");
        $stmt_check->execute([$note_id]);
        $note_data = $stmt_check->fetch(PDO::FETCH_ASSOC);

        $current_status = $note_data['status'];
        $is_parent_note = ($note_data['parent_note_id'] === NULL);

        // 2. تحديث الحالة
        $sql = "UPDATE notes SET status = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$new_status, $note_id]);

        // (((( تعديل: منطق النجوم ينطبق فقط على المشاكل الأساسية ))))
        if ($is_parent_note) {
            
            // (أ) إذا تم "الحل" (وكانت مفتوحة أو جارية) -> أضف نجمة
            if ($new_status == 'resolved' && $current_status != 'resolved') {
                $sql_rating = "UPDATE subscriptions SET rating = MIN(5, rating + 1) WHERE id = ?";
                $pdo->prepare($sql_rating)->execute([$subscription_id]);
            }
            
            // (ب) (((( إضافة: إذا تم "إعادة الفتح" (لم يتم الحل) ))))
            // (وكانت "محلولة") -> اخصم نجمة
            if ($new_status == 'open' && $current_status == 'resolved') {
                $sql_rating = "UPDATE subscriptions SET rating = MAX(0, rating - 1) WHERE id = ?";
                $pdo->prepare($sql_rating)->execute([$subscription_id]);
            }
        }

    } catch (PDOException $e) {
        die("Error updating status: " . $e->getMessage());
    }
}

// ارجع لصفحة الملاحظات
header("Location: view_subscription.php?id=" . $subscription_id);
exit;
?>