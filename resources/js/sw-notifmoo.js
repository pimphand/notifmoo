/**
 * Service Worker untuk Notifmoo – menampilkan push notification & meneruskan ke halaman.
 * Daftarkan dengan: navigator.serviceWorker.register('/vendor/notifmoo/sw-notifmoo.js', { scope: '/' })
 */
self.addEventListener('push', function (event) {
  var title = 'Notifikasi';
  var body = 'Pesan baru dari Web Push.';
  var icon = null;
  var payloadData = null;
  if (event.data) {
    try {
      var raw = typeof event.data.text === 'function' ? event.data.text() : (event.data.text || '');
      if (raw && raw.length > 0) {
        var data = JSON.parse(raw);
        payloadData = data;
        if (data.event && data.data) {
          if (data.data.title) title = String(data.data.title);
          if (data.data.body) body = String(data.data.body);
          if (data.data.icon) icon = String(data.data.icon);
          if (!title || title.length === 0) title = String(data.event);
          if (!body || body.length === 0) body = JSON.stringify(data.data);
        } else {
          if (data.title) title = String(data.title);
          if (data.body) body = String(data.body);
          if (data.icon) icon = String(data.icon);
        }
      }
    } catch (e) {
      try {
        if (event.data.json) {
          var data = event.data.json();
          payloadData = data;
          if (data && data.title) title = String(data.title);
          if (data && data.body) body = String(data.body);
          if (data && data.icon) icon = String(data.icon);
        }
      } catch (e2) {
        if (event.data.text) body = event.data.text() || body;
      }
    }
  }
  if (!title || title.length === 0) title = 'Notifikasi';
  if (!body || body.length === 0) body = 'Pesan baru.';

  if (!icon || icon.length === 0) {
    icon = self.location.origin + '/vendor/notifmoo/icon-default.png';
  }

  var payload = { type: 'push-received', title: title, body: body };
  if (payloadData) {
    payload.event = payloadData.event;
    payload.channel = payloadData.channel;
    payload.data = payloadData.data;
    if (icon) payload.icon = icon;
  }
  var tag = 'notifmoo-' + Date.now();

  try {
    var channel = new BroadcastChannel('web-push-alert');
    channel.postMessage(payload);
  } catch (e) {}

  var notifOpts = { body: body, tag: tag, requireInteraction: false, icon: icon };

  function show(opts) {
    return self.registration.showNotification(title, opts || notifOpts);
  }

  var showPromise = show()
    .catch(function () {
      return show({ body: body, tag: tag, requireInteraction: false });
    });

  var notifyPromise = showPromise
    .then(function () {
      return self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    })
    .then(function (clientList) {
      clientList.forEach(function (client) {
        if (client.postMessage) client.postMessage(payload);
      });
    })
    .catch(function () {});

  event.waitUntil(showPromise.then(function () { return notifyPromise; }).catch(function () {}));
});

self.addEventListener('notificationclick', function (event) {
  event.notification.close();
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
      if (clientList.length > 0 && clientList[0].focus) {
        return clientList[0].focus();
      }
      if (clients.openWindow) {
        return clients.openWindow('/');
      }
    })
  );
});
