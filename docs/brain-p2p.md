# STIMPACK BRAIN 공통 P2P 엔진 v1

- PHP API: /api/brain/p2p.php
- JS: /assets/js/brain-p2p.js
- DB: sql/brain-p2p.sql
- GameLab Google 세션 인증, CSRF, 방 소속 검증.
- 게임/모드별 1:1 자동 매칭, 서버 생성 공통 난수 seed.
- WebRTC reliable ordered DataChannel, SDP non-trickle ICE.
- 연결 전만 PHP polling; 연결 후 게임 데이터는 DataChannel로 직접 송수신.
- 직접 연결용 Google STUN 기본값; TURN 미설정. IP가 상대방/STUN 제공자에게 노출될 수 있음.
- 게임별 규칙, 이동 검증, 시간 동기화, 재접속, 승패/랭킹은 아직 미구현. P2P 상대 메시지는 신뢰하지 말 것.
- 방은 대기 90초, 매칭 후 신호 교환 3분; 이 만료는 연결 후 P2P 플레이를 종료하지 않음. 만료된 방은 정기 삭제 필요. 장시간 대전 중 중복 매칭 방지는 추후 별도 설계.
- 신규 매칭은 같은 계정에서 동시에 하나의 활성 방만 허용 (신호 교환 유효기간 내).

## 연결 예시

```js
const pvp = new BrainP2P();
pvp.addEventListener('state', e => console.log(e.detail));
pvp.addEventListener('message', e => console.log(e.detail));
const room = await pvp.join('2048', 'classic-4x4');
pvp.send('move', { direction: 'left', seq: 1 });
await pvp.leave();
```

## 설치

```sh
cd /var/www/gamelab
git pull origin main
sudo mysql gamelab < sql/brain-p2p.sql
php -l api/brain/p2p.php
curl -sS 'https://stimpack.pe.kr/api/brain/p2p.php?action=session'
```

## 정리

```sql
DELETE FROM brain_p2p_rooms WHERE expires_at < UTC_TIMESTAMP();
```

실제 서로 다른 Google 계정/네트워크 2개로 연결 및 데이터 교환 검증 필요.
