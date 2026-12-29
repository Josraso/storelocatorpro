/**
 * Store Locator Pro: página del localizador y ficha de tienda.
 * Las tarjetas las pinta siempre el servidor; aquí solo se piden y se colocan en el mapa.
 */
(function () {
  'use strict';

  function start() {
    var root = document.getElementById('slp');
    var config = window.slpConfig;
    if (!root || !config) {
      return;
    }

    var texts = config.texts;
    var form = document.getElementById('slp-form');
    var results = document.getElementById('slp-results');
    var message = document.getElementById('slp-message');
    var mapBox = document.getElementById('slp-map');
    var near = document.getElementById('slp-near');
    var geoButton = document.getElementById('slp-geo');
    var radius = document.getElementById('slp-radius');
    var map = null;
    var layer = null;
    var markers = {};
    var here = null;
    var request = 0;

    function showMessage(text) {
      if (message) {
        message.textContent = text || '';
        message.hidden = !text;
      }
    }

    /* --- Mapa --- */

    function icon() {
      return L.divIcon({
        className: 'slp-marker',
        html: '<svg width="32" height="42" viewBox="0 0 32 42" aria-hidden="true"><path d="M16 1C7.7 1 1 7.7 1 16c0 11 15 25 15 25s15-14 15-25C31 7.7 24.3 1 16 1z" fill="currentColor" stroke="#fff" stroke-width="2"/><circle cx="16" cy="16" r="5.5" fill="#fff"/></svg>',
        iconSize: [32, 42],
        iconAnchor: [16, 41],
        popupAnchor: [0, -38]
      });
    }

    function popup(store) {
      // Con nodos de texto: el nombre de una tienda nunca se interpreta como HTML
      var box = document.createElement('div');
      var title = document.createElement('strong');
      title.textContent = store.name;
      box.appendChild(title);
      var address = document.createElement('p');
      address.textContent = store.address;
      box.appendChild(address);
      if (store.url) {
        var details = document.createElement('a');
        details.href = store.url;
        details.textContent = texts.details;
        box.appendChild(details);
        box.appendChild(document.createTextNode(' · '));
      }
      var directions = document.createElement('a');
      directions.href = 'https://www.google.com/maps/dir/?api=1&destination=' + store.lat + ',' + store.lng;
      directions.target = '_blank';
      directions.rel = 'noopener';
      directions.textContent = texts.directions;
      box.appendChild(directions);
      return box;
    }

    function paintMarkers(stores) {
      if (!map) {
        return;
      }
      layer.clearLayers();
      markers = {};
      var points = [];
      stores.forEach(function (store) {
        var point = [store.lat, store.lng];
        markers[store.id] = L.marker(point, { icon: icon(), title: store.name, alt: store.name })
          .bindPopup(popup(store))
          .addTo(layer);
        points.push(point);
      });
      if (here) {
        var me = [here.lat, here.lng];
        L.circleMarker(me, { radius: 8, color: '#fff', weight: 3, fillColor: '#1a73e8', fillOpacity: 1 })
          .bindTooltip(texts.you)
          .addTo(layer);
        points.push(me);
      }
      if (points.length) {
        map.fitBounds(points, { padding: [40, 40], maxZoom: 15 });
      } else {
        map.setView([config.lat, config.lng], config.zoom);
      }
    }

    function startMap() {
      // Si el mapa no carga, el buscador y el listado siguen funcionando
      if (!mapBox || typeof L === 'undefined') {
        if (mapBox) {
          mapBox.hidden = true;
        }
        return;
      }
      map = L.map(mapBox, { scrollWheelZoom: false }).setView([config.lat, config.lng], config.zoom);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap</a>'
      }).addTo(map);
      layer = L.layerGroup().addTo(map);
      var data = document.getElementById('slp-markers');
      paintMarkers(data ? JSON.parse(data.textContent) : []);
    }

    /* --- Búsqueda --- */

    function params(page) {
      var list = [];
      Array.prototype.forEach.call(form.elements, function (field) {
        if (!field.name || ((field.type === 'checkbox' || field.type === 'radio') && !field.checked)) {
          return;
        }
        if (field.type !== 'submit' && field.type !== 'button' && field.value !== '') {
          list.push([field.name, field.value]);
        }
      });
      if (here) {
        list.push(['lat', here.lat], ['lng', here.lng], ['radius', radius.value]);
      }
      if (page > 1) {
        list.push(['page', page]);
      }
      return list.map(function (pair) {
        return encodeURIComponent(pair[0]) + '=' + encodeURIComponent(pair[1]);
      }).join('&');
    }

    function load(page) {
      var current = ++request;
      var base = form.getAttribute('action').split('?')[0];
      showMessage('');
      results.classList.add('slp-loading');
      results.setAttribute('aria-busy', 'true');

      function finish() {
        results.classList.remove('slp-loading');
        results.removeAttribute('aria-busy');
      }

      return fetch(base + '?' + params(page) + '&slp_ajax=1', { credentials: 'same-origin' })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          if (current !== request) {
            return; // ya hay una búsqueda más nueva
          }
          if (!data.ok) {
            throw new Error('slp');
          }
          results.innerHTML = data.html;
          paintMarkers(data.markers);
          finish();
        })
        .catch(function () {
          if (current === request) {
            showMessage(texts.error);
            finish();
          }
        });
    }

    function setHere(point) {
      here = point;
      geoButton.setAttribute('aria-pressed', point ? 'true' : 'false');
    }

    function locate() {
      if (here) {
        setHere(null);
        load(1);
        return;
      }
      showMessage('');
      geoButton.disabled = true;
      navigator.geolocation.getCurrentPosition(function (position) {
        geoButton.disabled = false;
        // Buscar cerca de mí es una búsqueda nueva: el texto anterior la dejaría a medias
        document.getElementById('slp-search').value = '';
        setHere({ lat: position.coords.latitude.toFixed(6), lng: position.coords.longitude.toFixed(6) });
        load(1);
      }, function (error) {
        geoButton.disabled = false;
        showMessage(error.code === 1 ? texts.geo_denied : texts.geo_failed);
      }, { timeout: 15000, maximumAge: 300000 });
    }

    startMap();

    if (!form || !results || !window.fetch) {
      return;
    }

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (here && document.getElementById('slp-search').value.trim() !== '') {
        setHere(null);
      }
      load(1);
    });
    form.addEventListener('change', function (event) {
      if (event.target.type === 'checkbox' || (event.target === radius && here)) {
        load(1);
      }
    });
    if (near && navigator.geolocation) {
      near.hidden = false;
      geoButton.addEventListener('click', locate);
    }
    results.addEventListener('click', function (event) {
      var show = event.target.closest('[data-slp-show]');
      var page = event.target.closest('[data-slp-page]');
      if (show && map && markers[show.getAttribute('data-slp-show')]) {
        var marker = markers[show.getAttribute('data-slp-show')];
        map.setView(marker.getLatLng(), 16);
        marker.openPopup();
        mapBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      if (page) {
        event.preventDefault();
        load(parseInt(page.getAttribute('data-slp-page'), 10)).then(function () {
          results.scrollIntoView({ behavior: 'smooth' });
        });
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
