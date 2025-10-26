<?php
require 'db.php';
date_default_timezone_set('Africa/Cairo');

// #########################################
// ( 1. دوال تحويل النقاط إلى نجوم )
// #########################################

/**
 * دالة تحول النقاط (مثل 90, 75) إلى تقييم (من 0 إلى 5)
 */
function convertScoreToRating($score) {
    if ($score >= 95) return 5.0;
    if ($score >= 85) return 4.5;
    if ($score >= 75) return 4.0;
    if ($score >= 65) return 3.5;
    if ($score >= 55) return 3.0;
    if ($score >= 45) return 2.5;
    if ($score >= 35) return 2.0;
    if ($score >= 25) return 1.5;
    if ($score >= 15) return 1.0;
    if ($score > 0) return 0.5;
    return 0.0;
}

/**
 * دالة تعرض النجوم (HTML) بناءً على التقييم
 */
function displayStarRating($rating) {
    $html = "";
    $full_stars = floor($rating); // عدد النجوم الكاملة
    $half_star = ($rating - $full_stars) >= 0.5; // هل يوجد نصف نجمة؟
    $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0); // النجوم الفارغة

    // 1. إضافة النجوم الكاملة
    for ($i = 0; $i < $full_stars; $i++) {
        $html .= '<i class="bi bi-star-fill"></i>';
    }
    // 2. إضافة نصف النجمة
    if ($half_star) {
        $html .= '<i class="bi bi-star-half"></i>';
    }
    // 3. إضافة النجوم الفارغة
    for ($i = 0; $i < $empty_stars; $i++) {
        $html .= '<i class="bi bi-star"></i>';
    }
    return $html;
}

// #########################################
// ( 2. منطق حساب النقاط (المعدل) )
// #########################################

// (((( تعديل 1: جلب التقييم اليدوي مع الاسم ))))
$stmt_subs = $pdo->query("SELECT id, name, rating FROM subscriptions WHERE status = 'active'");
$subscriptions = $stmt_subs->fetchAll(PDO::FETCH_ASSOC);
$scores_data = [];

foreach ($subscriptions as $sub) {
    $id = $sub['id'];
    $name = $sub['name'];
    
    // (أ) حساب نقاط الأداء (المشاكل والملاحظات)
    $stmt_problems = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN is_resolved = 0 THEN 1 ELSE 0 END) AS unresolved,
            SUM(CASE WHEN is_resolved = 1 THEN 1 ELSE 0 END) AS resolved
        FROM notes 
        WHERE subscription_id = ? AND type = 'problem'
    ");
    $stmt_problems->execute([$id]);
    $problems = $stmt_problems->fetch(PDO::FETCH_ASSOC);
    
    $unresolved_count = (int)($problems['unresolved'] ?? 0);
    $resolved_count = (int)($problems['resolved'] ?? 0);
    
    $stmt_reviews = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE subscription_id = ? AND type = 'review'");
    $stmt_reviews->execute([$id]);
    $reviews_count = (int)$stmt_reviews->fetchColumn();
    
    $performance_score = 100 - ($unresolved_count * 50) + ($resolved_count * 10) + ($reviews_count * 5);
    
    // (ب) (((( تعديل 2: حساب نقاط التقييم اليدوي ))))
    $manual_rating = (int)($sub['rating'] ?? 3); // افتراضي 3 (محايد)
    $manual_score = 0;
    switch ($manual_rating) {
        case 5: $manual_score = 30; break;  // 5 نجوم = +30 نقطة (ممتاز)
        case 4: $manual_score = 15; break;  // 4 نجوم = +15 نقطة (جيد)
        case 3: $manual_score = 0; break;   // 3 نجوم = 0   نقطة (محايد)
        case 2: $manual_score = -20; break; // 2 نجوم = -20 نقطة (سيء)
        case 1: $manual_score = -40; break; // 1 نجمة  = -40 نقطة (سيء جدا)
        case 0: $manual_score = -60; break; // 0 نجوم = -60 نقطة (كارثي)
    }

    // (ج) (((( تعديل 3: جمع النقاط ))))
    $total_score = $performance_score + $manual_score;
    
    // (د) تحويل النقاط الإجمالية لنجوم
    $rating = convertScoreToRating($total_score);
    
    $scores_data[] = [
        'name' => $name,
        'score' => $total_score, // النقاط الإجمالية (للتفاصيل)
        'rating' => $rating,     // التقييم بالنجوم (للرسم)
        'unresolved' => $unresolved_count
    ];
}

// 3. ترتيب الخدمات من الأعلى للأقل
usort($scores_data, function($a, $b) {
    return $b['score'] <=> $a['score'];
});

// 4. تحويلها لـ JSON
$scores_json = json_encode($scores_data);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إحصائيات وتقييم الخدمات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    
    <style>
        body {
            background-color: #f4f7f6; /* لون خلفية أفتح ومريح للعين */
        }
        .dashboard-wrapper {
            display: grid;
            grid-template-columns: 1fr 340px; /* المحتوى الرئيسي والشريط الجانبي */
            gap: 24px;
            padding: 24px;
            max-width: 1400px;
            margin: auto;
        }
        .dashboard-content { grid-column: 1 / 2; }
        .dashboard-sidebar { 
            grid-column: 2 / 3; 
            position: sticky;
            top: 24px; /* تثبيت الشريط الجانبي عند النزول */
        }
        
        /* تحسين الكروت */
        .card {
            border: none;
            border-radius: 12px; /* حواف أنعم */
            box-shadow: 0 4px 12px rgba(0,0,0,0.05); /* ظل أنعم */
            background-color: #ffffff;
            overflow: hidden; /* لإخفاء أي زوائد */
        }
        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid #f0f0f0;
            padding: 1.25rem;
            font-weight: 500;
        }
        .card-body {
            padding: 1.5rem;
        }
        
        /* تحسين الهيدر */
        .dashboard-header {
            background-color: #ffffff;
            padding: 1.5rem 2rem;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .dashboard-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0;
        }
        
        /* تحسين قائمة النجوم */
        .star-rating-display {
            color: #ffc107; /* لون النجوم الأصفر */
            direction: ltr; /* ضمان عرض النجوم من اليسار لليمين */
            font-size: 1.1rem;
        }
        .list-group-flush .list-group-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f0f0f0;
        }
        .list-group-flush .list-group-item:last-child {
            border-bottom: none;
        }
        .list-group-item strong {
            font-weight: 500;
        }

        /* لضبط العرض في الشاشات الصغيرة */
        @media (max-width: 992px) {
            .dashboard-wrapper {
                grid-template-columns: 1fr; /* عمود واحد في الشاشات الصغيرة */
            }
            .dashboard-sidebar {
                grid-row: 1; /* إظهار الشريط الجانبي أولاً في الموبايل */
                position: static; /* إلغاء التثبيت */
            }
            .dashboard-content {
                grid-row: 2;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">

    <main class="dashboard-content">

        <header class="dashboard-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-pie-chart-fill text-success"></i> إحصائيات وتقييم الخدمات</h1>
            <div>
                <a href="index.php" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-right-short"></i> العودة للرئيسية
                </a>
            </div>
        </header>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">الرسم البياني للتقييم النهائي للخدمات</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">التقييم النهائي يدمج بين (أداء الخدمة) و (تقييمك اليدوي) ويتم تحويله لتقييم من 5 نجوم.</p>
                <div style="height: 450px;">
                    <canvas id="scoresChart"></canvas>
                </div>
            </div>
        </div>
    </main>

    <aside class="dashboard-sidebar">
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-star-fill text-warning"></i> التقييم النهائي (من 5 نجوم)
            </div>
            <ul class="list-group list-group-flush">
                <?php if (empty($scores_data)): ?>
                    <li class="list-group-item text-muted">لا توجد بيانات لعرضها.</li>
                <?php else: ?>
                    <?php foreach ($scores_data as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                <?php if ($item['unresolved'] > 0): ?>
                                    <small class="d-block text-danger">
                                        (<?php echo $item['unresolved']; ?> مشاكل مفتوحة)
                                    </small>
                                <?php endif; ?>
                            </div>
                            <div class="star-rating-display fs-5">
                                <?php echo displayStarRating($item['rating']); ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
        
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle-fill"></i> كيف يُحسب التقييم؟
            </div>
            <div class="card-body">
                <p><strong>التقييم النهائي = نقاط الأداء + نقاط تقييمك</strong></p>
                
                <strong>1. نقاط الأداء:</strong>
                <ul class="list-unstyled mt-2">
                    <li class="mb-2"><strong class="text-success">+ 100</strong> نقطة أساسية</li>
                    <li class="mb-2"><strong class="text-danger">- 50</strong> (لكل مشكلة مفتوحة)</li>
                    <li class="mb-2"><strong class="text-success">+ 10</strong> (لكل مشكلة تم حلها)</li>
                    <li class="mb-2"><strong class="text-info">+ 5</strong> (لكل رأي أو ملاحظة)</li>
                </ul>
                <hr>
                <strong>2. نقاط تقييمك اليدوي:</strong>
                <ul class="list-unstyled mt-2">
                    <li class="mb-2"><strong class="text-success">+ 30</strong> (لو التقييم 5 نجوم)</li>
                    <li class="mb-2"><strong class="text-success">+ 15</strong> (لو التقييم 4 نجوم)</li>
                    <li class="mb-2"><strong>&nbsp;&nbsp; 0</strong> (لو التقييم 3 نجوم)</li>
                    <li class="mb-2"><strong class="text-danger">- 20</strong> (لو التقييم نجمتين)</li>
                    <li class="mb-2"><strong class="text-danger">- 40</strong> (لو التقييم نجمة واحدة)</li>
                </ul>
                <hr>
                <p>يتم تحويل <strong>النقاط الإجمالية</strong> إلى تقييم من 5 نجوم (مثل: 95+ نقطة = 5 نجوم).</p>
            </div>
        </div>
    </aside>

</div> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // (((( كود الرسم البياني (كما هو ولكن يعرض البيانات الجديدة) ))))
    const ctx = document.getElementById('scoresChart').getContext('2d');
    
    // 1. سحب البيانات من PHP
    const scoresData = <?php echo $scores_json; ?>;

    // 2. فصل البيانات (أسماء وتقييمات)
    const labels = scoresData.map(item => item.name);
    const ratings = scoresData.map(item => item.rating); // التقييم (0-5)
    const originalScores = scoresData.map(item => item.score); // النقاط الإجمالية

    // 3. تحديد الألوان بناءً على التقييم (0-5)
    const colors = ratings.map(rating => {
        if (rating >= 4.0) return 'rgba(25, 135, 84, 0.7)'; // أخضر
        if (rating >= 2.5) return 'rgba(255, 193, 7, 0.7)';  // أصفر
        return 'rgba(220, 53, 69, 0.7)'; // أحمر
    });

    // 4. إعداد الرسم البياني
    const myChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'التقييم (من 5)',
                data: ratings, 
                backgroundColor: colors,
                borderColor: colors.map(color => color.replace('0.7', '1')),
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            indexAxis: 'y', // أفقي
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { 
                    beginAtZero: true,
                    max: 5, // الحد الأقصى 5 نجوم
                    title: {
                        display: true,
                        text: 'التقييم (من 5 نجوم)'
                    }
                },
                y: { }
            },
            plugins: {
                legend: {
                    display: false // إخفاء العنوان العلوي
                },
                tooltip: { 
                    callbacks: {
                        label: function(context) {
                            const item = scoresData[context.dataIndex];
                            const rating_val = item.rating;
                            const score_val = item.score;
                            
                            return `التقييم: ${rating_val} نجوم (بمعدل ${score_val} نقطة)`;
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>