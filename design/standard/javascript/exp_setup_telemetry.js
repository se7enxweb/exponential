/*
 * The browser's copy of the setup wizard's anonymous usage report (kernel/classes/expsetuptelemetry.php): one
 * beacon when the page is shown, to the https:// address and with the fields the server put on
 * #exp-setup-telemetry (a random run id, the version, the step, PHP major.minor, the database type). The wizard
 * also reports the page from its server; exponential.earth counts the run once. Nothing here reads the page, the
 * address or a cookie, and a failure is ignored. Off with site.ini [SetupSettings] Telemetry=disabled.
 */
(function () {
    'use strict';
    var el = document.getElementById('exp-setup-telemetry');
    if (!el) { return; }
    var url = el.getAttribute('data-url') || '';
    var body = el.getAttribute('data-fields') || '';
    if (url.indexOf('https://') !== 0 || body === '' || body.length > 1024) { return; }
    try {
        if (navigator.sendBeacon && window.URLSearchParams && navigator.sendBeacon(url, new URLSearchParams(body))) { return; }
    } catch (e) { /* fall back below */ }
    try {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.timeout = 3000;
        xhr.send(body);
    } catch (e) { /* the report is optional */ }
}());
