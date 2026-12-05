# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## 개요

가족이 휴대폰과 PC에서 함께 쓰는 장보기 목록 웹앱. 앱은 `aispace_files/jangbogi/`의 두 파일이 전부이고 cafe24 AI Space(PHP 8.2 + MySQL)에 배포되어 있다. 문서, 화면 문구, 커밋 메시지는 한국어로 쓴다.

- `PRD.md`: 요구사항. 기능 범위와 "이번에 만들지 않는 것"의 기준
- `STEPS.md`: 뼈대 > 기능 > 디자인 > 점검 4단계 체크리스트. 실제로 확인한 항목만 완료 표시한다

## 명령

빌드, 린트, 테스트 도구와 패키지 관리자는 없다. 개발 PC에 PHP도 없다.

- **화면 시험:** `index.html`만 열면 `api.php`가 없어 불러오기 실패가 뜬다. 아래 API 약속을 흉내 내는 임시 서버를 저장소 밖(scratchpad)에 만들어 시험하고, 임시로 만든 `.claude/launch.json`은 지운다.
- **`api.php` 확인:** 배포해야만 실행할 수 있다. 배포 주소는 cafe24 커넥터의 `list_my_projects`로 찾는다.
- **배포 주소 점검:** DB는 가족이 실제로 쓰는 데이터다. 쓰기 시험은 직접 추가한 항목만 바꾸고 끝나면 지운다. Python으로 호출할 때 인증서 오류가 나면 `SSL_CERT_FILE=/etc/ssl/cert.pem`을 지정한다(검증을 끄지 않는다).

## 구조

브라우저는 DB에 직접 닿지 않는다: `index.html` → `api.php` → MySQL `shopping` 테이블.

### API 약속

| 요청 | 본문 |
|---|---|
| `GET api.php` | 없음 |
| `POST api.php` | `{"action":"add","name":"우유"}` |
| `POST api.php` | `{"action":"check","id":1,"done":true}` |
| `POST api.php` | `{"action":"delete","id":1}` |

- 성공하면 네 요청 모두 전체 목록 `{"ok":true,"items":[{id,name,done}]}`, 실패하면 `{"ok":false,"message":…}`
- 이 네 가지 외에는 거절한다. POST는 `Content-Type: application/json`만 받고, `id`는 정수, `done`은 불리언이어야 한다.

### 화면 쪽 동작

- `request()`가 모든 요청을 한 줄로 세워 순서대로 보내고, 대기 중인 요청이 없을 때만 `render()`한다. 늦게 온 응답이 화면을 되돌리지 않게 하는 장치라서 `fetch`를 따로 호출하지 않는다.
- 항목 이름은 `textContent`로만 넣는다.
- 다른 기기의 변경은 새로고침, `visibilitychange`, 이후의 저장 응답으로 반영된다. 실시간 동기화는 범위 밖이다.
- 화면의 오류 문구는 `index.html`이 직접 정한다. 서버의 `message`는 보여주지 않는다.

### 함께 바꿔야 하는 것

- 이름 길이 50자: `index.html`의 `maxlength`, `api.php`의 `NAME_MAX`와 오류 문구, `VARCHAR(50)`, `PRD.md`
- 빈 칸 거절: 화면(`trim`)과 서버(`cleanName`) 양쪽
- 테이블 정의는 `api.php`의 `CREATE TABLE IF NOT EXISTS`뿐이다. 이미 있는 테이블에는 이 문장을 고쳐도 반영되지 않는다.

## 지켜야 할 제약

- 화면은 HTML, CSS, JS를 `index.html` 한 파일에 둔다. 외부 라이브러리와 웹폰트를 불러오지 않는다.
- 디자인은 저장소 밖 `../../toss.md`(토스 design.md)를 따른다. 색은 `:root` 변수로 쓰고, 화면 문구는 해요체다.
- DB는 cafe24 MySQL이다. 처음 요청에 있던 RLS, GRANT, Publisher 키 방식은 이 선택으로 대체됐다(`PRD.md` 7절).
- DB 접속 정보는 서버가 주는 환경변수(`DB_USER`이며 `DB_USERNAME`이 아니다)로만 읽는다. cafe24 도구 응답에 DB 비밀번호가 포함될 수 있으니 파일이나 답변에 옮기지 않는다.
- GitHub 저장소는 공개다. 앱에 로그인이 없으므로 배포 주소, cafe24 계정 이름, DB 정보를 저장소에 적지 않는다.

## 배포 (cafe24 커넥터)

`git push`는 GitHub에만 올라가고 배포되지 않는다.

1. 변경 도구를 부르기 전에 프로젝트 이름과 작업 내용을 알리고 "진행할까요?"로 확인받는다.
2. `get_project_status`로 `source`가 `internal`인지, 런타임이 PHP인지 확인한다.
3. `project_upload`의 `create_session`(`repo: jangbogi`, `update: true`) → 응답의 URL로 `curl -F "file=@index.html"` 식으로 파일 업로드 → `finalize`(`deploy: false`) → `update_project`

- 업데이트하려고 삭제 후 재배포하지 않는다. `force`는 쓰지 않는다.
- Dockerfile, docker-compose, DB 접속 정보를 적은 `.env`를 만들지 않는다.
