<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Indonesia Population Density - Interactive Choropleth Map</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Load Leaflet from CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    
    <!-- Load Chart.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    
    <!-- Load Turf.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Turf.js/6.5.0/turf.min.js"></script>

    <style>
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
            padding: 15px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #ddd;
            margin-bottom: 15px;
        }
        .tab {
            overflow: hidden;
            border: 1px solid #ccc;
            background-color: #f1f1f1;
            margin-bottom: 15px;
        }
        .tab button {
            background-color: inherit;
            float: left;
            border: none;
            outline: none;
            cursor: pointer;
            padding: 10px 16px;
            transition: 0.3s;
            font-weight: bold;
        }
        .tab button:hover {
            background-color: #ddd;
        }
        .tab button.active {
            background-color: #ccc;
        }
        .mode-info {
            font-weight: bold;
            margin-bottom: 8px;
        }
        .point-count, .info {
            margin-bottom: 8px;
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
            display: none;
        }
        .province-info {
            margin-top: 15px;
            padding: 10px;
            background-color: #f1f1f1;
            border-radius: 5px;
        }
        .print-header {
            display: none;
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
        }
        .info-control {
            padding: 8px 10px;
            font: 14px/16px Arial, Helvetica, sans-serif;
            background: white;
            background: rgba(255,255,255,0.9);
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
            border-radius: 5px;
        }
        .info-control h4 {
            margin: 0 0 5px;
            color: #777;
            font-size: 16px;
        }
        .legend {
            line-height: 18px;
            color: #555;
            background: white;
            background: rgba(255,255,255,0.9);
            padding: 10px;
            border-radius: 5px;
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
        }
        .legend i {
            width: 18px;
            height: 18px;
            float: left;
            margin-right: 8px;
            opacity: 0.7;
        }
        .legend .legend-title {
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 16px;
        }
        .coordinate-display {
            position: absolute;
            bottom: 10px;
            left: 10px;
            z-index: 1000;
            background: rgba(255,255,255,0.8);
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
        }
        @media print {
            .print-header {
                display: block;
            }
            .info-panel button, .tab {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="tab">
        <button class="tablinks active" onclick="toggleLayer('basemap')">Base Map</button>
        <button class="tablinks" onclick="toggleLayer('choropleth')">Choropleth</button>
        <button class="tablinks" onclick="toggleLayer('measurement')">Measurement</button>
    </div>

    <div id="map"></div>
    <div class="coordinate-display" id="coordinates">Coordinates: -</div>

    <div class="info-panel">
        <div class="mode-info" id="mode-info">Mode: Measurement</div>
        <div class="point-count" id="point-count">Points: 0</div>
        <div class="info" id="distance-info">Distance: -</div>
        <div class="info" id="area-info">Area: -</div>
        <div class="province-info" id="province-info">Province: -</div>
        <div>
            <button class="button finish-button" id="finish-button">Complete Polygon</button>
            <button class="button reset-button" id="reset-button">Reset</button>
            <button class="button chart-button" id="chart-button">Show Chart</button>
            <button class="button print-button" id="print-button">Print</button>
        </div>
    </div>

    <div class="print-header">
        Measurement and Province Analysis Report
    </div>

    <div class="chart-container" id="chart-container">
        <canvas id="measurementChart"></canvas>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Create the map centered on Indonesia
            const map = L.map('map').setView([-2.5, 118], 5);

            // Layer groups
            const basemapLayerGroup = L.layerGroup().addTo(map);
            const choroplethLayerGroup = L.layerGroup();
            const measurementLayerGroup = L.layerGroup().addTo(map);

            // Active layer tracking
            const activeLayers = {
                basemap: true,
                choropleth: false,
                measurement: true
            };

            // Add OpenStreetMap tiles to basemap layer
            const osmTile = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            });
            basemapLayerGroup.addLayer(osmTile);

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
            const provinceInfo = document.getElementById('province-info');
            const finishButton = document.getElementById('finish-button');
            const resetButton = document.getElementById('reset-button');
            const chartButton = document.getElementById('chart-button');
            const printButton = document.getElementById('print-button');
            const chartContainer = document.getElementById('chart-container');
            const coordinatesDisplay = document.getElementById('coordinates');

            // Sample data for Indonesia provinces
            const sampleData = {
                "type": "FeatureCollection",
                "features": [
                    {
                        "type": "Feature",
                        "properties": {
                            "name": "DKI Jakarta",
                            "value": 15900,
                            "coordinates": [[106.7, -6.1], [106.9, -6.1], [106.9, -6.3], [106.7, -6.3], [106.7, -6.1]]
                        },
                        "geometry": {
                            "type": "Polygon",
                            "coordinates": [[[106.7, -6.1], [106.9, -6.1], [106.9, -6.3], [106.7, -6.3], [106.7, -6.1]]]
                        }
                    },
                    {
                        "type": "Feature",
                        "properties": {
                            "name": "West Java",
                            "value": 1358,
                            "coordinates": [[106.4, -6.0], [108.8, -6.0], [108.8, -7.8], [106.4, -7.8], [106.4, -6.0]]
                        },
                        "geometry": {
                            "type": "Polygon",
                            "coordinates": [[[106.4, -6.0], [108.8, -6.0], [108.8, -7.8], [106.4, -7.8], [106.4, -6.0]]]
                        }
                    },
                    {
                        "type": "Feature",
                        "properties": {
                            "name": "East Java",
                            "value": 814,
                            "coordinates": [[111.0, -6.7], [114.7, -6.7], [114.7, -8.8], [111.0, -8.8], [111.0, -6.7]]
                        },
                        "geometry": {
                            "type": "Polygon",
                            "coordinates": [[[111.0, -6.7], [114.7, -6.7], [114.7, -8.8], [111.0, -8.8], [111.0, -6.7]]]
                        }
                    }
                ]
            };

            // Function to check if a point is inside a polygon
            function isPointInPolygon(point, polygonCoords) {
                const turfPoint = turf.point([point.lng, point.lat]);
                const turfPolygon = turf.polygon([polygonCoords]);
                return turf.booleanPointInPolygon(turfPoint, turfPolygon);
            }

            // Function to toggle layer visibility
            function toggleLayer(layerName) {
                activeLayers[layerName] = !activeLayers[layerName];
                
                // Update UI to show active layers
                document.querySelectorAll('.tablinks').forEach(button => {
                    if (button.innerText.toLowerCase().includes(layerName.toLowerCase())) {
                        if (activeLayers[layerName]) {
                            button.classList.add('active');
                        } else {
                            button.classList.remove('active');
                        }
                    }
                });

                // Toggle the layers on the map
                if (layerName === 'basemap') {
                    if (activeLayers.basemap) {
                        map.addLayer(basemapLayerGroup);
                    } else {
                        map.removeLayer(basemapLayerGroup);
                    }
                } else if (layerName === 'choropleth') {
                    if (activeLayers.choropleth) {
                        map.addLayer(choroplethLayerGroup);
                        // Load choropleth data if not already loaded
                        if (!choroplethLayerGroup.getLayers().length) {
                            loadChoroplethData();
                        }
                    } else {
                        map.removeLayer(choroplethLayerGroup);
                    }
                } else if (layerName === 'measurement') {
                    if (activeLayers.measurement) {
                        map.addLayer(measurementLayerGroup);
                    } else {
                        map.removeLayer(measurementLayerGroup);
                    }
                }
            }

            // Expose toggleLayer to global scope
            window.toggleLayer = toggleLayer;

            // Show mouse coordinates
            map.on('mousemove', function(e) {
                coordinatesDisplay.textContent = `Coordinates: ${e.latlng.lat.toFixed(4)}, ${e.latlng.lng.toFixed(4)}`;
            });

            // Add click event to the map for measurements
            map.on('click', function(e) {
                if (!activeLayers.measurement || isPolygonClosed) return;

                // Add the new point
                points.push(e.latlng);
                const marker = L.marker(e.latlng);
                measurementLayerGroup.addLayer(marker);
                markers.push(marker);

                // Update point count
                pointCount.textContent = `Points: ${points.length}`;

                // Calculate and show distance if we have at least 2 points
                if (points.length >= 2) {
                    // Remove previous polyline
                    if (polyline) {
                        measurementLayerGroup.removeLayer(polyline);
                    }

                    // Create new polyline
                    polyline = L.polyline(points, {color: 'blue', weight: 3});
                    measurementLayerGroup.addLayer(polyline);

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
            function update