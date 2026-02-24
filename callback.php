<?php
// ============================
// НАСТРОЙКИ
// ============================
define('APP_ID',         '1573091');
define('APP_SECRET_KEY', '4c0672412af2c015a0949b99b8724d72');  // Серверный (секретный) ключ из панели разработчика

// Лог файл (для отладки)
define('LOG_FILE', __DIR__ . '/billing_log.txt');

// ============================
// Логирование
// ============================
function logMessage($msg) {
    $line = date('Y-m-d H:i:s') . ' | ' . $msg . PHP_EOL;
    file_put_contents(LOG_FILE, $line, FILE_APPEND);
}

// ============================
// Читаем входящий запрос
// ============================
$input = file_get_contents('php://input');
logMessage('INPUT: ' . $input);

$data = json_decode($input, true);
if (!$data) {
    // Фотострана может слать и как POST-параметры
    $data = $_POST;
}

logMessage('DATA: ' . print_r($data, true));

// ============================
// Проверка подписи (безопасность)
// ============================
// Фотострана подписывает запрос — проверяем что запрос реально от них
if (isset($data['sig'])) {
    $sig = $data['sig'];
    unset($data['sig']);

    // Сортируем параметры и собираем строку для проверки
    ksort($data);
    $str = '';
    foreach ($data as $k => $v) {
        $str .= $k . '=' . $v;
    }
    $str .= APP_SECRET_KEY;
    $expectedSig = md5($str);

    if ($sig !== $expectedSig) {
        logMessage('ERROR: Неверная подпись! sig=' . $sig . ', expected=' . $expectedSig);
        http_response_code(403);
        echo json_encode(['error' => 'invalid signature']);
        exit;
    }
}

// ============================
// Получаем данные о покупке
// ============================
$userId    = isset($data['userId'])    ? (int)$data['userId']    : 0;
$itemId    = isset($data['itemId'])    ? (int)$data['itemId']    : 0;
$amount    = isset($data['amount'])    ? (int)$data['amount']    : 1;
$isDebug   = isset($data['isDebug'])   ? (int)$data['isDebug']   : 0;

logMessage("Покупка: userId=$userId, itemId=$itemId, amount=$amount, isDebug=$isDebug");

// ============================
// Ваша логика (добавить товар пользователю и т.д.)
// ============================
// Здесь потом можно добавить:
// - начисление валюты пользователю
// - запись в базу данных
// - и т.д.

// Пока просто логируем и отвечаем успехом
logMessage("SUCCESS: Товар $itemId выдан пользователю $userId");

// ============================
// Ответ Фотостране — ОБЯЗАТЕЛЬНО
// ============================
// Фотострана ждёт {"response": true} — иначе покупка считается неуспешной
header('Content-Type: application/json');
echo json_encode(['response' => true]);
