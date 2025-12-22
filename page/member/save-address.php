<?php
// page/member/save-address.php
require '../../_base.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

$current_user_id = $_SESSION['customer_id'] ?? 'CUS-022'; 
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
    exit;
}

try {
    $_db->beginTransaction();
    
    // 获取前端传来的 ID，判断是编辑还是新增
    $addr_id = $input['id'] ?? null; 

    if (!empty($addr_id)) {
        // --- 模式 1：执行 UPDATE (编辑模式) ---
        $stmt = $_db->prepare("
            UPDATE address SET 
                house_no = ?, street_line = ?, city = ?, state = ?, postal_code = ?, address_type = ?
            WHERE address_id = ?
        ");
        $stmt->execute([
            $input['house'],
            $input['street'],
            $input['city'],
            $input['state'],
            intval($input['zip']),
            $input['type'],
            $addr_id
        ]);
        $final_id = $addr_id;
        $mode = 'edit';
    } else {
        // --- 模式 2：执行 INSERT (新增模式) ---
        
        // 1. 生成新的 ID (A00xx)
        $stmt = $_db->query("SELECT address_id FROM address ORDER BY address_id DESC LIMIT 1");
        $last_id = $stmt->fetchColumn();
        if ($last_id) {
            $num = intval(substr($last_id, 1)); 
            $new_id = 'A' . sprintf('%04d', $num + 1); 
        } else {
            $new_id = 'A0001';
        }

        // 2. 插入到 address 表
        $stmtAddr = $_db->prepare("
            INSERT INTO address (address_id, house_no, street_line, city, state, postal_code, address_type)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtAddr->execute([
            $new_id,
            $input['house'],
            $input['street'],
            $input['city'],
            $input['state'],
            intval($input['zip']),
            $input['type']
        ]);

        // 3. 插入到 customer_address 中间表
        $stmtLink = $_db->prepare("
            INSERT INTO customer_address (customer_id, address_id, link_status)
            VALUES (?, ?, 1)
        ");
        $stmtLink->execute([$current_user_id, $new_id]);
        
        $final_id = $new_id;
        $mode = 'add';
    }

    // 统一提交事务
    $_db->commit();

    echo json_encode([
        'status' => 'success',
        'mode' => $mode,
        'data' => array_merge(['id' => $final_id], $input)
    ]);

} catch (Exception $e) {
    // 只有报错时才回滚
    $_db->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}