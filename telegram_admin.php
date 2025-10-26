<?php
// (((( إضافة 0: لازم نبدأ السيشن أول حاجة ))))
session_start();

// ########## ( 1. أدخل بياناتك هنا - مكان واحد ) ##########
$BOT_TOKEN = '8250797445:AAEAi8kEyDcPgin2Ou0SuJlG1n8z-EgkIMo'; 
$CHAT_ID = '8124368458';
// #########################################

require 'db.php';

// (((( إضافة 1: تحديد توقيت القاهرة إجبارياً ))))
date_default_timezone_set('Africa/Cairo');

// #########################################
// ( 2. دالة الإرسال cURL - زي ما هي ممتازة )
// #########################################
function sendTelegram_curl($token, $chat_id, $message) {
    $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
    $data = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'Markdown'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $result_json = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        curl_close($ch);
        return "❌ فشل الاتصال (cURL Error): " . $error_msg;
    }
    
    curl_close($ch);
    $result_data = json_decode($result_json, true);
    
    if ($http_code == 200 && $result_data['ok'] == true) {
        return "✅ نجح الإرسال (HTTP 200).";
    } else {
        $error_desc = $result_data['description'] ?? 'Unknown error';
        return "❌ فشل الإرسال (HTTP $http_code): " . $error_desc;
    }
}

// #########################################
// ( 3. وظيفة إرسال التنبيهات اليومية - مع إصلاح حساب الأيام )
// #########################################
function sendDailyReminders($pdo, $token, $chat_id) {
    $log = "===== بدء إرسال التنبيهات اليومية =====\n";
    $log .= "التوقيت الحالي (القاهرة): " . date('Y-m-d H:i:s') . "\n";
    
    try {
        // هذا الكود هو نفسه، بيجيب الاشتراكات اللي معادها قرب
        $stmt = $pdo->query("
            SELECT * FROM subscriptions 
            WHERE 
                status = 'active'
                AND date(renewal_date) >= date('now')
                AND date(renewal_date) <= date('now', '+' || reminder_days || ' days')
        ");
        $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($subscriptions)) {
            $log .= "🔍 النتيجة: لا توجد اشتراكات تحتاج لتنبيه اليوم.\n";
            return $log . "===== انتهت المهمة =====\n";
        }

        $log .= "📬 تم العثور على " . count($subscriptions) . " اشتراك لإرسال تنبيهات لها...\n";
        $message_header = "🔔 *تنبيهات تجديد الاشتراكات القادمة:*\n\n";
        $message_body = "";

        foreach ($subscriptions as $sub) {
            // (((( تعديل 2: إصلاح دقيق لحساب الأيام ))))
            $today_date = new DateTime('today'); // اليوم الساعة 00:00
            $renewal_date_obj = new DateTime($sub['renewal_date']); // تاريخ التجديد الساعة 00:00
            
            // حساب الفرق بالأيام
            $diff_interval = $today_date->diff($renewal_date_obj);
            $diff_days = (int)$diff_interval->format('%r%a'); // الفرق (0 لو النهاردة, 1 لو بكرة)

            $log .= "  - جاري معالجة: " . $sub['name'] . " (التجديد يوم " . $sub['renewal_date'] . " - الفرق: $diff_days أيام)\n";
            
            $message_body .= "------------------------------\n";
            $message_body .= "الخدمة: *" . $sub['name'] . "*\n";
            $message_body .= "التكلفة: *" . $sub['cost'] . " ج*\n";
            
            if ($diff_days == 0) {
                $message_body .= "🚨 *التجديد اليوم!* \n";
            } else {
                $message_body .= "⏳ التجديد خلال: *" . $diff_days . " أيام* (يوم " . $sub['renewal_date'] . ")\n";
            }
        }

        if (!empty($message_body)) {
            $log .= "📡 جاري إرسال الرسالة المجمعة إلى تليجرام...\n";
            $send_status = sendTelegram_curl($token, $chat_id, $message_header . $message_body);
            $log .= "💬 نتيجة الإرسال: " . $send_status . "\n";
        }
    } catch (Exception $e) {
        $log .= "❌ حدث خطأ فادح: " . $e->getMessage() . "\n";
    }
    
    return $log . "===== انتهت المهمة =====\n";
}

// #########################################
// ( 4. وظيفة إرسال التقرير الشهري - زي ما هي )
// #########################################
function sendMonthlyReport($pdo, $token, $chat_id) {
    $log = "===== بدء إرسال التقرير الشهري =====\n";
    $report = "📊 *التقرير الشهري لمدير الاشتراكات*\n";
    $report .= "------------------------------\n\n";
    try {
        $stmt_active = $pdo->query("SELECT * FROM subscriptions WHERE status = 'active' ORDER BY cost DESC");
        $active_subs = $stmt_active->fetchAll(PDO::FETCH_ASSOC);
        $total_cost = 0;
        $report .= "✅ *الاشتراكات الحالية (" . count($active_subs) . ")*\n";
        if (empty($active_subs)) {
             $report .= "لا توجد اشتراكات حالية.\n";
        } else {
            foreach ($active_subs as $sub) {
                $report .= "- " . $sub['name'] . ": *" . $sub['cost'] . " ج*\n";
                $total_cost += $sub['cost'];
            }
        }
        $report .= "\n*💰 إجمالي التكلفة الشهرية: " . $total_cost . " ج*\n\n";
        
        // (باقي أجزاء التقرير ... )

        $log .= "📡 جاري إرسال التقرير إلى تليجرام...\n";
        $send_status = sendTelegram_curl($token, $chat_id, $report);
        $log .= "💬 نتيجة الإرسال: " . $send_status . "\n";
    } catch (Exception $e) {
        $log .= "❌ حدث خطأ فادح: " . $e->getMessage() . "\n";
    }
    return $log . "===== انتهت المهمة =====\n";
}

// (((( إضافة 3: دوال مساعدة للتشغيل التلقائي ))))
// دالة بتتأكد بس لو في تنبيهات (بترجع true أو false)
function checkPendingReminders($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT 1 FROM subscriptions 
            WHERE status = 'active'
            AND date(renewal_date) >= date('now')
            AND date(renewal_date) <= date('now', '+' || reminder_days || ' days')
            LIMIT 1
        ");
        // لو لقى صف واحد، يرجع true
        return $stmt->fetchColumn() !== false;
    } catch (Exception $e) {
        return false;
    }
}
// دالة بتتأكد لو النهاردة يوم 1 في الشهر
function isFirstDayOfMonth() {
    return date('j') == '1'; // 'j' = يوم في الشهر بدون أصفار (1, 2, ... 31)
}
// دالة بتحول الـ Log لـ HTML شكله حلو
function formatLogForDisplay($log_string) {
    $lines = explode("\n", trim($log_string));
    $html = "";
    foreach ($lines as $line) {
        $line_trimmed = trim(htmlspecialchars($line));
        if (empty($line_trimmed)) continue;
        
        $alert_type = "secondary"; // افتراضي
        $icon = "bi-info-circle";
        
        if (str_contains($line_trimmed, '✅') || str_contains($line_trimmed, 'نجح')) {
            $alert_type = "success"; $icon = "bi-check-circle-fill";
        } elseif (str_contains($line_trimmed, '❌') || str_contains($line_trimmed, 'فشل')) {
            $alert_type = "danger"; $icon = "bi-exclamation-triangle-fill";
        } elseif (str_contains($line_trimmed, '🔍') || str_contains($line_trimmed, 'لا توجد')) {
            $alert_type = "info"; $icon = "bi-search";
        } elseif (str_contains($line_trimmed, '===== بدء')) {
            $alert_type = "primary"; $icon = "bi-play-circle-fill";
        } elseif (str_contains($line_trimmed, '===== انتهت')) {
            $alert_type = "light"; $icon = "bi-stop-circle-fill";
        } elseif (str_contains($line_trimmed, '📡')) {
            $alert_type = "light"; $icon = "bi-broadcast";
        } elseif (str_contains($line_trimmed, '📬')) {
            $alert_type = "light"; $icon = "bi-mailbox";
        } elseif (str_contains($line_trimmed, 'التوقيت')) {
            $alert_type = "light"; $icon = "bi-clock-fill";
        }
        
        $html .= "<div class='alert alert-{$alert_type} p-2 mb-2 d-flex align-items-center'><i class='bi {$icon} me-2'></i> <span>{$line_trimmed}</span></div>";
    }
    return $html;
}

// #########################################
// ( 5. المُشغّل الرئيسي - مع إضافة التشغيل التلقائي )
// #########################################

$auto_run_logs = []; // لوج التشغيل التلقائي
$manual_run_log = null; // لوج التشغيل اليدوي

// --- (أ) منطق التشغيل التلقائي (عند فتح الصفحة) ---
$today_str = date('Y-m-d');
$this_month_str = date('Y-m');

// 1. هل النهاردة يوم 1 في الشهر؟
if (isFirstDayOfMonth()) {
    // هل التقرير بتاع الشهر ده لسه متبعتش؟
    if (empty($_SESSION['report_sent_month']) || $_SESSION['report_sent_month'] != $this_month_str) {
        $auto_run_logs['report'] = sendMonthlyReport($pdo, $BOT_TOKEN, $CHAT_ID);
        $_SESSION['report_sent_month'] = $this_month_str; // علم إنه اتبعت
    }
}

// 2. هل في تنبيهات مستحقة النهاردة؟
// (بنتأكد الأول عشان منعملش فحص للداتابيز كل مرة)
if (empty($_SESSION['reminders_sent_day']) || $_SESSION['reminders_sent_day'] != $today_str) {
    // لو مفيش علامة إن تنبيهات النهاردة اتبعتت، افحص الداتابيز
    if (checkPendingReminders($pdo)) {
        // لو لقيت تنبيهات، ابعتها
        $auto_run_logs['reminders'] = sendDailyReminders($pdo, $BOT_TOKEN, $CHAT_ID);
        $_SESSION['reminders_sent_day'] = $today_str; // علم إنها اتبعتت
    } else {
        // لو مفيش، علم برضه عشان متفحصش تاني النهاردة
         $_SESSION['reminders_sent_day'] = $today_str;
    }
}


// --- (ب) منطق التشغيل اليدوي (لو ضغطت على زرار) ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action == 'reminders') {
        $manual_run_log = sendDailyReminders($pdo, $BOT_TOKEN, $CHAT_ID);
        $_SESSION['reminders_sent_day'] = $today_str; // علم إنها اتبعتت (يدوياً)
    } elseif ($action == 'report') {
        $manual_run_log = sendMonthlyReport($pdo, $BOT_TOKEN, $CHAT_ID);
        $_SESSION['report_sent_month'] = $this_month_str; // علم إنه اتبعت (يدوياً)
    } else {
        $manual_run_log = "أمر غير معروف.";
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة تحكم التليجرام</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .card-header h4 { color: #0d6efd; }
        /* (((( إضافة 4: تنسيق جديد للوج )))) */
        .log-container .alert {
            font-family: Consolas, monospace;
            font-size: 0.9rem;
            margin-bottom: 8px !important;
            border: none;
            border-right: 4px solid;
        }
        .log-container .alert-success { border-color: #198754; }
        .log-container .alert-danger { border-color: #dc3545; }
        .log-container .alert-info { border-color: #0dcaf0; }
        .log-container .alert-primary { border-color: #0d6efd; font-weight: bold; }
        .log-container .alert-secondary { border-color: #6c757d; }
        .log-container .alert-light { border-color: #ccc; }
    </style>
</head>
<body style="background-color: #f8f9fa;">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                
                <div class="card mb-4 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center bg-white py-3">
                        <h4 class="mb-0">
                            <i class="bi bi-robot"></i> لوحة تحكم بوت التليجرام
                        </h4>
                        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-right-short"></i> العودة للرئيسية</a>
                    </div>
                    <div class="card-body">
                        <p class="lead">استخدم هذه الأزرار لتجربة إرسال التنبيهات والتقارير يدوياً.</p>
                        <p class="text-muted">
                            <strong>ملاحظة تلقائية:</strong> عند فتحك لهذه الصفحة، يتم فحص (التنبيهات اليومية) و (التقرير الشهري) تلقائياً وإرسالها إذا كانت مستحقة ولم تُرسل اليوم.
                        </p>
                        <hr>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                            <a href="telegram_admin.php?action=reminders" class="btn btn-primary btn-lg px-4">
                                <i class="bi bi-bell-fill"></i> إرسال تنبيهات التجديد (يدوي)
                            </a>
                            <a href="telegram_admin.php?action=report" class="btn btn-info btn-lg px-4 text-dark">
                                <i class="bi bi-graph-up-arrow"></i> إرسال التقرير الشهري (يدوي)
                            </a>
                        </div>
                    </div>
                </div>

                <?php if (!empty($auto_run_logs)): ?>
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-success text-white">
                        <i class="bi bi-magic"></i> نتائج التشغيل التلقائي (Auto-Run)
                    </div>
                    <div class="card-body log-container">
                        <p class="text-muted">تم تشغيل المهام التالية تلقائياً عند تحميل الصفحة:</p>
                        <?php
                        if (isset($auto_run_logs['report'])) {
                            echo formatLogForDisplay($auto_run_logs['report']);
                        }
                        if (isset($auto_run_logs['reminders'])) {
                            echo formatLogForDisplay($auto_run_logs['reminders']);
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($manual_run_log)): ?>
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <i class="bi bi-hand-index-thumb-fill"></i> نتيجة التشغيل اليدوي (Manual)
                    </div>
                    <div class="card-body log-container">
                        <?php echo formatLogForDisplay($manual_run_log); ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</body>
</html>