(function () {
  const defaultCenter = [41.3275, 19.8187];
  const i18n = window.pronatI18n || {
    mapUnavailable: 'Harta nuk u ngarkua. Kontrolloni lidhjen me internetin.',
    mapLink: 'Shiko pronën',
    locationSelected: 'Lokacioni u zgjodh: ',
    locale: 'sq-AL'
  };

  function readJson(id) {
    const element = document.getElementById(id);
    if (!element) return null;
    try {
      return JSON.parse(element.textContent);
    } catch (error) {
      console.error(`Invalid map data in ${id}`, error);
      return null;
    }
  }

  function createMap(element, center, zoom) {
    const map = L.map(element, { scrollWheelZoom: false }).setView(center, zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    return map;
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function (character) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
      }[character];
    });
  }

  if (typeof L === 'undefined') {
    document.querySelectorAll('.property-map').forEach(function (element) {
      element.textContent = i18n.mapUnavailable;
      element.classList.add('map-unavailable');
    });
    return;
  }

  const propertiesElement = document.getElementById('properties-map');
  if (propertiesElement) {
    const properties = readJson('properties-map-data') || [];
    const first = properties[0];
    const center = first ? [first.latitude, first.longitude] : defaultCenter;
    const map = createMap(propertiesElement, center, first ? 12 : 7);
    const bounds = [];

    properties.forEach(function (property) {
      const position = [Number(property.latitude), Number(property.longitude)];
      const label = property.offer_label
        ? `<span class="badge ${escapeHtml(property.offer_label_class)}">${escapeHtml(property.offer_label)}</span>`
        : '';
      const popup = `<div class="map-popup"><strong>${escapeHtml(property.title)}</strong>` +
        `${label}` +
        `<span>${escapeHtml(property.address)}, ${escapeHtml(property.city)}</span><b>€ ${Number(property.price).toLocaleString(i18n.locale)}</b>` +
        `<a href="/property.php?id=${Number(property.id)}">${escapeHtml(i18n.mapLink)}</a></div>`;
      L.marker(position).addTo(map).bindPopup(popup);
      bounds.push(position);
    });

    if (bounds.length > 1) map.fitBounds(bounds, { padding: [28, 28], maxZoom: 13 });
    setTimeout(function () { map.invalidateSize(); }, 100);
  }

  const detailElement = document.getElementById('property-detail-map');
  if (detailElement) {
    const property = readJson('property-detail-map-data');
    if (property) {
      const position = [Number(property.latitude), Number(property.longitude)];
      const map = createMap(detailElement, position, 15);
      L.marker(position).addTo(map).bindPopup(
        `<div class="map-popup"><strong>${escapeHtml(property.title)}</strong>` +
        `<span>${escapeHtml(property.address)}, ${escapeHtml(property.city)}</span></div>`
      ).openPopup();
      setTimeout(function () { map.invalidateSize(); }, 100);
    }
  }

  const pickerElement = document.getElementById('property-location-map');
  if (pickerElement) {
    const latitudeInput = document.getElementById('property-latitude');
    const longitudeInput = document.getElementById('property-longitude');
    const hint = document.getElementById('location-map-hint');
    const hasCoordinates = latitudeInput.value !== '' && longitudeInput.value !== '';
    const initialPosition = hasCoordinates
      ? [Number(latitudeInput.value), Number(longitudeInput.value)]
      : defaultCenter;
    const map = createMap(pickerElement, initialPosition, hasCoordinates ? 15 : 7);
    let marker = null;

    function setLocation(position, moveMap) {
      const lat = position.lat;
      const lng = position.lng;
      latitudeInput.value = lat.toFixed(7);
      longitudeInput.value = lng.toFixed(7);
      hint.textContent = `${i18n.locationSelected}${lat.toFixed(5)}, ${lng.toFixed(5)}`;
      if (!marker) {
        marker = L.marker(position, { draggable: true }).addTo(map);
        marker.on('dragend', function (event) {
          setLocation(event.target.getLatLng(), false);
        });
      } else {
        marker.setLatLng(position);
      }
      if (moveMap) map.panTo(position);
    }

    if (hasCoordinates) {
      setLocation({ lat: initialPosition[0], lng: initialPosition[1] }, false);
    }

    map.on('click', function (event) {
      setLocation(event.latlng, false);
    });

    [latitudeInput, longitudeInput].forEach(function (input) {
      input.addEventListener('change', function () {
        const latitude = Number(latitudeInput.value);
        const longitude = Number(longitudeInput.value);
        if (latitudeInput.value !== '' && longitudeInput.value !== '' &&
            Number.isFinite(latitude) && Number.isFinite(longitude) &&
            latitude >= -90 && latitude <= 90 && longitude >= -180 && longitude <= 180) {
          setLocation({ lat: latitude, lng: longitude }, true);
        }
      });
    });

    setTimeout(function () { map.invalidateSize(); }, 100);
  }
})();
