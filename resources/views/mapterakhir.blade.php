<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Peta Pengukuran</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        #map {
            height: 500px;
            width: 100%;
        }
        .info-panel {
            margin-top: 10px;
            padding: 10px;
            background-color: #eee;
            border: 1px solid #ccc;
        }
        .button {
            margin-right: 5px;
            padding: 5px 10px;
            cursor: pointer;
        }
        .print-header {
            font-weight: bold;
            font-size: 18px;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<div id="map"></div>

<div class="print-header">
    Laporan Pengukuran Jarak dan Luas Area
</div>

<div class="info-panel">
    <div class="mode-info" id="mode-info">Mode: Pengukuran</div>
    <div class="point-count" id="point-count">Titik: 0</div>
    <div class="info" id="distance-info">Jarak: -</div>
    <div class="info" id="area-info">Luas: -</div>
    <div>
        <button class="button finish-button" id="finish-button">Selesai Polygon</button>
        <button class="button reset-button" id="reset-button">Reset</button>
        <button class="button chart-button" id="chart-button">Tampilkan Chart</button>
        <button class="button print-button" id="print-button">Print</button>
        <a href="{{ url('map5') }}" class="button print-button" id="print-button">choropleth</a>
    </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<!-- Turf.js untuk perhitungan jarak dan luas -->
<script src="https://unpkg.com/@turf/turf@6.5.0/turf.min.js"></script>
<script src="{{ url('resources\js\us-states.js') }}"></script>
<script src="{{ secure_url('resources/js/us-states.js') }}"></script>
<script>
    // Inisialisasi aplikasi ketika DOM telah dimuat
document.addEventListener('DOMContentLoaded', function() {
  // Inisialisasi peta
  const map = L.map('map').setView([-2.5, 118], 5); // Koordinat tengah Indonesia

  // Tambahkan OpenStreetMap tiles
  const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);

  // ===== BAGIAN CHOROPLETH =====

  // Control yang menampilkan informasi provinsi saat hover
  const info = L.control();

  info.onAdd = function (map) {
    this._div = L.DomUtil.create('div', 'info');
    this.update();
    return this._div;
  };

  info.update = function (props) {
    const contents = props ? `<b>${props.name}</b><br />Luas: ${props.area.toLocaleString()} km<sup>2</sup>` : 'Arahkan kursor ke provinsi';
    this._div.innerHTML = `<h4>Luas Wilayah Provinsi Indonesia</h4>${contents}`;
  };

  info.addTo(map);

  // Menentukan warna berdasarkan luas wilayah
  function getColor(d) {
    return d > 100000 ? '#800026' :
           d > 50000  ? '#BD0026' :
           d > 30000  ? '#E31A1C' :
           d > 20000  ? '#FC4E2A' :
           d > 10000  ? '#FD8D3C' :
           d > 5000   ? '#FEB24C' :
           d > 1000   ? '#FED976' : '#FFEDA0';
  }

  function style(feature) {
    return {
      weight: 2,
      opacity: 1,
      color: 'white',
      dashArray: '3',
      fillOpacity: 0.7,
      fillColor: getColor(feature.properties.area || 0) // Menggunakan area dari properties
    };
  }

  function highlightFeature(e) {
    const layer = e.target;

    layer.setStyle({
      weight: 5,
      color: '#666',
      dashArray: '',
      fillOpacity: 0.7
    });

    layer.bringToFront();

    info.update(layer.feature.properties);
  }

  let geojson; // Deklarasi di tingkat yang lebih tinggi agar dapat diakses oleh semua fungsi

  function resetHighlight(e) {
    geojson.resetStyle(e.target);
    info.update();
  }

  function zoomToFeature(e) {
    map.fitBounds(e.target.getBounds());
  }

  function onEachFeature(feature, layer) {
    layer.on({
      mouseover: highlightFeature,
      mouseout: resetHighlight,
      click: zoomToFeature
    });
  }

  // Menambahkan legenda
  const legend = L.control({position: 'bottomright'});

  legend.onAdd = function (map) {
    const div = L.DomUtil.create('div', 'info legend');
    const grades = [0, 1000, 5000, 10000, 20000, 30000, 50000, 100000];
    const labels = [];
    let from, to;

    for (let i = 0; i < grades.length; i++) {
      from = grades[i];
      to = grades[i + 1];

      labels.push(
        '<i style="background:' + getColor(from + 1) + '"></i> ' +
        from.toLocaleString() + (to ? '&ndash;' + to.toLocaleString() : '+') + ' km<sup>2</sup>');
    }

    div.innerHTML = labels.join('<br>');
    return div;
  };

  legend.addTo(map);

  // Fungsi untuk menghitung luas wilayah dari koordinat GeoJSON
  function calculatePolygonAreaFromCoords(coordinates, type) {
    // Implementasi sederhana - dalam implementasi nyata
    // Anda perlu menggunakan library geometri seperti Turf.js
    // Untuk contoh ini, kita akan menggunakan nilai acak
    return Math.floor(Math.random() * 100000) + 1000;
  }

  // Cek apakah statesData telah dimuat
  if (typeof statesData !== 'undefined') {
    // Tambahkan properti area jika belum ada
    statesData.features.forEach(function(feature) {
      if (!feature.properties.area) {
        // Jika tidak ada properti area, kita hitung berdasarkan geometri
        // atau gunakan nilai contoh
        feature.properties.area = calculatePolygonAreaFromCoords(
          feature.geometry.coordinates,
          feature.geometry.type
        );
      }
    });

    // Tambahkan data ke peta
    geojson = L.geoJson(statesData, {
      style: style,
      onEachFeature: onEachFeature
    }).addTo(map);
  } else {
    console.warn('Data GeoJSON tidak ditemukan. Menggunakan data sampel.');

    // Contoh data GeoJSON dengan properti area yang ditambahkan secara manual
    const sampleGeoJSON = {
      "type": "FeatureCollection",
      "features": [
        {
          "type": "Feature",
          "geometry": {
            "type": "MultiPolygon",
            "coordinates": [[[[99.171669, -1.502501], [99.11528, -1.44222], [99.171112, -1.470561]]]]
          },
          "properties": {
            "name": "Sumatera Barat",
            "state": "Sumatera Barat",
            "country": "Indonesia",
            "area": 42297 // Luas dalam km²
          }
        }
        // Tambahkan provinsi lain sesuai kebutuhan
      ]
    };

    // Gunakan data sampel jika data asli tidak ada
    geojson = L.geoJson(sampleGeoJSON, {
      style: style,
      onEachFeature: onEachFeature
    }).addTo(map);
  }

  // ===== BAGIAN ALAT PENGUKURAN =====

  // Initialize measurement variables
  let points = [];
  let markers = [];
  let polyline = null;
  let polygon = null;
  let distances = [];
  let totalDistance = 0;
  let area = 0;
  let isPolygonClosed = false;
  let isMeasurementMode = false;

  // Control kustom untuk tombol ukur
  const measureControl = L.control({position: 'topleft'});
  measureControl.onAdd = function(map) {
    const div = L.DomUtil.create('div', 'measure-control');
    div.innerHTML = `
      <button id="measure-toggle" class="measure-button" title="Aktifkan Mode Pengukuran">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
          <path d="M8 0a1 1 0 0 1 1 1v6h6a1 1 0 1 1 0 2H9v6a1 1 0 1 1-2 0V9H1a1 1 0 0 1 0-2h6V1a1 1 0 0 1 1-1z"/>
        </svg>
      </button>
    `;
    return div;
  };
  measureControl.addTo(map);

  // Tambahkan panel kontrol ukur (awalnya tersembunyi)
  const measurePanel = L.control({position: 'topright'});
  measurePanel.onAdd = function(map) {
    const div = L.DomUtil.create('div', 'info-panel');
    div.style.display = 'none';
    div.id = 'measure-panel';
    div.innerHTML = `
      <div class="mode-info" id="mode-info">Mode: Pengukuran</div>
      <div class="point-count" id="point-count">Titik: 0</div>
      <div class="info" id="distance-info">Jarak: -</div>
      <div class="info" id="area-info">Luas: -</div>
      <button id="finish-button" class="button finish-button">Selesai</button>
      <button id="reset-button" class="button reset-button">Reset</button>
      <button id="chart-button" class="button chart-button">Grafik</button>
      <button id="print-button" class="button print-button">Print</button>
    `;
    return div;
  };
  measurePanel.addTo(map);

  // Tambahkan chart container
  const chartContainer = document.createElement('div');
  chartContainer.className = 'chart-container';
  chartContainer.style.display = 'none';
  chartContainer.id = 'chart-container';
  chartContainer.innerHTML = '<canvas id="measurementChart"></canvas>';
  document.body.appendChild(chartContainer);

  // DOM elements
  const measureToggle = document.getElementById('measure-toggle');
  const measurePanelElement = document.getElementById('measure-panel');
  const modeInfo = document.getElementById('mode-info');
  const pointCount = document.getElementById('point-count');
  const distanceInfo = document.getElementById('distance-info');
  const areaInfo = document.getElementById('area-info');
  const finishButton = document.getElementById('finish-button');
  const resetButton = document.getElementById('reset-button');
  const chartButton = document.getElementById('chart-button');
  const printButton = document.getElementById('print-button');

  // Toggle measurement mode
  measureToggle.addEventListener('click', function() {
    isMeasurementMode = !isMeasurementMode;

    if (isMeasurementMode) {
      measurePanelElement.style.display = 'block';
      measureToggle.classList.add('active');
      measureToggle.title = 'Nonaktifkan Mode Pengukuran';

      // Tambahkan kelas CSS yang menunjukkan mode aktif
      measureToggle.style.backgroundColor = '#4CAF50';
      measureToggle.style.color = 'white';
    } else {
      measurePanelElement.style.display = 'none';
      measureToggle.classList.remove('active');
      measureToggle.title = 'Aktifkan Mode Pengukuran';

      // Kembalikan tampilan tombol
      measureToggle.style.backgroundColor = '';
      measureToggle.style.color = '';

      // Reset pengukuran jika ada
      resetMeasurement();
    }
  });

  // Add click event to the map for measurements
  map.on('click', function(e) {
    if (!isMeasurementMode || isPolygonClosed) return;

    // Add the new point
    points.push(e.latlng);
    const marker = L.marker(e.latlng).addTo(map);
    markers.push(marker);

    // Update point count
    pointCount.textContent = `Titik: ${points.length}`;

    // Calculate and show distance if we have at least 2 points
    if (points.length >= 2) {
      // Remove previous polyline
      if (polyline) {
        map.removeLayer(polyline);
      }

      // Create new polyline
      polyline = L.polyline(points, {color: 'blue'}).addTo(map);

      // Calculate distances between points
      calculateDistances();

      // Update distance display
      updateDistanceDisplay();
    }
  });

  // Function to calculate distances between points
  function calculateDistances() {
    distances = [];
    totalDistance = 0;

    for (let i = 1; i < points.length; i++) {
      const prevPoint = points[i-1];
      const currentPoint = points[i];
      const distance = prevPoint.distanceTo(currentPoint);
      distances.push(distance);
      totalDistance += distance;
    }

    // If polygon is closed, add distance from last point to first point
    if (isPolygonClosed && points.length > 2) {
      const lastPoint = points[points.length - 1];
      const firstPoint = points[0];
      const closingDistance = lastPoint.distanceTo(firstPoint);
      distances.push(closingDistance);
      totalDistance += closingDistance;
    }
  }

  // Function to update distance display
  function updateDistanceDisplay() {
    // Convert to kilometers if > 1000 meters
    if (totalDistance > 1000) {
      distanceInfo.textContent = `Jarak: ${(totalDistance / 1000).toFixed(2)} km`;
    } else {
      distanceInfo.textContent = `Jarak: ${totalDistance.toFixed(2)} m`;
    }
  }

  // Function to calculate area
  function calculateArea() {
    if (points.length < 3) {
      areaInfo.textContent = "Luas: Minimal 3 titik dibutuhkan";
      return;
    }

    area = calculatePolygonArea(points);

    // Convert to appropriate units and update display
    updateAreaDisplay();
  }

  // Function to update area display with appropriate units
  function updateAreaDisplay() {
    if (area >= 1000000) {
      areaInfo.textContent = `Luas: ${(area / 1000000).toFixed(2)} km²`;
    } else if (area >= 10000) {
      areaInfo.textContent = `Luas: ${(area / 10000).toFixed(2)} hektar`;
    } else {
      areaInfo.textContent = `Luas: ${area.toFixed(2)} m²`;
    }
  }

  // Function to calculate polygon area using the Shoelace formula
  function calculatePolygonArea(points) {
    let area = 0;
    const R = 6371000; // Earth radius in meters

    if (points.length < 3) {
      return 0;
    }

    // Convert lat/lng to radians
    const pointsRadians = points.map(p => ({
      lat: p.lat * Math.PI / 180,
      lng: p.lng * Math.PI / 180
    }));

    // Close the polygon by adding the first point again
    pointsRadians.push(pointsRadians[0]);

    // Calculate area using spherical formula
    let sum = 0;
    for (let i = 0; i < pointsRadians.length - 1; i++) {
      sum += (pointsRadians[i+1].lng - pointsRadians[i].lng) *
             (2 + Math.sin(pointsRadians[i].lat) + Math.sin(pointsRadians[i+1].lat));
    }

    area = Math.abs(sum * R * R / 2);
    return area;
  }

  // Finish polygon button
  finishButton.addEventListener('click', function() {
    if (points.length < 3) {
      alert('Minimal 3 titik dibutuhkan untuk membuat polygon!');
      return;
    }

    if (isPolygonClosed) return;

    isPolygonClosed = true;
    modeInfo.textContent = 'Mode: Polygon Selesai';

    // Create polygon
    if (polyline) {
      map.removeLayer(polyline);
    }

    polygon = L.polygon(points, {color: 'green'}).addTo(map);

    // Calculate final distance (including from last point to first point)
    calculateDistances();
    updateDistanceDisplay();

    // Calculate area
    calculateArea();

    // Fit map to polygon bounds
    map.fitBounds(polygon.getBounds());
  });

  // Reset button
  resetButton.addEventListener('click', function() {
    resetMeasurement();
  });

  // Function to reset measurement
  function resetMeasurement() {
    // Clear all markers
    markers.forEach(marker => map.removeLayer(marker));

    // Clear polyline and polygon
    if (polyline) map.removeLayer(polyline);
    if (polygon) map.removeLayer(polygon);

    // Reset variables
    points = [];
    markers = [];
    polyline = null;
    polygon = null;
    distances = [];
    totalDistance = 0;
    area = 0;
    isPolygonClosed = false;

    // Reset information displays
    modeInfo.textContent = 'Mode: Pengukuran';
    pointCount.textContent = 'Titik: 0';
    distanceInfo.textContent = 'Jarak: -';
    areaInfo.textContent = 'Luas: -';

    // Hide chart if visible
    chartContainer.style.display = 'none';
  }

  // Chart button
  chartButton.addEventListener('click', function() {
    if (points.length < 2) {
      alert('Minimal 2 titik dibutuhkan untuk menampilkan grafik!');
      return;
    }

    createChart();
    chartContainer.style.display = 'block';

    // Scroll to chart
    chartContainer.scrollIntoView({ behavior: 'smooth' });
  });

  // Function to create chart
  function createChart() {
    const ctx = document.getElementById('measurementChart').getContext('2d');

    // Prepare labels for chart (Point 1 to Point 2, etc.)
    const labels = [];
    for (let i = 0; i < distances.length; i++) {
      if (i < points.length - 1) {
        labels.push(`Titik ${i+1} ke Titik ${i+2}`);
      } else {
        labels.push(`Titik ${points.length} ke Titik 1`);
      }
    }

    // Convert distances to km for better display
    const distancesKm = distances.map(d => d / 1000);

    // Create the chart
    if (window.myChart) {
      window.myChart.destroy();
    }

    window.myChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Jarak (km)',
          data: distancesKm,
          backgroundColor: 'rgba(54, 162, 235, 0.5)',
          borderColor: 'rgba(54, 162, 235, 1)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        plugins: {
          title: {
            display: true,
            text: 'Pengukuran Jarak Antar Titik',
            font: {
              size: 18
            }
          },
          legend: {
            position: 'top',
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            title: {
              display: true,
              text: 'Jarak (km)'
            }
          },
          x: {
            title: {
              display: true,
              text: 'Segmen'
            }
          }
        }
      }
    });
  }

  // Print button
  printButton.addEventListener('click', function() {
    // Create a summary of measurements
    const summary = document.createElement('div');
    summary.style.padding = '20px';
    summary.style.marginTop = '20px';
    summary.innerHTML = `
      <h2>Ringkasan Pengukuran</h2>
      <p>Jumlah Titik: ${points.length}</p>
      <p>${distanceInfo.textContent}</p>
      <p>${areaInfo.textContent}</p>
    `;

    document.body.appendChild(summary);

    // Print the page
    window.print();

    // Remove the summary after printing
    document.body.removeChild(summary);
  });

  // Tambahkan CSS untuk alat pengukuran
  const style = document.createElement('style');
  style.textContent = `
    .measure-control {
      background: white;
      padding: 5px;
      border-radius: 4px;
      box-shadow: 0 1px 5px rgba(0,0,0,0.4);
    }
    .measure-button {
      width: 30px;
      height: 30px;
      background: white;
      border: 1px solid #ccc;
      border-radius: 2px;
      cursor: pointer;
    }
    .measure-button:hover {
      background: #f4f4f4;
    }
    .measure-button.active {
      background: #4CAF50;
      color: white;
    }
    .info-panel {
      padding: 10px;
      background-color: #f8f9fa;
      border-radius: 4px;
      box-shadow: 0 1px 5px rgba(0,0,0,0.4);
      margin-bottom: 10px;
    }
    .mode-info {
      font-weight: bold;
      margin-bottom: 5px;
    }
    .point-count, .info {
      margin-bottom: 5px;
    }
    .button {
      padding: 5px 10px;
      margin-right: 5px;
      margin-top: 5px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-weight: bold;
      font-size: 12px;
    }
    .finish-button {
      background-color: #4CAF50;
      color: white;
    }
    .reset-button {
      background-color: #f44336;
      color: white;
    }
    .chart-button {
      background-color: #2196F3;
      color: white;
    }
    .print-button {
      background-color: #607D8B;
      color: white;
    }
    .chart-container {
      width: 80%;
      max-width: 800px;
      margin: 20px auto;
      padding: 20px;
      background-color: white;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    @media print {
      .measure-control, .info-panel button, .leaflet-control {
        display: none !important;
      }
    }
  `;
  document.head.appendChild(style);
});
</script>
</body>
</html>
