<?php
require 'db.php';

// دالة مساعدة لحذف المرفقات (من السيرفر ومن الداتابيز)
function delete_attachments_for_note($note_id, $pdo) {
    try {
        // 1. جلب مسارات الملفات
        $stmt_files = $pdo->prepare("SELECT id, file_path FROM attachments WHERE note_id = ?");
        $stmt_files->execute([$note_id]);
        $files = $stmt_files->fetchAll(PDO::FETCH_ASSOC);

        foreach ($files as $file) {
            // 2. حذف الملف الفعلي من مجلد 'uploads'
            if (!empty($file['file_path']) && file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
        }
        
        // 3. حذف سجلات المرفقات من الداتابيز
        $stmt_del = $pdo->prepare("DELETE FROM attachments WHERE note_id = ?");
        $stmt_del->execute([$note_id]);

    } catch (PDOException $e) {
        // يمكن تسجيل الخطأ بدلاً من إيقاف البرنامج
        error_log("Error deleting attachments: " . $e->getMessage());
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['note_id'])) {
    $note_id = $_POST['note_id'];
    $subscription_id = $_POST['subscription_id'];

    try {
        $pdo->beginTransaction();

        // 1. جلب كل التحديثات (الأبناء) التابعة لهذه المشكلة
        $stmt_children = $pdo->prepare("SELECT id FROM notes WHERE parent_note_id = ?");
        $stmt_children->execute([$note_id]);
        $children_notes = $stmt_children->fetchAll(PDO::FETCH_ASSOC);

        // 2. حذف مرفقات كل تحديث + حذف التحديثات نفسها
        foreach ($children_notes as $child) {
            delete_attachments_for_note($child['id'], $pdo);
            $pdo->prepare("DELETE FROM notes WHERE id = ?")->execute([$child['id']]);
        }

        // 3. حذف مرفقات المشكلة الأصلية (الأب)
        delete_attachments_for_note($note_id, $pdo);
        
        // 4. حذف المشكلة الأصلية نفسها
        $pdo->prepare("DELETE FROM notes WHERE id = ?")->execute([$note_id]);

        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error deleting note and its updates: " . $e->getMessage());
    }
}

// 5. ارجع لصفحة الملاحظات
header("Location: view_subscription.php?id=" . $subscription_id);
exit;
?>