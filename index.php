<?php
require 'db.php'; // ملف الاتصال
date_default_timezone_set('Africa/Cairo'); // لضمان دقة التواريخ

// --- جلب البيانات (زي ما هو) ---
$stmt_active = $pdo->query("
    SELECT s.*, COUNT(n.id) AS total_notes,
    SUM(CASE WHEN n.type = 'problem' AND n.is_resolved = 0 THEN 1 ELSE 0 END) AS open_problems
    FROM subscriptions s LEFT JOIN notes n ON s.id = n.subscription_id
    WHERE s.status = 'active' GROUP BY s.id ORDER BY s.renewal_date ASC
");
$active_subs = $stmt_active->fetchAll(PDO::FETCH_ASSOC);

$stmt_considering = $pdo->query("SELECT * FROM subscriptions WHERE status = 'considering'");
$considering_subs = $stmt_considering->fetchAll(PDO::FETCH_ASSOC);

$stmt_cancelled = $pdo->query("SELECT * FROM subscriptions WHERE status = 'cancelled'");
$cancelled_subs = $stmt_cancelled->fetchAll(PDO::FETCH_ASSOC);

$stmt_suggestions = $pdo->query("SELECT * FROM suggested_services WHERE category = 'Video' AND name NOT IN (SELECT name FROM subscriptions)");
$suggestions = $stmt_suggestions->fetchAll(PDO::FETCH_ASSOC);

// --- جلب الإحصائيات (زي ما هي) ---
$total_cost_stmt = $pdo->query("SELECT SUM(cost) AS total_cost FROM subscriptions WHERE status = 'active'");
$total_monthly_cost = $total_cost_stmt->fetch(PDO::FETCH_ASSOC)['total_cost'] ?? 0;

$status_counts_stmt = $pdo->query("SELECT status, COUNT(*) as count FROM subscriptions GROUP BY status");
$status_counts_raw = $status_counts_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$status_counts = [
    'active' => $status_counts_raw['active'] ?? 0,
    'considering' => $status_counts_raw['considering'] ?? 0,
    'cancelled' => $status_counts_raw['cancelled'] ?? 0,
];

// --- جلب التنبيهات (مع الحساب الدقيق للأيام) ---
$today = new DateTime('today'); // اليوم الساعة 00:00
$has_reminders = false;
$reminder_messages = [];
foreach ($active_subs as $sub) {
    $renewal_date = new DateTime($sub['renewal_date']);
    
    if ($renewal_date >= $today) {
        $diff_interval = $today->diff($renewal_date);
        $diff_days = (int)$diff_interval->format('%a'); // الفرق بالأيام
        
        if ($diff_days <= $sub['reminder_days']) {
            $has_reminders = true;
            $reminder_messages[] = [
                'id' => $sub['id'],
                'name' => $sub['name'],
                'diff' => $diff_days // (0 = اليوم, 1 = بكرة)
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>داشبورد مدير الاشتراكات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    
    <style>
        /* ستايل خاص بالطباعة (زي ما هو) */
        @media print {
            body { background-color: #fff; }
            .dashboard-sidebar, .action-dropdown, .no-print, .alert, .modal { display: none !important; }
            .dashboard-wrapper { display: block; }
            .dashboard-content { padding: 0; }
            .stat-card, .list-card { box-shadow: none; border: 1px solid #dee2e6; }
            .table.subscriptions-table td { background: #fff !important; }
            .table.subscriptions-table td:first-child, .table.subscriptions-table td:last-child { border-radius: 0; }
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">

    <main class="dashboard-content">

        <header class="dashboard-header d-flex justify-content-between align-items-center no-print">
            <h1><i class="bi bi-wallet2 text-primary"></i> مدير الاشتراكات</h1>
            <div>
                <a href="stats.php" class="btn btn-outline-success me-2">
                    <i class="bi bi-pie-chart-fill"></i> الإحصائيات البيانية
                </a>
                <a href="telegram_admin.php" class="btn btn-outline-info me-2">
                    <i class="bi bi-robot"></i> لوحة البوت
                </a>
                <button class="btn btn-outline-secondary" onclick="window.print()">
                    <i class="bi bi-printer-fill"></i> طباعة التقرير
                </button>
            </div>
        </header>

        <section class="stats-row row">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="icon bg-success"><i class="bi bi-cash-coin"></i></div>
                        <div>
                            <h5 class="stat-value"><?php echo number_format($total_monthly_cost, 2); ?> ج</h5>
                            <p class="stat-title">إجمالي التكلفة الشهرية</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="icon bg-primary"><i class="bi bi-check-circle"></i></div>
                        <div>
                            <h5 class="stat-value"><?php echo $status_counts['active']; ?></h5>
                            <p class="stat-title">اشتراكات حالية</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="icon bg-info"><i class="bi bi-lightbulb"></i></div>
                        <div>
                            <h5 class="stat-value"><?php echo $status_counts['considering']; ?></h5>
                            <p class="stat-title">قيد المراجعة</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="icon bg-danger"><i class="bi bi-x-circle"></i></div>
                        <div>
                            <h5 class="stat-value"><?php echo $status_counts['cancelled']; ?></h5>
                            <p class="stat-title">اشتراكات ملغاة</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="reminders-section no-print mb-4">
            <?php if ($has_reminders): ?>
                <h5 class="mb-3"><i class="bi bi-bell-fill text-danger"></i> تنبيهات التجديد</h5>
                <?php foreach ($reminder_messages as $msg): ?>
                    <div class="alert alert-danger d-flex justify-content-between align-items-center">
                        <span>
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <strong>تنبيه:</strong> اشتراك <strong><?php echo htmlspecialchars($msg['name']); ?></strong> 
                            <?php if ($msg['diff'] == 0): ?>
                                <strong class="text-danger">يتجدد اليوم!</strong>
                            <?php else: ?>
                                يتجدد خلال <strong><?php echo $msg['diff']; ?></strong> أيام.
                            <?php endif; ?>
                        </span>
                        <div>
                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#renewModal" data-sub-id="<?php echo $msg['id']; ?>" data-sub-name="<?php echo htmlspecialchars($msg['name']); ?>">
                                تمديد <i class="bi bi-arrow-clockwise"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger ms-2" data-bs-toggle="modal" data-bs-target="#cancelModal" data-sub-id="<?php echo $msg['id']; ?>" data-sub-name="<?php echo htmlspecialchars($msg['name']); ?>">
                                إلغاء <i class="bi bi-stop-circle"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="list-card card">
            <div class="card-header bg-white border-0">
                <ul class="nav nav-tabs card-header-tabs" id="subsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="active-tab" data-bs-toggle="tab" data-bs-target="#active-pane" type="button" role="tab" aria-controls="active-pane" aria-selected="true">
                            <i class="bi bi-check-circle-fill text-success"></i> حالية (<?php echo $status_counts['active']; ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="considering-tab" data-bs-toggle="tab" data-bs-target="#considering-pane" type="button" role="tab" aria-controls="considering-pane" aria-selected="false">
                            <i class="bi bi-lightbulb-fill text-info"></i> قيد المراجعة (<?php echo $status_counts['considering']; ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="cancelled-tab" data-bs-toggle="tab" data-bs-target="#cancelled-pane" type="button" role="tab" aria-controls="cancelled-pane" aria-selected="false">
                            <i class="bi bi-x-circle-fill text-danger"></i> ملغاة (<?php echo $status_counts['cancelled']; ?>)
                        </button>
                    </li>
                </ul>
            </div>
            
            <div class="card-body">
                <div class="tab-content" id="subsTabsContent">
                    
                    <div class="tab-pane fade show active" id="active-pane" role="tabpanel" aria-labelledby="active-tab">
                        <div class="table-responsive">
                            <table class="table subscriptions-table align-middle">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>الخدمة</th>
                                        <th>الباقة</th>
                                        <th>التجديد القادم</th>
                                        <th>التكلفة</th>
                                        <th class="no-print">ملاحظات</th>
                                        <th class="no-print"></th> </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($active_subs as $sub): ?>
                                    <tr>
                                        <td><img src="https://www.google.com/s2/favicons?domain=<?php echo htmlspecialchars($sub['domain']); ?>&sz=64" alt="logo" class="sub-icon"></td>
                                        <td>
                                            <div class="sub-name">
<h5 class="d-flex justify-content-between align-items-center">
    <span><?php echo htmlspecialchars($sub['name']); ?></span>
    
    <span class="rating-stars" style="direction: ltr;">
        <?php 
        $rating = (int)($sub['rating'] ?? 5); // لو القيمة غير موجودة، افترض 5
        for ($i = 1; $i <= 5; $i++):
            if ($i <= $rating):
                echo '<i class="bi bi-star-fill text-warning"></i>';
            else:
                echo '<i class="bi bi-star text-warning"></i>';
            endif;
        endfor; 
        ?>
    </span>
</h5>                                                <small><?php echo htmlspecialchars($sub['domain']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($sub['plan_details']); ?></td>
                                        <td><?php echo htmlspecialchars($sub['renewal_date']); ?></td>
                                        <td><span class="sub-cost"><?php echo htmlspecialchars($sub['cost']); ?> ج</span></td>
                                        <td class="no-print">
                                            <span class="badge bg-secondary me-2"><i class="bi bi-chat-left-text"></i> <?php echo (int)$sub['total_notes']; ?></span>
                                            <?php if ($sub['open_problems'] > 0): ?>
                                                <span class="badge bg-danger"><i class="bi bi-bug-fill"></i> <?php echo (int)$sub['open_problems']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-start no-print actions-dropdown">
                                            <div class="dropdown">
                                                <button class="btn btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="bi bi-three-dots-vertical fs-5"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-start">
                                                    <li><a class="dropdown-item" href="view_subscription.php?id=<?php echo $sub['id']; ?>"><i class="bi bi-chat-left-text-fill text-info"></i> عرض الملاحظات</a></li>
                                                    <li><a class="dropdown-item" href="edit_subscription.php?id=<?php echo $sub['id']; ?>"><i class="bi bi-pencil-fill text-primary"></i> تعديل الاشتراك</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#renewModal" data-sub-id="<?php echo $sub['id']; ?>" data-sub-name="<?php echo htmlspecialchars($sub['name']); ?>"><i class="bi bi-arrow-clockwise text-success"></i> تمديد الاشتراك</button></li>
                                                    <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#cancelModal" data-sub-id="<?php echo $sub['id']; ?>" data-sub-name="<?php echo htmlspecialchars($sub['name']); ?>"><i class="bi bi-stop-circle-fill text-warning"></i> إلغاء الاشتراك</button></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-sub-id="<?php echo $sub['id']; ?>" data-sub-name="<?php echo htmlspecialchars($sub['name']); ?>"><i class="bi bi-trash-fill"></i> حذف نهائي</button></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="tab-pane fade" id="considering-pane" role="tabpanel" aria-labelledby="considering-tab">
                         <div class="table-responsive">
                            <table class="table subscriptions-table align-middle">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>الخدمة</th>
                                        <th>الباقة</th>
                                        <th>التجديد القادم</th>
                                        <th>التكلفة</th>
                                        <th class="no-print"></th>
                                        <th class="no-print"></th> </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($considering_subs as $sub): ?>
                                    <tr>
                                        <td><img src="https://www.google.com/s2/favicons?domain=<?php echo htmlspecialchars($sub['domain']); ?>&sz=64" alt="logo" class="sub-icon"></td>
                                        <td>
                                            <div class="sub-name">
                                                <h5><?php echo htmlspecialchars($sub['name']); ?></h5>
                                                <small><?php echo htmlspecialchars($sub['domain']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($sub['plan_details']); ?></td>
                                        <td>-</td>
                                        <td><span class="sub-cost"><?php echo htmlspecialchars($sub['cost']); ?> ج</span></td>
                                        <td class="no-print"></td>
                                        <td class="text-start no-print actions-dropdown">
                                             <a href="edit_subscription.php?id=<?php echo $sub['id']; ?>" class="btn btn-sm btn-success">تعديل/تفعيل <i class="bi bi-pencil"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="tab-pane fade" id="cancelled-pane" role="tabpanel" aria-labelledby="cancelled-tab">
                         <div class="table-responsive">
                            <table class="table subscriptions-table align-middle" style="opacity: 0.7;">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>الخدمة</th>
                                        <th>الباقة</th>
                                        <th>التجديد القادم</th>
                                        <th>التكلفة</th>
                                        <th class="no-print"></th>
                                        <th class="no-print"></th> </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($cancelled_subs as $sub): ?>
                                    <tr>
                                        <td><img src="https://www.google.com/s2/favicons?domain=<?php echo htmlspecialchars($sub['domain']); ?>&sz=64" alt="logo" class="sub-icon"></td>
                                        <td>
                                            <div class="sub-name">
                                                <h5><?php echo htmlspecialchars($sub['name']); ?></h5>
                                                <small><?php echo htmlspecialchars($sub['domain']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($sub['plan_details']); ?></td>
                                        <td><?php echo htmlspecialchars($sub['renewal_date']); ?></td>
                                        <td><span class="sub-cost"><?php echo htmlspecialchars($sub['cost']); ?> ج</span></td>
                                        <td class="no-print"></td>
                                        <td class="text-start no-print actions-dropdown">
                                            <div class="dropdown">
                                                <button class="btn btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="bi bi-three-dots-vertical fs-5"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-start">
                                                    <li><a class="dropdown-item" href="edit_subscription.php?id=<?php echo $sub['id']; ?>"><i class="bi bi-pencil-fill text-primary"></i> مراجعة / إعادة تفعيل</a></li>
                                                    <li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-sub-id="<?php echo $sub['id']; ?>" data-sub-name="<?php echo htmlspecialchars($sub['name']); ?>"><i class="bi bi-trash-fill"></i> حذف نهائي</button></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
    </main>

    <aside class="dashboard-sidebar no-print">
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-plus-circle-fill"></i> إضافة اشتراك جديد
            </div>
            <div class="card-body">
                <form action="add_subscription.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">اسم الخدمة:</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">تفاصيل الباقة:</label>
                        <input type="text" name="plan_details" class="form-control" placeholder="مثال: الباقة المميزة 4K">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">الدومين (للأيقونة):</label>
                        <input type="text" name="domain" class="form-control" placeholder="e.g., netflix.com" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">التكلفة:</label>
                            <input type="number" step="0.01" name="cost" class="form-control" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">تنبيه قبل (أيام):</label>
                            <input type="number" name="reminder_days" class="form-control" value="5" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">تاريخ التجديد:</label>
                        <input type="date" name="renewal_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الحالة:</label>
                        <select name="status" class="form-select">
                            <option value="active">مشترك حالياً</option>
                            <option value="considering">بفكر فيه</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg"></i> إضافة الاشتراك
                    </button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="bi bi-film text-primary"></i> خدمات نقترحها
            </div>
            <ul class="list-group list-group-flush">
                <?php if (empty($suggestions)): ?>
                    <li class="list-group-item text-muted">أنت مشترك في كل خدمات الفيديو المقترحة!</li>
                <?php else: ?>
                    <?php foreach ($suggestions as $sug): ?>
                        <li class="list-group-item d-flex align-items-center">
                            <img src="https://www.google.com/s2/favicons?domain=<?php echo htmlspecialchars($sug['domain']); ?>&sz=64" alt="logo" style="width: 30px; height: 30px; border-radius: 5px; margin-left: 10px;">
                            <div class="flex-grow-1">
                                <strong><?php echo htmlspecialchars($sug['name']); ?></strong>
                                <small class="d-block text-muted"><?php echo htmlspecialchars($sug['description']); ?></small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
        
    </aside>

</div> <div class="modal fade" id="renewModal" tabindex="-1" aria-labelledby="renewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="renewModalLabel">تمديد اشتراك: <span id="modalRenewSubName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="margin-left: 0;"></button>
            </div>
            <form action="renew_subscription.php" method="POST">
                <div class="modal-body">
                    <p>اختر مدة التمديد لهذا الاشتراك.</p>
                    <input type="hidden" name="id" id="modalRenewSubId" value="">
                    <div class="mb-3">
                        <label for="duration" class="form-label">التمديد لمدة:</label>
                        <select name="duration" id="duration" class="form-select">
                            <option value="+1 month" selected>شهر واحد</option>
                            <option value="+3 months">3 شهور</option>
                            <option value="+6 months">6 شهور</option>
                            <option value="+1 year">سنة كاملة</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                    <button type="submit" class="btn btn-success">تأكيد التمديد</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelModalLabel">إلغاء اشتراك: <span id="modalSubName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="margin-left: 0;"></button>
            </div>
            <form action="cancel_subscription.php" method="POST">
                <div class="modal-body">
                    <p>أنت على وشك إلغاء هذا الاشتراك. سيتم تغيير حالته إلى "ملغي" وحفظ سببك كملاحظة.</p>
                    <input type="hidden" name="subscription_id" id="modalSubId" value="">
                    <div class="mb-3">
                        <label for="cancelReason" class="form-label">لماذا قررت إلغاء الاشتراك؟ (اختياري)</label>
                        <textarea class="form-control" id="cancelReason" name="reason" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                    <button type="submit" class="btn btn-danger">تأكيد الإلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel">تأكيد الحذف النهائي</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="margin-left: 0;"></button>
            </div>
            <form action="delete_subscription.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="modalDeleteSubId" value="">
                    <p>أنت على وشك حذف اشتراك <strong id="modalDeleteSubName"></strong> نهائياً.</p>
                    <p class="text-danger"><strong><i class="bi bi-exclamation-triangle-fill"></i> تحذير:</strong> لا يمكن التراجع عن هذا الإجراء. سيتم حذف كل الملاحظات المتعلقة بهذا الاشتراك أيضاً.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                    <button type="submit" class="btn btn-danger">أنا متأكد، قم بالحذف</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // سكريبت مودال التمديد
    var renewModal = document.getElementById('renewModal');
    renewModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var subId = button.getAttribute('data-sub-id');
        var subName = button.getAttribute('data-sub-name');
        renewModal.querySelector('.modal-title #modalRenewSubName').textContent = subName;
        renewModal.querySelector('.modal-body #modalRenewSubId').value = subId;
    });

    // سكريبت مودال الإلغاء
    var cancelModal = document.getElementById('cancelModal');
    cancelModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var subId = button.getAttribute('data-sub-id');
        var subName = button.getAttribute('data-sub-name');
        cancelModal.querySelector('.modal-title #modalSubName').textContent = subName;
        cancelModal.querySelector('.modal-body #modalSubId').value = subId;
    });

    // سكريبت مودال الحذف
    var deleteModal = document.getElementById('deleteModal');
    deleteModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var subId = button.getAttribute('data-sub-id');
        var subName = button.getAttribute('data-sub-name');
        deleteModal.querySelector('.modal-body #modalDeleteSubName').textContent = subName;
        deleteModal.querySelector('.modal-body #modalDeleteSubId').value = subId;
    });
</script>
</body>
</html>