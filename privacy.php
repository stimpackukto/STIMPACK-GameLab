<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
$pageTitle = '개인정보처리방침';
require __DIR__ . '/includes/header.php';
?>
<section class="subhero"><div class="container"><h1>개인정보처리방침</h1><p>STIMPACK GAME LAB의 개인정보 처리 및 Google 사용자 데이터 보호 안내</p></div></section>
<section class="section"><article class="container legal" style="max-width:920px;line-height:1.85;overflow-wrap:anywhere">
<p>시행일: 2026년 12월 1일</p>
<p>STIMPACK GAME LAB(이하 운영자)은 https://stimpack.pe.kr 에서 제공하는 웹게임, 도구, 앱 안내, 커뮤니티 및 비공개 테스트 관련 서비스에서 개인정보를 다음과 같이 처리합니다. 개별 앱이나 연계 서비스에 별도 개인정보처리방침이 있는 경우 해당 서비스의 추가 처리 내용은 그 방침에서 안내합니다.</p>
<h2>1. 처리 목적 및 항목</h2>
<ul>
<li>Google 로그인: Google 계정 식별자(sub), 이메일 주소, 이름, 프로필 이미지 주소, 로그인 시각을 사용자 식별, 로그인 유지 및 권한 확인에 사용합니다. Google 비밀번호는 수집하지 않습니다.</li>
<li>커뮤니티 및 의견 제출: 작성자 정보, 게시글, 댓글, 첨부파일, 링크 및 의견 등 이용자가 제공한 정보를 게시, 관리, 문의 처리 및 부정 이용 방지에 사용합니다. 공개 게시물은 다른 이용자가 열람할 수 있습니다.</li>
<li>비공개 테스트: 앱 등록 정보, 신청자 이메일, 신청·확인 및 참여 상태를 테스트 모집, 신청 전달 및 진행 관리에 사용합니다. 신청 과정에서 해당 앱 개발자에게 참여에 필요한 이메일 등 신청 정보가 전달될 수 있습니다.</li>
<li>서비스 운영: 접속 IP, 요청 시각, 브라우저 정보 등 서버 접속 기록과 세션 쿠키가 서비스 제공, 장애 분석 및 보안 목적으로 처리될 수 있습니다.</li>
</ul>
<h2>2. Google Drive 연동 (Shapez)</h2>
<p>이용자가 Drive 저장 또는 가져오기를 요청할 때 Google 공식 OAuth 인증을 이용합니다. 요청 권한은 OpenID 계정 확인 및 <code>https://www.googleapis.com/auth/drive.appdata</code> 입니다. 이 권한은 해당 앱의 전용 데이터 영역에 한정되며 이용자의 일반 Drive 문서, 사진 또는 다른 앱의 파일을 읽거나 수정하는 데 사용하지 않습니다.</p>
<p>게임 공장 저장 데이터, 저장 목록 및 백업 시각은 브라우저와 Google Drive 사이에서 직접 전송됩니다. 운영자는 개인 게임 저장 파일을 STIMPACK 서버에 업로드하거나 보관하지 않습니다. 인증에 필요한 계정 식별정보 및 접근·갱신 토큰은 서버 세션에서 인증 확인 및 갱신에만 사용됩니다. 게임 데이터는 광고, 이용자 프로파일링, 판매 또는 AI 학습에 사용하지 않습니다. Drive 저장은 버튼을 누른 경우에 수행되며 브라우저 자체 자동 저장은 별도로 유지됩니다.</p>
<p>Google API에서 받은 정보의 사용 및 전송은 <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noopener noreferrer">Google API Services User Data Policy</a>의 제한적 사용(Limited Use) 요건을 포함하여 해당 정책을 준수합니다. Google 사용자 데이터를 광고 제공자에게 전달하지 않습니다. Google의 자체 데이터 처리에 대해서는 <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google 개인정보처리방침</a>을 참고하세요.</p>
<h2>3. 보유 및 이용 기간, 파기</h2>
<p>로그인 및 Drive 인증 정보는 로그인 세션의 유지 및 인증에 필요한 기간 동안 처리하며, 세션 종료 또는 만료에 따라 사용할 수 없게 됩니다. 게시물, 테스트 신청 및 문의 기록은 서비스 제공과 해당 업무 처리에 필요한 기간 동안 보유하고, 처리 목적이 달성되거나 유효한 삭제 요청이 접수되면 지체 없이 파기합니다. 법령에 따라 보존할 필요가 있는 정보는 해당 법정 기간 동안 별도로 보존할 수 있습니다. 전자적 정보는 복구하기 어려운 방법으로 삭제합니다.</p>
<p>브라우저 저장 데이터와 개인 Drive 백업은 이용자가 관리합니다. 홈페이지 로그아웃이나 권한 철회만으로 기존 Drive 파일 또는 브라우저 저장 파일이 자동 삭제되지는 않습니다.</p>
<h2>4. 제3자 제공, 외부 서비스 및 국외 처리</h2>
<p>운영자는 개인정보를 판매하지 않으며, 이용자가 요청한 테스트 신청 전달, 별도 동의 또는 법령상 근거가 있는 경우를 제외하고 개인정보를 제3자에게 제공하지 않습니다. Google 로그인, Drive 및 광고 서비스 이용 과정에서 Google이 각 서비스 제공에 필요한 정보를 처리하며, Google의 시스템은 국외에 위치할 수 있습니다. Google 서비스의 이용 및 개인정보 처리는 해당 서비스의 약관과 개인정보처리방침도 적용됩니다.</p>
<h2>5. 쿠키 및 광고</h2>
<p>사이트는 로그인 유지 및 서비스 기능에 필요한 세션 쿠키와 브라우저 저장소를 사용합니다. Google AdSense 등 광고 서비스는 쿠키 또는 유사 기술을 사용하여 광고 제공, 측정 및 개인 맞춤 광고를 처리할 수 있습니다. 이용자는 브라우저 설정에서 쿠키를 관리하고 <a href="https://myadcenter.google.com/" target="_blank" rel="noopener noreferrer">Google 내 광고 센터</a>에서 광고 설정을 변경할 수 있습니다. 쿠키를 차단하면 로그인 등 일부 기능이 제한될 수 있습니다. Drive에서 받은 데이터는 광고에 이용하지 않습니다.</p>
<h2>6. 이용자의 권리와 삭제 방법</h2>
<ul>
<li>개인정보 열람, 정정, 삭제, 처리정지 및 동의 철회는 아래 이메일로 요청할 수 있습니다. 본인 확인 후 관계 법령에 따라 처리합니다.</li>
<li>Google Drive 접근 권한은 <a href="https://myaccount.google.com/connections" target="_blank" rel="noopener noreferrer">Google 계정의 서드 파티 연결 관리</a>에서 철회할 수 있습니다.</li>
<li>Drive 앱 전용 데이터는 Google Drive 설정의 앱 관리에서 해당 앱의 숨겨진 데이터 삭제 기능을 이용할 수 있습니다. 브라우저 저장 데이터는 사이트 데이터 삭제 기능으로 제거할 수 있습니다. 삭제 전에 필요한 게임을 백업하세요.</li>
<li>법정대리인의 동의가 필요한 만 14세 미만 이용자는 해당 동의 없이 개인정보를 제출하지 않아야 하며, 법정대리인은 권리 행사를 요청할 수 있습니다.</li>
</ul>
<h2>7. 안전성 확보 조치</h2>
<p>HTTPS 통신, 세션 기반 인증, 계정별 접근 확인, OAuth 요청 검증 및 최소 권한 사용을 통해 개인정보를 보호합니다. 인증 토큰은 인증 목적 외에 사용하지 않으며 공개 게시물에 비밀번호 등 민감한 정보를 작성하지 않도록 주의해 주세요.</p>
<h2>8. 개인정보 보호 문의</h2>
<p>운영 및 개인정보 보호 담당: STIMPACK GAME LAB 운영자<br>이메일: <a href="mailto:esotarsound@gmail.com">esotarsound@gmail.com</a></p>
<p>개인정보 침해 상담은 개인정보침해 신고센터(<a href="https://privacy.kisa.or.kr/">privacy.kisa.or.kr</a>, 국번 없이 118) 및 개인정보 분쟁조정위원회(<a href="https://www.kopico.go.kr/">www.kopico.go.kr</a>)를 이용할 수 있습니다.</p>
<h2>9. 방침 변경</h2><p>처리 내용이나 관련 법령이 변경되면 이 페이지에 변경 내용과 시행일을 안내합니다.</p>
</article></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
