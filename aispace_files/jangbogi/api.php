<?php
// 1단계: 뼈대. 2단계에서 DB 연결과 읽기, 추가, 체크, 삭제를 만든다.

header('Content-Type: application/json; charset=utf-8');

http_response_code(501);
echo json_encode(['ok' => false, 'message' => '아직 준비 중입니다.'], JSON_UNESCAPED_UNICODE);
