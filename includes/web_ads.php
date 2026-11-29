<?php
declare(strict_types=1);

/* Shared STIMPACK website display units. The common header loads AdSense. */
function stimpack_web_ad(string $side): void
{
    if ($side !== 'left' && $side !== 'right') {
        throw new InvalidArgumentException('Invalid ad side');
    }
    $slot = $side === 'left' ? '9572375206' : '8364777308';
    echo '<div class="stimpack-web-ad" google-side-rail-overlap="false" data-stimpack-ad-side="' . $side . '" aria-label="광고">';
    echo '<ins class="adsbygoogle" data-ad-client="ca-pub-3505785580107470" data-ad-slot="' . $slot . '"';
    echo ' style="display:inline-block;width:160px;height:600px"';
    echo '></ins></div>';
}

function stimpack_web_ads_init(): void
{
    static $printed = false;
    if ($printed) return;
    $printed = true;
    ?>
<script>
(function(){
    function init(){
        document.querySelectorAll('.stimpack-web-ad > ins.adsbygoogle').forEach(function(ad){
            if(ad.dataset.stimpackRequested || ad.hasAttribute('data-adsbygoogle-status') || ad.getBoundingClientRect().width < 160 || !ad.getClientRects().length) return;
            ad.dataset.stimpackRequested = '1';
            try { (window.adsbygoogle = window.adsbygoogle || []).push({}); }
            catch(error) { console.warn('STIMPACK display ad:', error); }
        });
    }
    if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true});
    else init();
    window.addEventListener('resize', init);
})();
</script>
<?php
}

/* Home and public catalog rails: ordinary document-positioned ads, never sticky. */
function stimpack_web_catalog_rails(): void
{
    $path = rtrim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    if (!in_array($path, ['', '/index.php', '/games', '/games/index.php', '/apps', '/apps/index.php', '/tools', '/tools/index.php', '/music', '/music/index.php', '/community', '/community/index.php', '/test', '/test/index.php'], true)) return;
    ?>
<style>
.stimpack-catalog-ad-anchor{position:relative}
.stimpack-catalog-rail{display:none;position:absolute;top:0;width:160px;height:600px}
.stimpack-catalog-rail-left{right:calc(100% + 16px)}
.stimpack-catalog-rail-right{left:calc(100% + 16px)}
@media(min-width:1540px) and (hover:hover) and (pointer:fine){
 .stimpack-catalog-rail{display:block}
}
</style>
<template id="stimpack-catalog-rails">
 <aside class="stimpack-catalog-rail stimpack-catalog-rail-left" google-side-rail-overlap="false"><?php stimpack_web_ad('left'); ?></aside>
 <aside class="stimpack-catalog-rail stimpack-catalog-rail-right" google-side-rail-overlap="false"><?php stimpack_web_ad('right'); ?></aside>
</template>
<script>
(function(){
 const template=document.getElementById('stimpack-catalog-rails');
 if(!template || document.querySelector('.stimpack-web-ad, main ins.adsbygoogle'))return;
 const anchor=document.querySelector('#play .home-game-grid') || document.querySelector('main .section > .container') || document.querySelector('main > .container');
 if(!anchor)return;
 const rect=anchor.getBoundingClientRect();
 if(rect.width<=0)return;
 anchor.classList.add('stimpack-catalog-ad-anchor');
 anchor.appendChild(template.content.cloneNode(true));
 function fit(){
  const r=anchor.getBoundingClientRect();
  const fits=r.left>=176 && document.documentElement.clientWidth-r.right>=176;
  anchor.querySelectorAll('.stimpack-catalog-rail').forEach(function(rail){rail.style.display=fits?'':'none';});
 }
 fit();
 window.addEventListener('resize',fit);
})();
</script>
<?php
    stimpack_web_ads_init();
}
