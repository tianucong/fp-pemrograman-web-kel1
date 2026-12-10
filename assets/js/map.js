// Peta FoodieHub (Leaflet + OpenStreetMap).
//   FoodieMap.view(el)   -> tampilkan satu titik (halaman detail restoran)
//   FoodieMap.picker(el) -> pilih titik di form tambah/edit restoran
// Butuh Leaflet (variabel global L) dimuat lebih dulu.
(function () {
  'use strict';

  var DEFAULT_CENTER = [-2.5, 118]; // tengah Indonesia
  var DEFAULT_ZOOM = 5;

  function createMap(el, center, zoom) {
    var map = L.map(el).setView(center, zoom);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; kontributor <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    return map;
  }

  function toNumber(v) {
    var n = parseFloat(v);
    return isFinite(n) ? n : null;
  }

  function round7(n) {
    return Math.round(n * 1e7) / 1e7;
  }

  window.FoodieMap = {
    // Halaman detail: satu penanda + popup nama restoran
    view: function (el) {
      if (!el || typeof L === 'undefined') return;
      var lat = toNumber(el.dataset.lat);
      var lng = toNumber(el.dataset.lng);
      if (lat === null || lng === null) return;

      var map = createMap(el, [lat, lng], 16);
      var marker = L.marker([lat, lng]).addTo(map);

      // textContent (bukan innerHTML) supaya nama restoran tidak bisa menyisipkan HTML/JS
      var box = document.createElement('div');
      box.textContent = el.dataset.name || '';
      marker.bindPopup(box);
    },

    // Form restoran: klik peta / geser penanda / cari dari alamat
    picker: function (el) {
      if (!el || typeof L === 'undefined') return;

      var latInput = document.getElementById('latitude');
      var lngInput = document.getElementById('longitude');
      var status = document.getElementById('map-status');
      var addrInput = document.getElementById('address');
      var btnGeocode = document.getElementById('btn-geocode');
      var btnClear = document.getElementById('btn-clear-coords');

      var lat = toNumber(el.dataset.lat);
      var lng = toNumber(el.dataset.lng);
      var hasPoint = lat !== null && lng !== null;

      var map = createMap(el, hasPoint ? [lat, lng] : DEFAULT_CENTER, hasPoint ? 16 : DEFAULT_ZOOM);
      var marker = null;

      function setPoint(la, ln, zoom) {
        la = round7(la);
        ln = round7(ln);
        if (!marker) {
          marker = L.marker([la, ln], { draggable: true }).addTo(map);
          marker.on('dragend', function () {
            var p = marker.getLatLng().wrap();
            setPoint(p.lat, p.lng);
          });
        } else {
          marker.setLatLng([la, ln]);
        }
        latInput.value = la;
        lngInput.value = ln;
        status.textContent = 'Lokasi dipilih: ' + la.toFixed(6) + ', ' + ln.toFixed(6);
        if (zoom) map.setView([la, ln], zoom);
      }

      if (hasPoint) setPoint(lat, lng);

      map.on('click', function (e) {
        var p = e.latlng.wrap(); // jaga longitude tetap -180..180
        setPoint(p.lat, p.lng);
      });

      btnClear.addEventListener('click', function () {
        if (marker) {
          map.removeLayer(marker);
          marker = null;
        }
        latInput.value = '';
        lngInput.value = '';
        status.textContent = 'Titik dihapus. Kalau dikosongkan, lokasi dicari otomatis dari alamat.';
      });

      btnGeocode.addEventListener('click', function () {
        var q = addrInput ? addrInput.value.trim() : '';
        if (q.length < 3) {
          status.textContent = 'Isi alamat dulu (minimal 3 karakter).';
          return;
        }
        btnGeocode.disabled = true;
        status.textContent = 'Mencari alamat...';

        fetch(el.dataset.geocodeUrl + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
          .then(function (res) {
            return res.json().then(
              function (data) { return { ok: res.ok, data: data }; },
              function () { return { ok: false, data: { error: 'Respons server tidak valid.' } }; }
            );
          })
          .then(function (r) {
            if (r.ok && r.data.lat != null && r.data.lng != null) {
              setPoint(r.data.lat, r.data.lng, 17);
              status.textContent = 'Ditemukan: ' + (r.data.label || q) + ' (geser penanda kalau kurang pas).';
            } else {
              status.textContent = r.data.error || 'Alamat tidak ditemukan.';
            }
          })
          .catch(function () {
            status.textContent = 'Gagal menghubungi server.';
          })
          .then(function () {
            btnGeocode.disabled = false;
          });
      });
    }
  };
})();
