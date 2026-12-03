/* One game across every STIMPACK /games/<slug>/ top-level navigation.
 * Web Locks are origin/profile scoped. No heartbeat or stale localStorage lease.
 */
(() => {
    "use strict";
    const cfg = window.stimpackGameLaunch;
    if (!cfg || window.top !== window) return;
    const KEY = "stimpack:all-web-games:v1";
    const notice = document.getElementById("notice");
    const heading = document.getElementById("heading");
    const detail = document.getElementById("detail");
    const retry = document.getElementById("retry");
    let frame = null, release = null, acquiring = false, generation = 0, active = true;
    let pokerGuestKey = null;
    function show(title, message, canRetry) {
        heading.textContent = title; detail.textContent = message;
        retry.hidden = !canRetry; notice.hidden = false;
    }
    function stop() {
        generation++;
        active = false;
        if (frame) { frame.remove(); frame = null; }
        if (pokerGuestKey) { try { sessionStorage.removeItem(pokerGuestKey); } catch (_) {} pokerGuestKey = null; }
        if (release) { release(); release = null; }
        acquiring = false;
    }
    function isGame(url) { return url.origin === location.origin && /^\/games\/[a-z0-9_-]+(?:\/|$)/i.test(url.pathname); }
    function slug(url) { return url.pathname.split("/")[2].toLowerCase(); }
    const current = new URL(cfg.url, location.origin);
    function attachNavigation() {
        try {
            const url = new URL(frame.contentWindow.location.href);
            if (url.origin !== location.origin) return;
            // The catalog and home are not games. Leave the wrapper to release the lock.
            if (url.pathname === "/" || /^\/games\/(?:index\.(?:php|html))?$/i.test(url.pathname)) {
                location.replace(url.href); return;
            }
            frame.contentDocument.addEventListener("click", e => {
                if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
                const a = e.target.closest?.("a[href]");
                if (!a || a.download || (a.target && a.target !== "_self")) return;
                const dest = new URL(a.href, url);
                if (dest.origin !== location.origin) return;
                if (isGame(dest)) {
                    if (slug(dest) !== slug(current)) {
                        e.preventDefault();
                        alert("STIMPACK에서는 동시에 하나의 게임만 실행할 수 있습니다. 기존 게임을 종료한 뒤 다시 실행하세요.");
                    }
                    return;
                }
                // Preserve normal top-level navigation to the site and login.
                if (/^\/(?:$|games\/?$|apps(?:\/|$)|tools(?:\/|$)|community(?:\/|$)|music(?:\/|$)|test(?:\/|$)|auth(?:\/|$)|wow(?:\/|$))/i.test(dest.pathname)) {
                    e.preventDefault(); location.assign(dest.href);
                }
            });
        } catch (_) { /* cross-origin OAuth navigations are left alone */ }
    }
    function start() {
        if (acquiring || frame || !active) return;
        if (!navigator.locks || !window.isSecureContext) {
            show("게임 실행 환경 확인 필요","중복 실행 방지를 지원하는 최신 HTTPS 브라우저에서 이용해 주세요.",false);
            return;
        }
        acquiring = true;
        const attempt = ++generation;
        show("게임 실행 확인 중","실행권을 확인하고 있습니다.",false);
        navigator.locks.request(KEY,{mode:"exclusive",ifAvailable:true},async lock => {
            if (!active || attempt !== generation) return;
            acquiring = false;
            if (!lock) {
                show("이미 실행 중인 게임이 있습니다.","STIMPACK에서는 동시에 하나의 게임만 실행할 수 있습니다. 기존 게임 탭이나 창을 종료한 후 다시 확인해 주세요.",true);
                return;
            }
            try {
                await new Promise(resolve => {
                    release = resolve;
                    frame = document.createElement("iframe");
                    frame.id="game-frame"; frame.title=cfg.title;
                    frame.allow="fullscreen; autoplay";
                    if (slug(current) === "poker") {
                        // New launch = new guest identity; internal iframe navigations retain it.
                        try {
                            for (let i = sessionStorage.length - 1; i >= 0; i--) {
                                const key = sessionStorage.key(i);
                                if (key && key.startsWith("stimpack.poker.guest.")) sessionStorage.removeItem(key);
                            }
                            frame.name = "stimpack-poker-" + crypto.randomUUID();
                            pokerGuestKey = "stimpack.poker.guest." + frame.name;
                        } catch (_) {}
                    }
                    frame.addEventListener("load",attachNavigation);
                    frame.src=cfg.url+location.hash;
                    (document.getElementById("poker-stage") || document.body).appendChild(frame);
                    notice.hidden=true;
                });
            } finally { if (attempt === generation) release=null; }
        }).catch(err => {
            if (attempt !== generation) return;
            acquiring=false;
            show("게임 실행 확인 실패","브라우저 실행권을 확인할 수 없습니다. 다시 시도해 주세요.",true);
            console.warn("[STIMPACK game session]",err);
        });
    }
    retry.addEventListener("click",start);
    window.addEventListener("pagehide",stop);
    window.addEventListener("pageshow",e=>{if(e.persisted){active=true;start();}});
    start();
})();
