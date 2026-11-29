<?php
declare(strict_types=1);

/* Shared STIMPACK website display units. The common header loads AdSense. */
function stimpack_web_ad(string $side): void
{
    if ($side !== 'left' && $side !== 'right') {
        throw new InvalidArgumentException('Invalid ad side');
    }
    $slot = $side === 'left' ? '9572375206' : '8364777308';
    echo '<div class="stimpack-web-ad" data-stimpack-ad-side="' . $side . '" aria-label="광고">';
    echo '<ins class="adsbygoogle" data-ad-client="ca-pub-3505785580107470" data-ad-slot="' . $slot . '"';
    if ($side === 'left') {
        echo ' style="display:block" data-ad-format="auto" data-full-width-responsive="true"';
    } else {
        echo ' style="display:inline-block;width:160px;height:600px"';
    }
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
            if(ad.dataset.stimpackRequested || ad.hasAttribute('data-adsbygoogle-status') || ad.getBoundingClientRect().width <= 0) return;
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
