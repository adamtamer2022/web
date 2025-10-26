<?php
require 'db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php"); exit;
}
$id = $_GET['id'];

// جلب بيانات الاشتراك
$stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
$stmt->execute([$id]);
$sub = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$sub) {
    header("Location: index.php"); exit;
}

// جلب الملاحظات الأصلية (الآباء)
$notes_stmt = $pdo->prepare("
    SELECT * FROM notes 
    WHERE subscription_id = ? AND parent_note_id IS NULL 
    ORDER BY created_at DESC
");
$notes_stmt->execute([$id]);
$notes = $notes_stmt->fetchAll(PDO::FETCH_ASSOC);

// (((( تعديل 1: تقسيم الملاحظات إلى جارية ومنتهية ))))
$active_issues = [];
$closed_issues = [];
foreach ($notes as $note) {
    // أي مشكلة "مفتوحة" أو "جاري العمل بها" تعتبر (جارية)
    if ($note['type'] == 'problem' && ($note['status'] == 'open' || $note['status'] == 'in_progress')) {
        $active_issues[] = $note;
    } else {
    // أي "رأي" أو مشكلة "محلولة" يعتبر (منتهي)
        $closed_issues[] = $note;
    }
}


// (دوال مساعدة لجلب التحديثات والمرفقات)
function get_attachments($note_id, $pdo) {
    $att_stmt = $pdo->prepare("SELECT * FROM attachments WHERE note_id = ?");
    $att_stmt->execute([$note_id]);
    return $att_stmt->fetchAll(PDO::FETCH_ASSOC);
}
function get_updates($parent_note_id, $pdo) {
    $upd_stmt = $pdo->prepare("SELECT * FROM notes 
                              WHERE parent_note_id = ? 
                              ORDER BY created_at ASC");
    $upd_stmt->execute([$parent_note_id]);
    return $upd_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ملاحظات: <?php echo htmlspecialchars($sub['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .note-card {
            border: 1px solid #dee2e6;
            border-radius: .5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 0 10px rgba(0,0,0,.05);
        }
        .note-header {
            background-color: #f8f9fa;
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }
        .note-body { padding: 1.5rem; }
        .note-footer {
            background-color: #f8f9fa;
            padding: 1rem;
            border-top: 1px solid #dee2e6;
        }
        .update-list {
            list-style: none;
            padding-right: 20px;
            border-right: 3px solid #e9ecef;
        }
        .update-list li { margin-bottom: 1.5rem; }
        .attachment-thumb {
            width: 80px; height: 80px; object-fit: cover;
            border: 1px solid #ddd; border-radius: .25rem;
            margin-left: 10px; margin-bottom: 10px;
        }
    </style>
</head>
<body style="background-color: #f8f9fa;">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                
                <div class="card mb-4 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <img src="https://www.google.com/s2/favicons?domain=<?php echo htmlspecialchars($sub['domain']); ?>&sz=64" alt="logo" style="width: 40px; height: 40px; border-radius: 5px; margin-left: 10px; border: 1px solid #eee;">
                            <?php echo htmlspecialchars($sub['name']); ?>
                        </h4>
                        <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-right-short"></i> العودة</a>
                    </div>
                </div>

                <div class="card mb-4 shadow-sm">
                    <div class="card-header"><i class="bi bi-plus-circle-fill"></i> إضافة ملاحظة أو مشكلة جديدة</div>
                    <div class="card-body">
                        <form action="add_note_action.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="subscription_id" value="<?php echo $sub['id']; ?>">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">النوع:</label>
                                    <select name="type" class="form-select">
                                        <option value="review">رأي / ملاحظة</option>
                                        <option value="problem">مشكلة فنية</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">إرفاق صورة (اختياري):</label>
                                    <input type="file" name="attachment" class="form-control" accept="image/*">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">التفاصيل:</label>
                                <textarea name="content" class="form-control" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">إضافة</button>
                        </form>
                    </div>
                </div>

                <div class="mb-5">
                    <h3 class="mb-3"><i class="bi bi-play-circle-fill text-warning"></i> مشاكل جارية (<?php echo count($active_issues); ?>)</h3>
                    <?php if (empty($active_issues)): ?>
                        <div class="card note-card">
                            <div class="card-body text-muted text-center p-4">
                                <i class="bi bi-check-all fs-2"></i>
                                <p class="mt-2 mb-0">لا توجد مشاكل مفتوحة حالياً. عمل رائع!</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($active_issues as $note): ?>
                            <?php include 'note_card_template.php'; // سنستخدم ملف قالب ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <h3 class="mb-3"><i class="bi bi-check-circle-fill text-success"></i> ملاحظات ومشاكل تم حلها (<?php echo count($closed_issues); ?>)</h3>
                    <?php if (empty($closed_issues)): ?>
                        <div class="card note-card">
                            <div class="card-body text-muted text-center p-4">
                                <p class="mb-0">لا يوجد سجل منتهي بعد.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($closed_issues as $note): ?>
                            <?php include 'note_card_template.php'; // إعادة استخدام نفس القالب ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</body>
</html>