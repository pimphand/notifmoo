{{-- Notifmoo: config & SDK. Include di layout sebelum </body> --}}
<script>
window.NOTIFMOO_API_BASE = @json(rtrim(config('notifmoo.url'), '/'));
window.NOTIFMOO_TRIGGER_URL = @json(route('notifmoo.trigger'));
window.NOTIFMOO_NOTIFY_URL = @json(route('notifmoo.notify'));
window.NOTIFMOO_CSRF_TOKEN = @json(csrf_token());
window.NOTIFMOO_SW_PATH = @json(asset('vendor/notifmoo/sw-notifmoo.js'));
</script>
<script src="{{ asset('vendor/notifmoo/notifmoo.js') }}" defer></script>
<script>
(function(){ if (!('serviceWorker' in navigator)) return; navigator.serviceWorker.register(window.NOTIFMOO_SW_PATH || '{{ asset('vendor/notifmoo/sw-notifmoo.js') }}', { scope: '/' }).catch(function(){}); })();
</script>
