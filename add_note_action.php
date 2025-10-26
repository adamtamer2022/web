<?php
require 'db.php';

// (دالة مساعدة لرفع الملفات)
function upload_attachment($file_input, $note_id, $pdo) {
    if (isset($file_input) && $file_input['error'] == 0) {
        $target_dir = "uploads/";
        // اسم ملف فريد
        $file_name = uniqid() . '-' . basename($file_input["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($file_input["tmp_name"], $target_file)) {
            // حفظ المسار في الداتابيز
            $sql = "INSERT INTO attachments (note_id, file_path) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$note_id, $target_file]);
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subscription_id = $_POST['subscription_id'];
    $type = $_POST['type'];
    $content = $_POST['content'];

    // تحديد الحالة الافتراضية
    $status = ($type == 'problem') ? 'open' : 'resolved'; // المشاكل تبدأ "مفتوحة"
    
    $sql = "INSERT INTO notes (subscription_id, type, content, status, parent_note_id) 
            VALUES (?, ?, ?, ?, NULL)"; // (NULL = هذه ملاحظة أصلية)
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$subscription_id, $type, $content, $status]);
        
        // جلب ID الملاحظة
        $note_id = $pdo->lastInsertId();
        
        // (((( إضافة: معالجة رفع المرفق ))))
        upload_attachment($_FILES['attachment'], $note_id, $pdo);

        // (((( إضافة: خصم التقييم لو المشكلة جديدة ))))
        if ($type == 'problem') {
            $sql_update_rating = "UPDATE subscriptions SET rating = MAX(0, rating - 1) 
                                  WHERE id = ?";
            $stmt_rating = $pdo->prepare($sql_update_rating);
            $stmt_rating->execute([$subscription_id]);
        }
        
        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error adding note: " . $e->getMessage());
    }
}

// ارجع لصفحة الملاحظات
header("Location: view_subscription.php?id=" . $subscription_id);
exit;
?>