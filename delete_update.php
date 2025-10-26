<?php
require 'db.php';

// (يمكن نسخ نفس دالة delete_attachments_for_note من الملف السابق)
function delete_attachments_for_note($note_id, $pdo) {
    try {
        $stmt_files = $pdo->prepare("SELECT id, file_path FROM attachments WHERE note_id = ?");
        $stmt_files->execute([$note_id]);
        $files = $stmt_files->fetchAll(PDO::FETCH_ASSOC);
        foreach ($files as $file) {
            if (!empty($file['file_path']) && file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
        }
        $stmt_del = $pdo->prepare("DELETE FROM attachments WHERE note_id = ?");
        $stmt_del->execute([$note_id]);
    } catch (PDOException $e) {
        error_log("Error deleting attachments: " . $e->getMessage());
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['note_id'])) {
    $note_id = $_POST['note_id']; // ID التحديث
    $subscription_id = $_POST['subscription_id'];

    try {
        $pdo->beginTransaction();

        // 1. حذف مرفقات هذا التحديث
        delete_attachments_for_note($note_id, $pdo);
        
        // 2. حذف التحديث نفسه (من جدول notes)
        $pdo->prepare("DELETE FROM notes WHERE id = ?")->execute([$note_id]);

        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error deleting update: " . $e->getMessage());
    }
}

// 3. ارجع لصفحة الملاحظات
header("Location: view_subscription.php?id=" . $subscription_id);
exit;
?>