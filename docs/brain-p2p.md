# STIMPACK GameLab 공식 PvP 공통 접속 엔진

2026-12-06 공식 채택. BRAIN 시리즈에 한정하지 않고 GameLab의 P2P 기반 1:1 대전 게임 전체에서 공통 사용한다.

## 신규 게임 개발 필수 규칙

- 별도 게임별 매칭 서버나 WebRTC 접속 엔진을 중복 개발하지 않는다.
- 기존 Google 로그인 세션과 공통 PHP API를 사용한다.
- 공통 JS를 서버의 절대 경로에서 불러오고, 게임별 고유 game/mode 값을 지정한다.
- 기존 경로 및 BrainP2P 클래스 이름은 호환성을 위해 유지한다.
- 게임별 엔진은 규칙, 화면, 입력, 대전 메시지, 검증 및 승패를 담당한다. 공통 엔진에는 특정 게임 규칙을 넣지 않는다.
- 연결 전에는 PHP/MySQL로 매칭과 SDP 및 ICE 후보를 교환하고, 연결 후에는 WebRTC DataChannel로 직접 통신한다. 연결 완료 후 신호 교환 polling을 중단한다.
- 별도 상시 실행 Node.js/WebSocket 게임 서버 또는 서버 메모리 기반 게임 상태 관리를 기본적으로 사용하지 않는다.
- TURN 중계는 현재 미설정. 직접 연결 불가 환경은 실패 안내를 제공하며 중계 도입은 별도 결정한다.
- 상대방 메시지는 신뢰하지 않으며 정식 랭킹은 게임별 서버 검증 및 결과 저장을 설계한 뒤 적용한다.
- 공통 엔진 변경 시 기존 연동 게임의 호환성을 확인하고 캐시 버전을 갱신한다.

## 현재 경로 및 계약

- PHP API: /api/brain/p2p.php
- JS: /assets/js/brain-p2p.js (현재 배포 캐시 버전 4)
- DB: sql/brain-p2p.sql (brain_p2p_rooms, brain_p2p_locks, brain_p2p_ice)
- 인증: GameLab Google 세션, CSRF, 방 소속 검증.
- 게임/모드별 1:1 자동 매칭, 서버 생성 공통 난수 seed.
- WebRTC reliable ordered DataChannel, 즉시 SDP 교환 및 Trickle ICE.
- Google 및 Cloudflare STUN 기본값. IP가 상대방/STUN 제공자에게 노출될 수 있음.
- 이벤트: state, match, diagnostic, message, error, disconnect.
- 메시지 형식: {v:1,type,payload}. type 최대 48자, 직렬화 메시지 최대 32768 문자.
- 방은 대기 90초, 매칭 후 신호 교환 3분; 만료는 이미 연결된 P2P 플레이를 종료하지 않음.
- 동일 계정 활성 방 제한은 신호 교환 유효기간 내 적용. 자동 재접속, 장시간 대전 중 중복 매칭 방지, 정식 승패/랭킹은 아직 미구현.

## 신규 게임 연동 예시

```html
<script src="/assets/js/brain-p2p.js?v=4"></script>
```

```js
const pvp = new BrainP2P();
pvp.addEventListener('state', e => console.log(e.detail));
pvp.addEventListener('diagnostic', e => console.log(e.detail));
pvp.addEventListener('message', e => console.log(e.detail));
pvp.addEventListener('disconnect', e => console.log(e.detail));
try {
  const room = await pvp.join('my-game', 'classic-1v1');
  console.log(room.role, room.seed);
  // 실제 게임 입력 이벤트에서 호출:
  // pvp.send('move', { direction: 'left', seq: 1 });
} catch (err) {
  console.error(err.message);
}
// 대전 종료 또는 취소 시 await pvp.leave();
```

## 적용 및 검증 현황

첫 연동 게임: STIMPACK-2048 (영원의 조각), 클래식 4×4 연습 대전.
2026-12-06 사용자 실제 테스트: PC ↔ 스마트폰 동일 Wi-Fi 및 LTE 연결 성공.
모든 네트워크 연결 보장 또는 대규모 동시 매칭 부하 검증을 의미하지 않는다.

## 서버 설치 / 업데이트

```sh
cd /var/www/gamelab
git pull origin main
sudo mysql gamelab < sql/brain-p2p.sql
php -l api/brain/p2p.php
curl -sS 'https://stimpack.pe.kr/api/brain/p2p.php?action=session'
```

## 정리

만료된 방은 정기 삭제 필요. ICE 후보는 방 삭제 시 외래 키 CASCADE로 삭제된다. 자동 정리 작업은 아직 설정되지 않았다.

```sql
DELETE FROM brain_p2p_rooms WHERE expires_at < UTC_TIMESTAMP();
```
