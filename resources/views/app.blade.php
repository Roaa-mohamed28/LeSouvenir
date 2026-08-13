<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Le Souvenir</title>
    <meta name="description" content="Le Souvenir — hand-poured candles, wax melts, ceramic burners, tealights, and curated gift sets. Scented moments, made to be remembered." />
    <style>html, body { height: 100%; margin: 0; } #root { height: 100%; }</style>
    @if (file_exists(public_path('hot')))
      {{-- Dev: الصفحة تُقدَّم من Blade وليس من Vite، فيُحقَن React Fast-Refresh preamble يدويًا (يُغفل في الإنتاج). --}}
      @php $hot = trim((string) file_get_contents(public_path('hot'))); @endphp
      <script type="module">
        import RefreshRuntime from "{{ $hot }}/@react-refresh";
        RefreshRuntime.injectIntoGlobalHook(window);
        window.$RefreshReg$ = () => {};
        window.$RefreshSig$ = () => (type) => type;
        window.__vite_plugin_react_preamble_installed__ = true;
      </script>
    @endif
    @vite(['resources/js/main.tsx'])
  </head>
  <body>
    <div id="root"></div>
  </body>
</html>
