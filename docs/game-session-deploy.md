# All web games: one running tab per browser profile
The games and catalog data are excluded from this repository. This gateway applies at Nginx document entry, without editing deployed game builds. It does not limit different browser profiles/devices, and is not a security boundary against deliberately embedded iframe URLs or clients spoofing Fetch Metadata.

## Before enabling
Inspect the actual HTTPS server block (nginx -T), list all catalog URLs from data/catalog/games.json, and inventory game entry pages. The provided map covers /games/<slug>/ and index/play/game HTML/PHP, plus extensionless routes. Add any other actual launch file paths to the map; keep API, OAuth, assets and downloads excluded. Verify PHP uses the original $request_uri for REQUEST_URI. Existing frame policies must permit same-origin framing. Test on staging first: nested game iframes, OAuth popups, fullscreen, touch, history, and saves.

## Deployment
Pull this repository into the actual GameLab deployment. Install deploy/nginx-game-session-http.conf in an include loaded inside http {}, e.g. /etc/nginx/conf.d/stimpack-game-session.conf (only if conf.d is included in http). Include the absolute path of deploy/nginx-game-session-server.conf once in the existing HTTPS server block, before other server rewrite rules. Do not replace server configuration. Run nginx -t before reloading. Clear only existing HTML page caches if necessary. Close pre-existing game tabs before testing.

## Test
1. Open a registered game; its original page loads inside the gateway only after exclusive lock acquisition.
2. Open a different game in a second tab; notice only, no game iframe.
3. Close first tab; click retry; second game starts.
4. Repeat same-game, refresh, direct play.html, back/forward and browser restart.
5. Verify game list, tools, apps, community, OAuth callback, Drive restoration, and binary downloads.
6. Verify all catalog launch URLs, including case-sensitive Baduk paths and nonstandard entries.
7. Confirm same-origin games with frame restrictions or top-level assumptions work. If not, use native entry integration for those games rather than weakening security headers.
Rollback: remove only the server include and http map include, nginx -t, reload. No save files are changed.
