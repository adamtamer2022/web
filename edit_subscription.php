<?php
require 'db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php"); exit;
}
$id = $_GET['id'];

// جلب بيانات الاشتراك الحالي
$stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
$stmt->execute([$id]);
$sub = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sub) {
    header("Location: index.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل الاشتراك</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css"> </head>
<body style="background-color: #f4f7f6;">
    
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                
                <div class="card inner-page-card">
                    <div class="inner-page-header">
                        <h4 class="mb-0">
                            <i class="bi bi-pencil-fill"></i>
                            تعديل اشتراك: <?php echo htmlspecialchars($sub['name']); ?>
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        
                        <form action="update_subscription.php" method="POST">
                            <input type="hidden" name="id" value="<?php echo $sub['id']; ?>">

                            <div class="mb-3">
                                <label class="form-label">اسم الخدمة:</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($sub['name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">تفاصيل الباقة:</label>
                                <input type="text" name="plan_details" class="form-control" value="<?php echo htmlspecialchars($sub['plan_details']); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">الدومين:</label>
                                <input type="text" name="domain" class="form-control" value="<?php echo htmlspecialchars($sub['domain']); ?>" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">التكلفة:</label>
                                    <input type="number" step="0.01" name="cost" class="form-control" value="<?php echo htmlspecialchars($sub['cost']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">تنبيه قبل (أيام):</label>
                                    <input type="number" name="reminder_days" class="form-control" value="<?php echo htmlspecialchars($sub['reminder_days']); ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">تاريخ التجديد:</label>
                                <input type="date" name="renewal_date" class="form-control" value="<?php echo htmlspecialchars($sub['renewal_date']); ?>" required>
                            </div>
                            <div class="mb-3">
    <label class="form-label">التقييم (من 0 إلى 5):</label>
    <input type="number" name="rating" class="form-control" 
           value="<?php echo htmlspecialchars($sub['rating']); ?>" 
           min="0" max="5" step="1" required>
</div>
                            <div class="mb-3">
                                <label class="form-label">الحالة:</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?php echo ($sub['status'] == 'active') ? 'selected' : ''; ?>>مشترك حالياً</option>
                                    <option value="considering" <?php echo ($sub['status'] == 'considering') ? 'selected' : ''; ?>>بفكر فيه</option>
                                    <option value="cancelled" <?php echo ($sub['status'] == 'cancelled') ? 'selected' : ''; ?>>ملغي</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 btn-lg">
                                <i class="bi bi-check-lg"></i> حفظ التعديلات
                            </button>
                        </form>
                    </div>
                </div>
                <a href="index.php" class="btn btn-link mt-2">العودة للداشبورد</a>
            </div>
        </div>
    </div>
</body>
</html>