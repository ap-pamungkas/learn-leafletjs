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

<script>
    // Initialize the map centered at Indonesia
document.addEventListener('DOMContentLoaded', function() {
  // Add Leaflet CSS
  const leafletCSS = document.createElement('link');
  leafletCSS.rel = 'stylesheet';
  leafletCSS.href = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css';
  document.head.appendChild(leafletCSS);

  // Add Chart.js
  const chartJS = document.createElement('script');
  chartJS.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js';
  document.head.appendChild(chartJS);

  // Add Leaflet JS
  const leafletJS = document.createElement('script');
  leafletJS.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js';
  leafletJS.onload = initializeApp;
  document.head.appendChild(leafletJS);

  // Add custom styles
  const styles = document.createElement('style');
  styles.textContent = `
    body {
      margin: 0;
      padding: 0;
      font-family: Arial, sans-serif;
    }
    #map {
      width: 100%;
      height: 70vh;
    }
    .info-panel {
      padding: 10px;
      background-color: #f8f9fa;
      border-bottom: 1px solid #ddd;
    }
    .mode-info {
      font-weight: bold;
      margin-bottom: 5px;
    }
    .point-count, .info {
      margin-bottom: 5px;
    }
    .button {
      padding: 8px 12px;
      margin-right: 8px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-weight: bold;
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
    .print-header {
      display: none;
      font-size: 24px;
      font-weight: bold;
      text-align: center;
      margin: 20px 0;
    }
    @media print {
      .print-header {
        display: block;
      }
      .info-panel button {
        display: none;
      }
    }
  `;
  document.head.appendChild(styles);

  // Create chart container
  const chartContainer = document.createElement('div');
  chartContainer.className = 'chart-container';
  chartContainer.style.display = 'none';
  chartContainer.id = 'chart-container';
  chartContainer.innerHTML = '<canvas id="measurementChart"></canvas>';
  document.body.appendChild(chartContainer);
});

function initializeApp() {
  // Create the map centered on Indonesia
  const map = L.map('map').setView([-2.5, 118], 5);

  // Add OpenStreetMap tiles
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
  }).addTo(map);

  // Initialize measurement variables
  let points = [];
  let markers = [];
  let polyline = null;
  let polygon = null;
  let distances = [];
  let totalDistance = 0;
  let area = 0;
  let isPolygonClosed = false;

  // DOM elements
  const modeInfo = document.getElementById('mode-info');
  const pointCount = document.getElementById('point-count');
  const distanceInfo = document.getElementById('distance-info');
  const areaInfo = document.getElementById('area-info');
  const finishButton = document.getElementById('finish-button');
  const resetButton = document.getElementById('reset-button');
  const chartButton = document.getElementById('chart-button');
  const printButton = document.getElementById('print-button');
  const chartContainer = document.getElementById('chart-container');

  // Add click event to the map
  map.on('click', function(e) {
    if (isPolygonClosed) return;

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
  });

  // Chart button
  chartButton.addEventListener('click', function() {
    if (points.length < 2) {
      alert('Minimal 2 titik dibutuhkan untuk menampilkan chart!');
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
}
</script>

</body>
</html>
