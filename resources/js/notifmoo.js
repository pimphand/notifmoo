/**
 * Notifmoo SDK – channel + event (Pusher-like).
 * Pakai: NotifMoo.subscribe('channel').bind('event', fn)
 * Sebelum terima event, panggil NotifMoo.requestSubscription().
 *
 * Config (window):
 *   NOTIFMOO_API_BASE  – URL server push (Rust) untuk /vapid-public-key, /subscribe
 *   NOTIFMOO_TRIGGER_URL – (opsional) URL Laravel untuk trigger (dengan CSRF)
 *   NOTIFMOO_CSRF_TOKEN – (opsional) token CSRF jika pakai NOTIFMOO_TRIGGER_URL
 */
(function (global) {
  'use strict';

  var API_BASE = (typeof global.NOTIFMOO_API_BASE !== 'undefined' ? global.NOTIFMOO_API_BASE : '');
  var TRIGGER_URL = (typeof global.NOTIFMOO_TRIGGER_URL !== 'undefined' ? global.NOTIFMOO_TRIGGER_URL : '');
  var CSRF_TOKEN = (typeof global.NOTIFMOO_CSRF_TOKEN !== 'undefined' ? global.NOTIFMOO_CSRF_TOKEN : '');
  var channelList = [];
  var bindings = {};
  var vapidPublicKey = null;

  function getVapidPublicKey() {
    if (vapidPublicKey) return Promise.resolve(vapidPublicKey);
    return fetch(API_BASE + '/vapid-public-key')
      .then(function (r) { return r.json(); })
      .then(function (j) { vapidPublicKey = j.publicKey; return vapidPublicKey; });
  }

  function urlBase64ToUint8Array(base64String) {
    var padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    var rawData = window.atob(base64);
    var outputArray = new Uint8Array(rawData.length);
    for (var i = 0; i < rawData.length; ++i) outputArray[i] = rawData.charCodeAt(i);
    return outputArray;
  }

  function ensureChannel(name) {
    if (channelList.indexOf(name) === -1) channelList.push(name);
  }

  function Channel(name) {
    this.name = name;
  }
  Channel.prototype.bind = function (eventName, callback) {
    var key = this.name + '::' + eventName;
    if (!bindings[key]) bindings[key] = [];
    bindings[key].push(callback);
    return this;
  };

  function dispatch(event, channel, data) {
    var key = channel + '::' + event;
    if (bindings[key]) {
      bindings[key].forEach(function (cb) {
        try { cb(data); } catch (e) {}
      });
    }
    key = '*::' + event;
    if (bindings[key]) {
      bindings[key].forEach(function (cb) {
        try { cb(data, channel); } catch (e) {}
      });
    }
  }

  function onPushReceived(payload) {
    if (payload.event && payload.channel != null) {
      dispatch(payload.event, payload.channel, payload.data || {});
    }
    if (payload.title != null || payload.body != null && typeof global.onNotifMooNotification === 'function') {
      global.onNotifMooNotification({ title: payload.title, body: payload.body, data: payload.data });
    }
  }

  function requestSubscription() {
    var chanList = channelList.length ? channelList : ['default'];
    return (Notification.requestPermission ? Notification.requestPermission() : Promise.resolve('denied'))
      .then(function (permission) {
        if (permission !== 'granted') return Promise.reject(new Error('Permission ' + permission));
        return getVapidPublicKey();
      })
      .then(function (publicKey) {
        return navigator.serviceWorker.ready.then(function (reg) {
          return reg.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(publicKey)
          });
        });
      })
      .then(function (subscription) {
        var raw = subscription.toJSON ? subscription.toJSON() : {
          endpoint: subscription.endpoint,
          keys: {
            p256dh: btoa(String.fromCharCode.apply(null, new Uint8Array(subscription.getKey('p256dh'))))
              .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''),
            auth: btoa(String.fromCharCode.apply(null, new Uint8Array(subscription.getKey('auth'))))
              .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
          }
        };
        return fetch(API_BASE + '/subscribe', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ endpoint: raw.endpoint, keys: raw.keys, channels: chanList })
        });
      })
      .then(function (r) {
        if (!r.ok) return Promise.reject(new Error(r.statusText));
        return r.json();
      });
  }

  function trigger(channelsToSend, eventName, data) {
    var url = TRIGGER_URL || (API_BASE + '/trigger');
    var headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
    if (CSRF_TOKEN) headers['X-CSRF-TOKEN'] = CSRF_TOKEN;
    return fetch(url, {
      method: 'POST',
      headers: headers,
      body: JSON.stringify({
        channels: Array.isArray(channelsToSend) ? channelsToSend : [channelsToSend],
        event: eventName,
        data: data || {}
      })
    }).then(function (r) { return r.json(); });
  }

  function subscribe(channelName) {
    ensureChannel(channelName);
    return new Channel(channelName);
  }

  if (typeof global.BroadcastChannel !== 'undefined') {
    var bc = new BroadcastChannel('web-push-alert');
    bc.onmessage = function (e) {
      if (e.data && e.data.type === 'push-received') onPushReceived(e.data);
    };
  }
  if (typeof global.addEventListener !== 'undefined') {
    global.addEventListener('message', function (e) {
      if (e.data && e.data.type === 'push-received') onPushReceived(e.data);
    });
  }

  global.NotifMoo = {
    subscribe: subscribe,
    requestSubscription: requestSubscription,
    trigger: trigger,
    get channels() { return channelList.slice(); }
  };
})(typeof window !== 'undefined' ? window : this);
