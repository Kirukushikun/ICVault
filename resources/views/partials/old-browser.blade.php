{{--
    A plain notice for browsers too old to run ICVault, instead of a page of
    unstyled HTML whose buttons do nothing.

    The test is support for CSS cascade layers: every Tailwind 4 style sits in
    an @layer, and a browser without them (Safari before 15.4, so iOS/iPadOS
    12-15.3) drops all of it. Such a browser also can't parse the app's
    JavaScript, so this script is written in old syntax (var, no arrows) and
    styles itself inline, depending on nothing else on the page.

    Supported browsers skip it after one property check.
--}}
<script>
    (function () {
        if ('CSSLayerBlockRule' in window) return;

        function show() {
            var box = document.createElement('div');
            box.setAttribute('role', 'alert');
            box.style.cssText = 'position:fixed;top:0;right:0;bottom:0;left:0;z-index:2147483647;display:-webkit-box;display:-webkit-flex;display:flex;'
                + '-webkit-box-align:center;-webkit-align-items:center;align-items:center;-webkit-box-pack:center;-webkit-justify-content:center;justify-content:center;'
                + 'padding:24px;background:#0D0D11;color:#fff;font-family:-apple-system,Roboto,Helvetica,Arial,sans-serif;text-align:center;overflow:auto';
            box.innerHTML =
                '<div style="max-width:440px">'
                + '<div style="font-size:26px;font-weight:700;letter-spacing:0.5px;margin-bottom:6px">IC<span style="color:#C3073F">Vault</span></div>'
                + '<div style="font-size:11px;font-weight:700;letter-spacing:0.2em;text-transform:uppercase;color:#ec5c86;margin:22px 0 10px">Browser too old</div>'
                + '<div style="font-size:20px;font-weight:600;line-height:1.35;margin-bottom:14px">This browser can\'t run ICVault.</div>'
                + '<div style="font-size:15px;line-height:1.6;color:rgba(255,255,255,0.7)">'
                + 'ICVault needs Safari 15.4 or newer (iOS or iPadOS 15.4 and up), or a current version of Chrome, Edge or Firefox on a computer or Android device.'
                + '<br><br>On an iPhone or iPad, every browser uses the system\'s own Safari engine, so installing another browser won\'t help. Updating iOS will, if this device can.'
                + '</div>'
                + '</div>';
            document.body.appendChild(box);
        }

        if (document.body) show();
        else document.addEventListener('DOMContentLoaded', show);
    })();
</script>
