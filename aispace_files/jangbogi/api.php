<?php
// 장보기 목록 API. 읽기, 추가, 체크, 삭제 네 가지만 허용한다.
//   GET  api.php                                   읽기
//   POST api.php {"action":"add","name":"우유"}     추가
//   POST api.php {"action":"check","id":1,"done":true}  체크/해제
//   POST api.php {"action":"delete","id":1}        삭제
// 성공하면 항상 {"ok":true,"items":[...]} 로 전체 목록을 돌려준다.

declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const NAME_MAX = 50;

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail(int $status, string $message): never
{
    respond($status, ['ok' => false, 'message' => $message]);
}

// DB 접속 정보는 서버가 환경변수로 넣어준다. 코드에 적지 않는다.
function db(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST'),
        getenv('DB_PORT') ?: '3306',
        getenv('DB_NAME')
    );
    $pdo = new PDO($dsn, (string) getenv('DB_USER'), (string) getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS shopping (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(50) NOT NULL,
            done BOOLEAN NOT NULL DEFAULT FALSE,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) DEFAULT CHARSET = utf8mb4'
    );
    return $pdo;
}

function items(PDO $pdo): array
{
    $rows = $pdo->query('SELECT id, name, done FROM shopping ORDER BY id')->fetchAll();
    return array_map(
        fn(array $r): array => ['id' => (int) $r['id'], 'name' => $r['name'], 'done' => (bool) $r['done']],
        $rows
    );
}

// 앞뒤 공백을 없앤다. 빈 칸이나 너무 긴 글자는 거절한다.
function cleanName(mixed $value): string
{
    if (!is_string($value)) {
        fail(400, '살 것을 써 주세요.');
    }
    $name = preg_replace('/^[\s\x{200B}\x{FEFF}]+|[\s\x{200B}\x{FEFF}]+$/u', '', $value);
    if ($name === null || $name === '') {
        fail(400, '살 것을 써 주세요.');
    }
    if (preg_match_all('/./su', $name) > NAME_MAX) {
        fail(400, '50자까지 쓸 수 있어요.');
    }
    return $name;
}

function requireId(array $input): int
{
    $id = $input['id'] ?? null;
    if (!is_int($id) || $id < 1) {
        fail(400, '잘못된 요청입니다.');
    }
    return $id;
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';

try {
    if ($method === 'GET') {
        respond(200, ['ok' => true, 'items' => items(db())]);
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        fail(405, '허용하지 않는 요청입니다.');
    }

    // JSON 요청만 받는다. (다른 사이트의 일반 폼 전송을 막는다.)
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        fail(415, '허용하지 않는 요청입니다.');
    }

    $input = json_decode((string) file_get_contents('php://input', false, null, 0, 4096), true);
    if (!is_array($input)) {
        fail(400, '잘못된 요청입니다.');
    }

    switch ($input['action'] ?? null) {
        case 'add':
            $name = cleanName($input['name'] ?? null);
            $pdo = db();
            $pdo->prepare('INSERT INTO shopping (name) VALUES (?)')->execute([$name]);
            break;

        case 'check':
            $id = requireId($input);
            $done = $input['done'] ?? null;
            if (!is_bool($done)) {
                fail(400, '잘못된 요청입니다.');
            }
            $pdo = db();
            $pdo->prepare('UPDATE shopping SET done = ? WHERE id = ?')->execute([(int) $done, $id]);
            break;

        case 'delete':
            $id = requireId($input);
            $pdo = db();
            $pdo->prepare('DELETE FROM shopping WHERE id = ?')->execute([$id]);
            break;

        default:
            fail(400, '허용하지 않는 요청입니다.');
    }

    respond(200, ['ok' => true, 'items' => items($pdo)]);
} catch (Throwable $e) {
    // 자세한 오류는 서버 로그에만 남긴다.
    error_log('shopping api: ' . $e->getMessage());
    fail(500, '서버에서 문제가 생겼어요.');
}
