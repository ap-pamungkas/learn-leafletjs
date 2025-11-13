<!DOCTYPE html>
<html>
<head>
    <title>Leaflet Distance & Area Measurement dengan Chart</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { margin: 0; padding: 0; }
        #map { height: 70vh; }
        .chart-container {
            height: 30vh;
            padding: 10px;
            background-color: #f8f9fa;
            border-top: 1px solid #ddd;
        }
        .info-panel {
            position: absolute;
            bottom: 35vh;
            right: 20px;
            background: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
            z-index: 1000;
            min-width: 200px;
        }
        .info {
            margin-bottom: 8px;
            font-family: Arial, sans-serif;
        }
        .button {
            padding: 8px 12px;
            margin-right: 5px;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
        }
        .reset-button {
            background: #f44336;
        }
        .finish-button {
            background: #4CAF50;
        }
        .mode-button {
            background: #2196F3;
        }
        .chart-button {
            background: #9C27B0;
        }
        .print-button {
            background: #FF9800;
        }
        .mode-info {
            font-weight: bold;
            margin-bottom: 12px;
        }
        .point-count {
            margin-bottom: 8px;
        }
        .chart-tabs {
            display: flex;
            margin-bottom: 10px;
        }
        .chart-tab {
            padding: 8px 12px;
            background: #e9ecef;
            cursor: pointer;
            margin-right: 5px;
            border-radius: 3px;
        }
        .chart-tab.active {
            background: #007bff;
            color: white;
        }

        /* CSS untuk print layout */
        @media print {
            body {
                margin: 0;
                padding: 20px;
            }
            #map {
                height: 65vh !important;
                page-break-after: avoid;
                border: 1px solid #ccc;
                margin-bottom: 20px;
            }
            .chart-container {
                height: 25vh !important;
                padding: 10px;
                page-break-before: avoid;
                border: 1px solid #ccc;
            }
            .info-panel {
                position: static !important;
                max-width: 100%;
                margin-bottom: 20px;
                box-shadow: none;
                border: 1px solid #ccc;
                page-break-after: avoid;
            }
            .button {
                display: none !important;
            }
            .leaflet-control-zoom,
            .leaflet-control-attribution {
                display: none !important;
            }
            .print-section {
                display: block !important;
                margin-bottom: 20px;
                page-break-after: avoid;
            }
            .chart-tabs {
                display: none !important;
            }
            .print-header {
                display: block !important;
                font-size: 18px;
                font-weight: bold;
                text-align: center;
                margin-bottom: 10px;
            }
            .print-footer {
                display: block !important;
                text-align: center;
                font-size: 12px;
                margin-top: 20px;
                border-top: 1px solid #ccc;
                padding-top: 10px;
            }
        }

        /* Elemen yang hanya muncul saat print */
        .print-section, .print-header, .print-footer {
            display: none;
        }
    </style>
</head>
<body>
    <div id="map"></div>
    <div class="control-buttons"></div>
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
            <button class="button print-button" id="print-button">Print</button>
        </div>
    </div>

    <div class="chart-container">
        <div class="chart-tabs">
            <div class="chart-tab active" data-chart="segment">Segmen Jarak</div>
            <div class="chart-tab" data-chart="elevation">Elevasi</div>
            <div class="chart-tab" data-chart="comparison">Perbandingan</div>
        </div>
        <canvas id="measurementChart"></canvas>
    </div>

    <div class="print-section" id="print-all-charts">
        <div id="print-segment-chart-container" style="height: 25vh; margin-bottom: 20px;">
            <h3>Jarak per Segmen</h3>
            <canvas id="print-segment-chart"></canvas>
        </div>
        <div id="print-elevation-chart-container" style="height: 25vh; margin-bottom: 20px;">
            <h3>Profil Elevasi</h3>
            <canvas id="print-elevation-chart"></canvas>
        </div>
        <div id="print-comparison-chart-container" style="height: 25vh;">
            <h3>Ringkasan Pengukuran</h3>
            <canvas id="print-comparison-chart"></canvas>
        </div>
    </div>

    <div class="print-footer">
        <p>Generated on <span id="print-date"></span></p>
        <p>© OpenStreetMap contributors</p>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Tambahkan Turf.js untuk menghitung luas -->
    <script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>
    <!-- Tambahkan Chart.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
        <script src="{{ url('resources/js/map.js') }}"></script>
</body>
</html>
