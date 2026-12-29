/**
 * Store Locator Pro: configuración del módulo (mapa, horario y coordenadas).
 */
(function () {
  'use strict';

  function post(url, data) {
    var body = new FormData();
    Object.keys(data).forEach(function (key) {
      body.append(key, data[key]);
    });
    return fetch(url, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (response) {
      return response.json();
    });
  }

  function field(name) {
    return document.querySelector('[name="' + name + '"]');
  }

  /* --- Mapa del formulario --- */

  function startMap() {
    var box = document.getElementById('slp-admin-map-box');
    if (!box) {
      return;
    }
    var latitude = field('latitude');
    var longitude = field('longitude');
    var status = document.getElementById('slp-locate-status');
    var button = document.getElementById('slp-locate');
    var map = null;
    var marker = null;

    function place(lat, lng, zoom) {
      if (!map) {
        return;
      }
      if (!marker) {
        marker = L.marker([lat, lng], {
          draggable: true,
          icon: L.divIcon({ className: 'slp-admin-marker', html: '<i class="icon-map-marker"></i>', iconSize: [30, 40], iconAnchor: [15, 38] })
        }).addTo(map);
        marker.on('dragend', function () {
          var point = marker.getLatLng();
          write(point.lat, point.lng);
        });
      }
      marker.setLatLng([lat, lng]);
      if (zoom) {
        map.setView([lat, lng], zoom);
      }
    }

    function write(lat, lng) {
      latitude.value = Number(lat).toFixed(8);
      longitude.value = Number(lng).toFixed(8);
    }

    if (typeof L !== 'undefined') {
      map = L.map('slp-admin-map').setView([box.dataset.lat, box.dataset.lng], box.dataset.zoom);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
      map.on('click', function (event) {
        write(event.latlng.lat, event.latlng.lng);
        place(event.latlng.lat, event.latlng.lng);
      });
      if (parseFloat(latitude.value) || parseFloat(longitude.value)) {
        place(parseFloat(latitude.value), parseFloat(longitude.value), 16);
      }
      setTimeout(function () {
        map.invalidateSize();
      }, 300);
    } else {
      status.textContent = 'El mapa no se ha cargado; puedes escribir las coordenadas a mano.';
    }

    button.addEventListener('click', function () {
      var country = field('id_country');
      var parts = [
        field('address').value,
        (field('postcode').value + ' ' + field('city').value).trim(),
        field('state').value,
        country.options[country.selectedIndex] ? country.options[country.selectedIndex].text : ''
      ].filter(function (part) {
        return part.trim() !== '';
      });
      button.disabled = true;
      status.textContent = 'Buscando…';
      post(box.dataset.url, { slp_address: parts.join(', ') }).then(function (answer) {
        if (answer.ok) {
          write(answer.lat, answer.lng);
          place(answer.lat, answer.lng, 16);
          status.textContent = 'Encontrada. Comprueba que la marca está en su sitio.';
        } else {
          status.textContent = answer.error;
        }
      }).catch(function () {
        status.textContent = 'La tienda no ha respondido bien. Recarga la página por si ha caducado la sesión.';
      }).then(function () {
        button.disabled = false;
      });
    });
  }

  /* --- Horario --- */

  function startSchedule() {
    var button = document.getElementById('slp-copy-days');
    if (!button) {
      return;
    }
    button.addEventListener('click', function () {
      for (var day = 2; day <= 5; day++) {
        for (var i = 0; i < 2; i++) {
          ['o', 'c'].forEach(function (key) {
            field('slp_schedule[' + day + '][' + i + '][' + key + ']').value = field('slp_schedule[1][' + i + '][' + key + ']').value;
          });
        }
      }
    });
  }

  /* --- Listado --- */

  function startList() {
    Array.prototype.forEach.call(document.querySelectorAll('.slp-delete'), function (form) {
      form.addEventListener('submit', function (event) {
        if (!window.confirm('¿Borrar la tienda «' + form.dataset.name + '»? No se puede deshacer.')) {
          event.preventDefault();
        }
      });
    });

    var button = document.getElementById('slp-geocode-all');
    var log = document.getElementById('slp-geocode-log');
    if (!button) {
      return;
    }
    button.addEventListener('click', function () {
      var total = parseInt(button.dataset.total, 10);
      var checked = 0;
      var found = 0;
      var progress = document.createElement('p');
      log.textContent = '';
      log.appendChild(progress);
      button.disabled = true;

      function next(after) {
        progress.textContent = 'Buscando… ' + checked + ' de ' + total + ' (' + found + ' encontradas). No cierres esta página.';
        post(button.dataset.url, { slp_after: after }).then(function (answer) {
          if (answer.done) {
            progress.textContent = 'Terminado: ' + found + ' de ' + checked + ' tiendas ubicadas. ' + (found ? 'Recarga la página para ver el listado al día.' : '');
            return;
          }
          checked++;
          if (answer.ok) {
            found++;
          } else {
            var line = document.createElement('p');
            line.textContent = answer.name + ': ' + answer.error;
            log.appendChild(line);
          }
          // OpenStreetMap admite como mucho una consulta por segundo
          setTimeout(function () {
            next(answer.id);
          }, 1200);
        }).catch(function () {
          progress.textContent = 'Se ha parado en ' + checked + ' de ' + total + ' porque la tienda no ha respondido bien. Recarga la página y sigue: lo encontrado ya está guardado.';
          button.disabled = false;
        });
      }
      next(0);
    });
  }

  function start() {
    startMap();
    startSchedule();
    startList();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
