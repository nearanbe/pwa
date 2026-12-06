'use strict';
const $ = (s) => document.querySelector(s);
chrome.storage.local.get(['site', 'key', 'lang', 'auto']).then((s) => { $('#site').value = s.site || 'https://adacasa.com'; $('#key').value = s.key || ''; $('#lang').value = s.lang || 'tr'; $('#auto').checked = s.auto !== false; });
$('#save').onclick = async () => {
  let site = $('#site').value.trim().replace(/\/+$/, '');
  if (site && !/^https?:\/\//.test(site)) site = 'https://' + site;
  const origin = new URL(site).origin + '/*';
  // Site adresine erişim izni (bir kez sorulur)
  const granted = (await chrome.permissions.contains({ origins: [origin] }).catch(() => false)) || (await chrome.permissions.request({ origins: [origin] }).catch(() => false));
  if (!granted) { $('#out').textContent = 'Bu eklenti yalnızca adacasa.com ile çalışır.'; return; }
  await chrome.storage.local.set({ site, key: $('#key').value.trim(), lang: $('#lang').value, auto: $('#auto').checked });
  chrome.runtime.sendMessage({ type: 'me' }, (r) => { $('#out').textContent = r && r.ok ? '✅ Bağlandı: ' + r.data.name : '⛔ ' + ((r && r.error) || 'Bağlanılamadı'); });
};
