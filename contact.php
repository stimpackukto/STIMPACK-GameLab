<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
$pageTitle = '문의';
require __DIR__ . '/includes/header.php';
?>
<section class="subhero">
  <div class="container">
    <h1>문의</h1>
    <p>STIMPACK GAME LAB 서비스에 관한 의견과 문의를 보내주세요.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:920px">
    <div class="contact-layout">
      <article class="contact-panel">
        <div class="contact-eyebrow">CONTACT · STIMPACK GAME LAB</div>
        <h2>무엇을 도와드릴까요?</h2>
        <p class="contact-description">게임 이용 중 발생한 오류, 앱 및 웹서비스 문의, 협업 제안, 계정이나 개인정보 관련 요청을 이메일로 접수합니다.</p>
        <div class="contact-email-box">
          <span class="contact-email-label">공식 문의 이메일</span>
          <a id="contactEmail" class="contact-email" href="mailto:esotarsound@gmail.com">esotarsound@gmail.com</a>
          <div class="contact-actions">
            <a class="contact-button primary" href="mailto:esotarsound@gmail.com?subject=STIMPACK%20GAME%20LAB%20%EB%AC%B8%EC%9D%98">✉ 이메일 작성</a>
            <button class="contact-button secondary" type="button" id="copyContactEmail">주소 복사</button>
          </div>
          <p class="contact-copy-status" id="contactCopyStatus" role="status" aria-live="polite"></p>
        </div>
        <p class="contact-note">이메일 작성 버튼은 기기에 설정된 메일 앱을 엽니다. 메일 앱이 없다면 주소를 복사해 사용하시면 됩니다.</p>
      </article>

      <aside class="contact-panel contact-guide">
        <h2>문의 안내</h2>
        <p>정확한 확인을 위해 아래 정보를 함께 보내주시면 도움이 됩니다.</p>
        <ul>
          <li><strong>게임 및 서비스명</strong> — 어떤 게임 또는 페이지인지</li>
          <li><strong>오류 내용</strong> — 발생한 현상과 재현 방법</li>
          <li><strong>접속 환경</strong> — PC·모바일, 브라우저 등</li>
          <li><strong>관련 자료</strong> — 필요시 스크린샷 또는 오류 메시지</li>
        </ul>
        <p class="contact-warning">비밀번호, 인증번호, 개인키 등 민감한 정보는 보내지 마세요.</p>
      </aside>
    </div>
  </div>
</section>

<style>
.contact-layout{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(280px,1fr);gap:20px;align-items:start}
.contact-panel{min-width:0;padding:30px;border:1px solid #234359;border-radius:16px;background:linear-gradient(150deg,#0d2639,#081b2b);box-shadow:0 14px 32px rgba(0,0,0,.15);color:#dae7f1}
.contact-eyebrow{font-size:12px;letter-spacing:.09em;color:#52caff;font-weight:800;margin-bottom:12px}
.contact-panel h2{font-size:23px;line-height:1.35;color:#fff;margin:0 0 14px}
.contact-description,.contact-guide p{font-size:14px;line-height:1.8;color:#a9c1d1}
.contact-email-box{margin-top:24px;padding:22px;border:1px solid #2a5e7c;border-radius:12px;background:rgba(6,18,31,.62)}
.contact-email-label{display:block;font-size:12px;color:#98bbd3;margin-bottom:7px}
.contact-email{display:inline-block;font-size:clamp(18px,2.6vw,25px);font-weight:800;color:#72d7ff;text-decoration:none;overflow-wrap:anywhere}
.contact-email:hover{text-decoration:underline}
.contact-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:21px}
.contact-button{display:inline-flex;justify-content:center;align-items:center;min-height:43px;padding:10px 17px;box-sizing:border-box;border-radius:9px;font-size:14px;font-weight:800;cursor:pointer;text-decoration:none;border:1px solid #32678c}
.contact-button.primary{background:#10aaf0;color:#061927;border-color:#10aaf0}
.contact-button.secondary{background:#112d42;color:#deefff}
.contact-button:hover{filter:brightness(1.1)}
.contact-copy-status{font-size:13px;min-height:18px;color:#7fe0ae;margin:9px 0 0}
.contact-note{font-size:12px;line-height:1.7;color:#849fb1;margin:16px 0 0}
.contact-guide ul{padding-left:20px;margin:20px 0;color:#c5d8e5;font-size:13px;line-height:1.9}
.contact-guide li+li{margin-top:9px}
.contact-guide strong{color:#fff}
.contact-guide .contact-warning{padding:12px 14px;border-radius:9px;background:rgba(255,196,110,.08);color:#edcba2}
@media(max-width:760px){.contact-layout{grid-template-columns:1fr}.contact-panel{padding:22px}.contact-actions{flex-direction:column}.contact-button{width:100%}}
</style>
<script>
(function(){
  var button=document.getElementById('copyContactEmail');
  var status=document.getElementById('contactCopyStatus');
  var address='esotarsound@gmail.com';
  if(!button)return;
  button.addEventListener('click',async function(){
    try{
      if(!navigator.clipboard || !navigator.clipboard.writeText) throw new Error('unsupported');
      await navigator.clipboard.writeText(address);
      status.textContent='이메일 주소가 복사되었습니다.';
    }catch(e){
      status.textContent='자동 복사를 지원하지 않는 브라우저입니다. 위 이메일 주소를 직접 복사해 주세요.';
    }
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
