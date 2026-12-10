<?php
declare(strict_types=1);
if (!isset($acarsLoggedIn)) { http_response_code(404); exit; }
?>
<style>
.acars-guide{width:min(1180px,calc(100% - 32px));margin:0 auto 32px;color:#e7f2fc;scroll-margin-top:105px}
.acars-guide h2{margin:0 0 8px;font-size:25px}
.acars-guide-intro{margin:0 0 18px;color:#b8cddd;line-height:1.7}
.acars-guide-list{display:grid;gap:9px}
.acars-guide details{background:#0c2031;border:1px solid #29465e;border-radius:12px;overflow:hidden}
.acars-guide summary{display:flex;align-items:center;gap:12px;cursor:pointer;padding:15px 18px;font-weight:700;list-style:none}
.acars-guide summary::-webkit-details-marker{display:none}
.acars-guide summary::after{content:'+';margin-left:auto;color:#70d4fc;font-size:20px;flex:none}
.acars-guide details[open] summary::after{content:'−'}
.acars-guide summary:focus-visible{outline:2px solid #70d4fc;outline-offset:-3px}
.acars-guide-num{color:#70d4fc;font-size:13px;font-variant-numeric:tabular-nums}
.acars-guide-content{padding:0 18px 18px;color:#c3d7e5;line-height:1.8;font-size:14px}
.acars-guide-content p{margin:8px 0}
.acars-guide-content ol{margin:12px 0;padding-left:23px}
.acars-guide-content li{margin:5px 0}
.acars-guide-tip{border-left:3px solid #70d4fc;background:#13283b;padding:12px 14px;border-radius:0 8px 8px 0}
.acars-guide-tip strong{color:#70d4fc}
@media(max-width:760px){.acars-guide summary{padding:13px;gap:8px;font-size:14px}.acars-guide-content{padding:0 13px 13px}}
</style>
<section class="acars-guide" id="acars-guide" aria-labelledby="acars-guide-title">
  <span class="acars-kicker">BEGINNER GUIDE</span>
  <h2 id="acars-guide-title">ACARS 초보자 가이드</h2>
  <p class="acars-guide-intro">처음 시작하는 항공사 운영부터 흑자 경영까지, 궁금한 항목을 눌러 확인하세요. 게임 내 수요, 비용과 운항 결과에 따라 운영 전략을 조정하는 것이 중요합니다.</p>
  <div class="acars-guide-list">
    <details>
      <summary><span class="acars-guide-num">01</span><span>초보자 필독! 처음 시작하는 항공사 경영</span></summary>
      <div class="acars-guide-content">
        <p>처음에는 항공사 규모보다 안정적인 첫 수익을 목표로 하세요.</p>
        <ol><li>항공사 이름과 허브 공항을 정해 항공사를 설립합니다.</li><li>보유 항공기가 있는지 확인하고, 부족하면 항공기 시장에서 구매 또는 임대합니다.</li><li>노선 메뉴의 기회 목록에서 목적지를 선택하고 노선을 개설합니다.</li><li>항공기를 노선에 배정하고 인도 및 출발 일정을 확인합니다.</li><li>첫 착륙 이후 운항 기록에서 실제 수익과 비용을 확인합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 조종석의 첫 한 시간 체크리스트와 일일 목표를 활용하세요. 접속하지 않는 동안에도 게임의 운항 시간이 진행됩니다.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">02</span><span>첫 허브 공항을 선택하는 방법</span></summary>
      <div class="acars-guide-content">
        <p>허브는 항공사의 운영 거점이며 시장 접근성과 고정 비용에 영향을 줍니다.</p>
        <ol><li>지도에서 관심 공항을 클릭하여 취항 항공사와 공항 혼잡도를 살펴봅니다.</li><li>주변 목적지의 예상 수요, 거리 및 경쟁사를 확인합니다.</li><li>허브 개설 비용과 월 운영비를 비교합니다.</li><li>초기에는 관리하기 쉬운 단거리 노선을 확보할 수 있는 거점을 고려합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 대형 공항이라고 반드시 유리한 것은 아닙니다. 경쟁과 비용까지 비교하고, 추가 허브는 기존 사업이 안정된 후 검토하세요.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">03</span><span>첫 항공기 구매 및 임대 방법</span></summary>
      <div class="acars-guide-content">
        <p>항공기 시장에서는 신품과 중고 항공기를 확인할 수 있으며 신품 주문 시 구매 또는 임대 조건을 비교할 수 있습니다.</p>
        <ol><li>함대 메뉴에서 항공기 구매 또는 글로벌 시장을 엽니다.</li><li>기종의 가격, 항속거리, 좌석 수, 연료 소비량, 요구 등급을 확인합니다.</li><li>배송 허브와 객실 구성을 선택합니다. 비즈니스석과 일등석은 일반석보다 많은 공간을 사용합니다.</li><li>현금 구매 비용과 임대 보증금 및 월 납부액을 비교하고 주문을 확정합니다.</li><li>인도 완료 후 노선에 배정합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 구매 후 남은 현금으로 노선 개설비, 운영비와 정비비를 감당할 수 있어야 합니다. 임대는 초기 지출을 줄일 수 있지만 고정 비용이 발생합니다.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">04</span><span>신규 노선 개설과 항공기 배정</span></summary>
      <div class="acars-guide-content">
        <p>노선 개설만으로는 수익이 발생하지 않습니다.</p>
        <ol><li>노선 메뉴에서 계획 허브를 선택하고 기회 목록을 확인합니다.</li><li>목적지의 거리, 예상 일일 수익, 수요, 손익분기 탑승률과 경쟁사를 비교합니다.</li><li>개설비를 확인한 후 노선을 개설합니다.</li><li>함대에서 항공기를 선택해 운항 노선을 배정합니다. 항속거리와 현재 위치를 확인하고 필요한 경우 허브로 재배치합니다.</li><li>운항 횟수를 확인한 뒤 예정된 출발과 첫 착륙을 기다립니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 운항 중인 항공기는 노선 변경이 제한될 수 있습니다. 노선에 배정되지 않은 항공기는 수익 없이 비용만 발생할 수 있습니다.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">05</span><span>적자를 피하는 항공권 가격 설정</span></summary>
      <div class="acars-guide-content">
        <p>높은 운임이 항상 높은 수익을 뜻하지는 않습니다.</p>
        <ol><li>활성 노선에서 운임 수정 메뉴를 엽니다.</li><li>추천 운임을 기준으로 공격적·추천·프리미엄 설정을 비교합니다.</li><li>예상 탑승률, 일일 수익과 시장 점유율의 변화를 살펴봅니다.</li><li>필요한 경우 좌석 등급별 운임을 직접 조정하고 저장합니다.</li><li>실제 착륙 기록에서 수익과 비용을 확인한 후 다시 조정합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 운임 편집기의 전망에는 임대료와 허브 비용이 제외될 수 있습니다. 기업 재무 화면에서 최종 순현금흐름을 반드시 확인하세요.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">06</span><span>운항 횟수와 탑승률 관리 방법</span></summary>
      <div class="acars-guide-content">
        <p>수요에 맞는 좌석 공급과 항공기 활용률을 유지하는 것이 핵심입니다.</p>
        <ol><li>활성 노선의 주간 왕복 횟수와 배정 항공기를 확인합니다.</li><li>예상 탑승률과 손익분기 탑승률을 비교합니다.</li><li>빈 좌석이 많으면 운임을 낮추거나 횟수 및 항공기 규모를 줄이는 방법을 검토합니다.</li><li>수요가 충분하고 이익이 안정적이면 운항 횟수 또는 항공기를 늘리는 방안을 검토합니다.</li><li>변경 후 실제 운항 결과와 항공기 하루 운항 시간을 다시 확인합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 탑승률이 높아도 운임이 너무 낮으면 적자일 수 있습니다. 공항 슬롯, 항속거리와 실제 가능한 운항 횟수도 함께 고려하세요.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">07</span><span>항공기 정비 및 자동 정비 설정</span></summary>
      <div class="acars-guide-content">
        <p>기체 상태가 낮아지면 운항 지속에 문제가 생길 수 있습니다.</p>
        <ol><li>함대 메뉴에서 각 항공기의 상태와 정비 가능 여부를 확인합니다.</li><li>정비 실행 전 표시되는 비용과 운항 중단 시간을 확인합니다.</li><li>운항 또는 인도 중인 항공기는 정비가 제한됩니다.</li><li>함대의 자동 정비 설정에서 서비스 기준 상태와 허브에서만 정비할지 여부를 확인합니다.</li><li>필요하면 개별 항공기의 자동 정비 설정도 조정합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 자동 정비는 무료가 아닙니다. 정비비를 감당할 현금을 남겨 두고, 상태가 심각하게 악화되기 전에 관리하세요.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">08</span><span>항공사 재무관리와 흑자 경영 방법</span></summary>
      <div class="acars-guide-content">
        <p>매출이 많아도 고정 비용을 감당하지 못하면 현금이 줄어듭니다.</p>
        <ol><li>기업 메뉴에서 현금, 순현금흐름, 항공편 수익 및 고정 비용을 확인합니다.</li><li>운영 장부에서 연료비, 승무원 임금, 정비비, 공항 이용료 등의 비용을 살펴봅니다.</li><li>임대료와 허브 운영비의 청구 주기 및 다음 공제액을 확인합니다.</li><li>적자 노선은 운임, 운항 횟수, 항공기 배정을 조정하고 필요하면 폐쇄를 검토합니다.</li><li>구매와 확장 전 예비 자금을 확보합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 첫 착륙 한 번의 이익으로 판단하지 말고 여러 운항 기록과 전체 고정 비용을 함께 비교하세요.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">09</span><span>항공사 등급 상승과 사업 확장</span></summary>
      <div class="acars-guide-content">
        <p>항공사 등급에 따라 구매 가능한 기종이 달라질 수 있습니다.</p>
        <ol><li>기업 메뉴의 회사 정보에서 현재 등급과 다음 등급 조건을 확인합니다.</li><li>누적 수익과 활성 노선 등 화면에 표시된 조건을 충족하도록 운영합니다.</li><li>기존 노선이 안정적으로 수익을 내는지 먼저 확인합니다.</li><li>더 많은 수요를 확보할 수 있는 노선과 기종을 비교합니다.</li><li>추가 허브 개설 시 즉시 비용과 월 운영비를 검토합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 등급은 규모 확장의 수단이지 목표 자체가 아닙니다. 조건을 채우기 위해 적자 노선을 무리하게 늘리지 마세요.</p>
      </div>
    </details>
    <details>
      <summary><span class="acars-guide-num">10</span><span>초보자가 자주 하는 실수</span></summary>
      <div class="acars-guide-content">
        <p>아래 항목을 먼저 확인하면 불필요한 손실을 줄이는 데 도움이 됩니다.</p>
        <ol><li>항공기 구매에 현금을 모두 사용하지 않습니다.</li><li>노선 개설 후 항공기 배정과 인도 상태를 확인합니다.</li><li>항속거리 초과, 공항 슬롯 부족, 수요보다 많은 좌석 공급을 피합니다.</li><li>운임을 과도하게 높이거나 낮추지 않고 실제 수익을 비교합니다.</li><li>정비와 임대료, 허브 비용을 잊지 않습니다.</li><li>네트워크 연결이 불안정할 때는 큰 변경을 보류하고 연결 회복을 확인합니다.</li></ol>
        <p class="acars-guide-tip"><strong>운영 TIP</strong> · 번역이 어색하거나 메뉴가 이해되지 않는다면 아래 ACARS 커뮤니티에 화면과 질문을 남겨 주세요. 운영 경험도 함께 공유해 주세요.</p>
      </div>
    </details>
  </div>
</section>
