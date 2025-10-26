<?php
// (دالة مساعدة صغيرة لعرض أزرار الحالة)
function get_status_buttons($note, $sub_id, $is_update = false) {
    $note_id = $note['id'];
    $status = $note['status'];
    $btn_size = $is_update ? 'btn-sm' : 'btn-md';
    $html = '';

    $html .= "<form action='update_note_status.php' method='POST' class='d-inline-flex gap-1'>";
    $html .= "<input type='hidden' name='note_id' value='{$note_id}'>";
    $html .= "<input type='hidden' name='subscription_id' value='{$sub_id}'>";
    
    // زر "جاري العمل"
    if ($status == 'open') {
        $html .= "<input type='hidden' name='new_status' value='in_progress'>";
        $html .= "<button type='submit' class='btn {$btn_size} btn-warning'>";
        $html .= "<i class='bi bi-play-fill'></i> ".($is_update ? '' : 'بدء العمل (جاري)')."</button>";
        $html .= "</form>"; // (إغلاق الفورم هنا)
        
        // فورم جديد لزر "تم الحل"
        $html .= "<form action='update_note_status.php' method='POST' class='d-inline-flex'>";
        $html .= "<input type='hidden' name='note_id' value='{$note_id}'>";
        $html .= "<input type='hidden' name='subscription_id' value='{$sub_id}'>";
    }
    
    // زر "تم الحل"
    if ($status == 'open' || $status == 'in_progress') {
        $html .= "<input type='hidden' name='new_status' value='resolved'>";
        $html .= "<button type='submit' class='btn {$btn_size} btn-success'>";
        $html .= "<i class='bi bi-check-lg'></i> ".($is_update ? '' : 'تم الحل')."</button>";
    }
    
    // (((( إضافة: زر "لم يتم الحل" (إعادة الفتح) ))))
    if ($status == 'resolved') {
        $html .= "<input type='hidden' name='new_status' value='open'>";
        $html .= "<button type='submit' class='btn {$btn_size} btn-danger'>";
        $html .= "<i class='bi bi-arrow-return-left'></i> ".($is_update ? '' : 'لم يتم الحل (إعادة فتح)')."</button>";
    }
    
    $html .= "</form>";
    return $html;
}

// (دالة مساعدة لعرض شارة الحالة)
function get_status_badge($status) {
    if ($status == 'in_progress') {
        return "<span class='badge bg-warning text-dark'>جاري العمل</span>";
    } elseif ($status == 'resolved') {
        return "<span class='badge bg-success'>تم الحل</span>";
    }
    // (open)
    return "<span class='badge bg-danger'>مفتوحة</span>";
}
?>

<div class="note-card">
    <div class="note-header d-flex justify-content-between align-items-center">
        <div>
            <?php if ($note['type'] == 'problem'): ?>
                <span class="badge <?php echo $note['status'] == 'resolved' ? 'bg-success' : ($note['status'] == 'in_progress' ? 'bg-warning text-dark' : 'bg-danger'); ?> fs-6">
                    <i class="bi bi-bug-fill"></i> مشكلة (<?php echo $note['status'] == 'resolved' ? 'تم الحل' : ($note['status'] == 'in_progress' ? 'جاري العمل' : 'مفتوحة'); ?>)
                </span>
            <?php else: ?>
                <span class="badge bg-info fs-6"><i class="bi bi-chat-dots-fill"></i> رأي</span>
            <?php endif; ?>
        </div>
        <div>
            <form action="delete_note.php" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذه المشكلة وكل تحديثاتها؟');">
                <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                <input type="hidden" name="subscription_id" value="<?php echo $sub['id']; ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger me-2" title="حذف المشكلة بالكامل">
                    <i class="bi bi-trash"></i>
                </button>
            </form>
            <small class="text-muted"><?php echo $note['created_at']; ?></small>
        </div>
    </div>
    
    <div class="note-body">
        <p class="mb-3"><?php echo nl2br(htmlspecialchars($note['content'])); ?></p>
        
        <?php $attachments = get_attachments($note['id'], $pdo); ?>
        <?php if (!empty($attachments)): ?>
            <div class="mb-3">
                <?php foreach ($attachments as $att): ?>
                    <a href="<?php echo $att['file_path']; ?>" target="_blank"><img src="<?php echo $att['file_path']; ?>" class="attachment-thumb" alt="مرفق"></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php $updates = get_updates($note['id'], $pdo); ?>
        <?php if (!empty($updates)): ?>
            <h6 class="mt-4">المهام الفرعية (التحديثات):</h6>
            <ul class="update-list mt-3">
                <?php foreach ($updates as $update): ?>
                    <li>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div>
                                <small class="text-muted"><?php echo $update['created_at']; ?></small>
                                <?php echo get_status_badge($update['status']); // (عرض حالة المهمة) ?>
                            </div>
                            <form action="delete_update.php" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا التحديث؟');">
                                <input type="hidden" name="note_id" value="<?php echo $update['id']; ?>">
                                <input type="hidden" name="subscription_id" value="<?php echo $sub['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="حذف التحديث"><i class="bi bi-x-lg"></i></button>
                            </form>
                        </div>
                        
                        <p class="mb-2"><?php echo nl2br(htmlspecialchars($update['content'])); ?></p>
                        
                        <?php $update_attachments = get_attachments($update['id'], $pdo); ?>
                        <?php if (!empty($update_attachments)): ?>
                            <div>
                                <?php foreach ($update_attachments as $att): ?>
                                    <a href="<?php echo $att['file_path']; ?>" target="_blank"><img src="<?php echo $att['file_path']; ?>" class="attachment-thumb" alt="مرفق"></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php echo get_status_buttons($update, $sub['id'], true); ?>
                        
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <?php if ($note['type'] == 'problem'): ?>
        <div class="note-footer">
            
            <div class="mb-3">
                <label class="form-label small fw-bold">التحكم بالمشكلة الأساسية:</label>
                <div class="d-flex gap-2">
                    <?php echo get_status_buttons($note, $sub['id'], false); ?>
                </div>
            </div>

            <hr class="my-3">
            
            <form action="add_update_action.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="subscription_id" value="<?php echo $sub['id']; ?>">
                <input type="hidden" name="parent_note_id" value="<?php echo $note['id']; ?>">
                
                <div class="mb-2">
                    <label class="form-label small">إضافة مهمة فرعية / تحديث:</label>
                    <textarea name="content" class="form-control form-control-sm" rows="2" placeholder="اكتب التحديث هنا... (مثال: تم حل نصف المشكلة)" required></textarea>
                </div>
                <div class="row">
                    <div class="col-8">
                        <label class="form-label small">إرفاق صورة (اختياري):</label>
                        <input type="file" name="attachment" class="form-control form-control-sm" accept="image/*">
                    </div>
                    <div class="col-4 d-grid">
                        <button type="submit" class="btn btn-sm btn-info mt-auto">
                            <i class="bi bi-plus"></i> إضافة مهمة
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>