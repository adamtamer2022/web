<?php
require 'db.php';

// (دالة مساعدة لرفع الملفات)
function upload_attachment($file_input, $note_id, $pdo) {
    if (isset($file_input) && $file_input['error'] == 0) {
        $target_dir = "uploads/";
        $file_name = uniqid() . '-' . basename($file_input["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($file_input["tmp_name"], $target_file)) {
            $sql = "INSERT INTO attachments (note_id, file_path) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$note_id, $target_file]);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subscription_id = $_POST['subscription_id'];
    $parent_note_id = $_POST['parent_note_id']; // ID المشكلة الأصلية
    $content = $_POST['content'];

    // (((( تعديل 1: التحديث الجديد هو "مهمة فرعية" ونوعه 'update' ))))
    $type = 'update';
    // (((( تعديل 2: التحديث الجديد يبدأ "مفتوح" ))))
    $status = 'open'; 
    
    $sql = "INSERT INTO notes (subscription_id, type, content, status, parent_note_id) 
            VALUES (?, ?, ?, ?, ?)";
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$subscription_id, $type, $content, $status, $parent_note_id]);
        
        $note_id = $pdo->lastInsertId();
        
        upload_attachment($_FILES['attachment'], $note_id, $pdo);

        // (تحديث حالة المشكلة الأصلية إلى "جاري العمل" لو كانت "مفتوحة")
        $sql_update_parent = "UPDATE notes SET status = 'in_progress' 
                              WHERE id = ? AND status = 'open'";
        $stmt_update = $pdo->prepare($sql_update_parent);
        $stmt_update->execute([$parent_note_id]);
        
        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error adding update: ". $e->getMessage());
    }
}

header("Location: view_subscription.php?id=" . $subscription_id);
exit;
?>