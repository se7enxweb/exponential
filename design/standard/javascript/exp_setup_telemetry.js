/*
 * The browser's copy of the setup wizard's anonymous usage report (kernel/classes/expsetuptelemetry.php): one
 * beacon when the page is shown, to the https:// address and with the JSON the server put on #exp-setup-telemetry
 * (a "run" of https://install.exponential.earth/schema/telemetry.schema.json: a random run id, the install path, the
 * version, the page, PHP major.minor, the database type). It is sent as text/plain, so the browser asks nothing
 * first. The wizard also reports the page from its server; install.exponential.earth counts the run once. Nothing
 * here reads the page, the address or a cookie, and a failure is ignored. Off with site.ini [SetupSettings]
 * Telemetry=disabled.
 */
(function () {
    'use strict';
    var el = document.getElementById('exp-setup-telemetry');
    if (!el) { return; }
    var url = el.getAttribute('data-url') || '';
    var body = el.getAttribute('data-fields') || '';
    if (url.indexOf('https://') !== 0 || body === '' || body.length > 4096) { return; }
    try {
        if (navigator.sendBeacon && window.Blob && navigator.sendBeacon(url, new Blob([body], { type: 'text/plain' }))) { return; }
    } catch (e) { /* fall back below */ }
    try {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type', 'text/plain');
        xhr.timeout = 3000;
        xhr.send(body);
    } catch (e) { /* the report is optional */ }
}());
