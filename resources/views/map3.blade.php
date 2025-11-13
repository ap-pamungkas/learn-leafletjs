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
        .print-header {
            display: none;
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
        }
        /* Info control styles */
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
        /* Legend styles */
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
        <button class="tablinks active" onclick="toggleLayer('measurement')">Measurement</button>
    </div>

    <div id="map"></div>
    <div class="coordinate-display" id="coordinates">Coordinates: -</div>

    <div class="info-panel">
        <div class="mode-info" id="mode-info">Mode: Measurement</div>
        <div class="point-count" id="point-count">Points: 0</div>
        <div class="info" id="distance-info">Distance: -</div>
        <div class="info" id="area-info">Area: -</div>
        <div>
            <button class="button finish-button" id="finish-button">Complete Polygon</button>
            <button class="button reset-button" id="reset-button">Reset</button>
            <button class="button chart-button" id="chart-button">Show Chart</button>
            <button class="button print-button" id="print-button">Print</button>
        </div>
    </div>

    <div class="print-header">
        Distance and Area Measurement Report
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
            const finishButton = document.getElementById('finish-button');
            const resetButton = document.getElementById('reset-button');
            const chartButton = document.getElementById('chart-button');
            const printButton = document.getElementById('print-button');
            const chartContainer = document.getElementById('chart-container');
            const coordinatesDisplay = document.getElementById('coordinates');

            // Function to toggle layer visibility
            window.toggleLayer = function(layerName) {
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
            };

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
            function updateDistanceDisplay() {
                // Convert to kilometers if > 1000 meters
                if (totalDistance > 1000) {
                    distanceInfo.textContent = `Distance: ${(totalDistance / 1000).toFixed(2)} km`;
                } else {
                    distanceInfo.textContent = `Distance: ${totalDistance.toFixed(2)} m`;
                }
            }

            // Function to calculate area
            function calculateArea() {
                if (points.length < 3) {
                    areaInfo.textContent = "Area: At least 3 points required";
                    return;
                }

                // Convert Leaflet LatLng objects to GeoJSON format for Turf.js
                const turfPoints = points.map(point => [point.lng, point.lat]);
                // Close the polygon
                turfPoints.push(turfPoints[0]);
                
                // Create a Turf.js polygon
                const turfPolygon = turf.polygon([turfPoints]);
                
                // Calculate the area in square meters
                area = turf.area(turfPolygon);

                // Update area display with appropriate units
                updateAreaDisplay();
            }

            // Function to update area display with appropriate units
            function updateAreaDisplay() {
                if (area >= 1000000) {
                    areaInfo.textContent = `Area: ${(area / 1000000).toFixed(2)} km²`;
                } else if (area >= 10000) {
                    areaInfo.textContent = `Area: ${(area / 10000).toFixed(2)} hectares`;
                } else {
                    areaInfo.textContent = `Area: ${area.toFixed(2)} m²`;
                }
            }

            // Finish polygon button
            finishButton.addEventListener('click', function() {
                if (!activeLayers.measurement) {
                    alert('Activate the measurement layer first!');
                    return;
                }

                if (points.length < 3) {
                    alert('At least 3 points are required to create a polygon!');
                    return;
                }

                if (isPolygonClosed) return;

                isPolygonClosed = true;
                modeInfo.textContent = 'Mode: Polygon Completed';

                // Create polygon
                if (polyline) {
                    measurementLayerGroup.removeLayer(polyline);
                }

                polygon = L.polygon(points, {
                    color: '#2196F3',
                    weight: 3,
                    opacity: 0.8,
                    fillColor: '#2196F3',
                    fillOpacity: 0.35
                });
                measurementLayerGroup.addLayer(polygon);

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
                markers.forEach(marker => measurementLayerGroup.removeLayer(marker));

                // Clear polyline and polygon
                if (polyline) measurementLayerGroup.removeLayer(polyline);
                if (polygon) measurementLayerGroup.removeLayer(polygon);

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
                modeInfo.textContent = 'Mode: Measurement';
                pointCount.textContent = 'Points: 0';
                distanceInfo.textContent = 'Distance: -';
                areaInfo.textContent = 'Area: -';

                // Hide chart if visible
                chartContainer.style.display = 'none';
            });

            // Chart button
            chartButton.addEventListener('click', function() {
                if (points.length < 2) {
                    alert('At least 2 points are required to display a chart!');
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
                        labels.push(`Point ${i+1} to Point ${i+2}`);
                    } else {
                        labels.push(`Point ${points.length} to Point 1`);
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
                            label: 'Distance (km)',
                            data: distancesKm,
                            backgroundColor: 'rgba(33, 150, 243, 0.7)',
                            borderColor: 'rgba(33, 150, 243, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Distance Between Points',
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
                                    text: 'Distance (km)'
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Segment'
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
                    <h2>Measurement Summary</h2>
                    <p>Number of Points: ${points.length}</p>
                    <p>${distanceInfo.textContent}</p>
                    <p>${areaInfo.textContent}</p>
                `;

                document.body.appendChild(summary);

                // Print the page
                window.print();

                // Remove the summary after printing
                document.body.removeChild(summary);
            });

            // Control panel for the choropleth layer
            const infoControl = L.control();

            infoControl.onAdd = function(map) {
                this._div = L.DomUtil.create('div', 'info-control');
                this.update();
                return this._div;
            };

            infoControl.update = function(props) {
                this._div.innerHTML = '<h4>Indonesia Population Density</h4>' + 
                    (props ? 
                        '<b>' + props.name + '</b><br />' + 
                        props.value + ' people / km<sup>2</sup>' : 
                        'Hover over a province');
            };

            // Legend control for choropleth
            const legend = L.control({position: 'bottomright'});

            legend.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'legend');
                const grades = [0, 10, 20, 50, 100, 200, 500, 1000];
                const colors = [
                    '#FFEDA0', '#FED976', '#FEB24C', '#FD8D3C', 
                    '#FC4E2A', '#E31A1C', '#BD0026', '#800026'
                ];
                
                div.innerHTML = '<div class="legend-title">Population Density</div>';
                
                // Generate a label with a colored square for each interval
                for (let i = 0; i < grades.length; i++) {
                    div.innerHTML +=
                        '<i style="background:' + colors[i] + '"></i> ' +
                        grades[i] + (grades[i + 1] ? '&ndash;' + grades[i + 1] + '<br>' : '+');
                }

                return div;
            };

            // Function to load and display choropleth data
            function loadChoroplethData() {
                // Remove any existing choropleth layers
                choroplethLayerGroup.clearLayers();

                // Function to get color based on value
                function getColor(d) {
                    return d > 1000 ? '#800026' :
                           d > 500  ? '#BD0026' :
                           d > 200  ? '#E31A1C' :
                           d > 100  ? '#FC4E2A' :
                           d > 50   ? '#FD8D3C' :
                           d > 20   ? '#FEB24C' :
                           d > 10   ? '#FED976' :
                                      '#FFEDA0';
                }

                // Style function for the GeoJSON features
                function style(feature) {
                    return {
                        fillColor: getColor(feature.properties.value),
                        weight: 1,
                        opacity: 1,
                        color: 'white',
                        dashArray: '3',
                        fillOpacity: 0.7
                    };
                }

                // Highlight feature on mouseover
                function highlightFeature(e) {
                    const layer = e.target;

                    layer.setStyle({
                        weight: 3,
                        color: '#666',
                        dashArray: '',
                        fillOpacity: 0.7
                    });

                    layer.bringToFront();
                    infoControl.update(layer.feature.properties);
                }

                // Reset highlight on mouseout
                function resetHighlight(e) {
                    geojsonLayer.resetStyle(e.target);
                    infoControl.update();
                }

                // Zoom to feature on click
                function zoomToFeature(e) {
                    map.fitBounds(e.target.getBounds());
                }

                // Set listeners on each feature
                function onEachFeature(feature, layer) {
                    layer.on({
                        mouseover: highlightFeature,
                        mouseout: resetHighlight,
                        click: zoomToFeature
                    });
                }

                // Since we can't fetch actual GeoJSON in this example, 
                // we'll create some sample data for Indonesia provinces
                const sampleData = {
                    "type": "FeatureCollection",
                    "features": [
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "DKI Jakarta",
                                "value": 15900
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
                                "value": 1358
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
                                "value": 814
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[111.0, -6.7], [114.7, -6.7], [114.7, -8.8], [111.0, -8.8], [111.0, -6.7]]]
                            }
                        },
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "Central Java",
                                "value": 1053
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[108.9, -6.5], [111.7, -6.5], [111.7, -8.2], [108.9, -8.2], [108.9, -6.5]]]
                            }
                        },
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "Bali",
                                "value": 740
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[114.4, -8.0], [115.7, -8.0], [115.7, -8.9], [114.4, -8.9], [114.4, -8.0]]]
                            }
                        },
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "North Sumatra",
                                "value": 186
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[97.8, 1.0], [100.3, 1.0], [100.3, -2.0], [97.8, -2.0], [97.8, 1.0]]]
                            }
                        },
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "South Sulawesi",
                                "value": 180
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[119.0, -3.0], [120.5, -3.0], [120.5, -6.0], [119.0, -6.0], [119.0, -3.0]]]
                            }
                        },
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "East Kalimantan",
                                "value": 28
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[115.5, 2.5], [119.0, 2.5], [119.0, -2.0], [115.5, -2.0], [115.5, 2.5]]]
                            }
                        },
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "West Kalimantan",
                                "value": 32
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[108.8, 1.0], [114.0, 1.0], [114.0, -2.0], [108.8, -2.0], [108.8, 1.0]]]
                            }
                        },
                        {
                            "type": "Feature",
                            "properties": {
                                "name": "Papua",
                                "value": 10
                            },
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[134.0, -1.0], [141.0, -1.0], [141.0, -9.0], [134.0, -9.0], [134.0, -1.0]]]
                            }
                        }
                    ]
                };

                // Add GeoJSON layer to the map
                const geojsonLayer = L.geoJSON(sampleData, {
                    style: style,
                    onEachFeature: onEachFeature
                });
                
                choroplethLayerGroup.addLayer(geojsonLayer);
                
                // Add info and legend controls when choropleth is active
                infoControl.addTo(map);
                legend.addTo(map);
                
                // Fit map to the GeoJSON bounds
                map.fitBounds(geojsonLayer.getBounds());
            }
        });
    </script>
</body>
</html>