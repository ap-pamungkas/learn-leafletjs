<!DOCTYPE html>
<html lang="en">
<head>
	<base target="_top">
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<title>Choropleth Indonesia - Berdasarkan Luas Wilayah</title>

	<link rel="shortcut icon" type="image/x-icon" href="docs/images/favicon.ico">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

	<style>
		html, body {
			height: 100%;
			margin: 0;
		}
		.leaflet-container {
			height: 400px;
			width: 600px;
			max-width: 100%;
			max-height: 100%;
		}
        #map {
            width: 800px;
            height: 500px;
        }
        .info {
            padding: 6px 8px;
            font: 14px/16px Arial, Helvetica, sans-serif;
            background: white;
            background: rgba(255,255,255,0.8);
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
            border-radius: 5px;
        }
        .info h4 {
            margin: 0 0 5px;
            color: #777;
        }
        .legend {
            text-align: left;
            line-height: 18px;
            color: #555;
        }
        .legend i {
            width: 18px;
            height: 18px;
            float: left;
            margin-right: 8px;
            opacity: 0.7;
        }
	</style>
</head>
<body>

<div id="map"></div>

<script src="{{ url('resources\js\us-states.js') }}"></script>
<script src="{{ secure_url('resources/js/us-states.js') }}"></script>

<script>
// Data GeoJSON akan dimuat dari file eksternal
// Contoh data untuk testing

// Membuat peta dan mengatur view ke Indonesia
const map = L.map('map').setView([-2.5, 118], 5); // Koordinat tengah Indonesia

const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(map);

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

// Karena kita menggunakan file eksternal untuk data GeoJSON,
// kita akan memuat data ketika file tersebut telah dimuat
// Berikut contoh struktur data untuk testing

// Fungsi untuk menghitung luas wilayah dari koordinat GeoJSON
function calculateArea(coordinates, type) {
    // Implementasi sederhana - dalam implementasi nyata
    // Anda perlu menggunakan library geometri seperti Turf.js
    // Untuk contoh ini, kita akan menggunakan nilai acak
    return Math.floor(Math.random() * 100000) + 1000;
}

// Asumsi bahwa statesData sudah dimuat dari file eksternal
// Kita akan menambahkan properti area jika belum ada
document.addEventListener('DOMContentLoaded', function() {
    // Cek apakah statesData telah dimuat
    if (typeof statesData !== 'undefined') {
        // Tambahkan properti area jika belum ada
        statesData.features.forEach(function(feature) {
            if (!feature.properties.area) {
                // Jika tidak ada properti area, kita hitung berdasarkan geometri
                // atau gunakan nilai contoh
                feature.properties.area = calculateArea(
                    feature.geometry.coordinates,
                    feature.geometry.type
                );
            }
        });

        // Tambahkan data ke peta
        const geojson = L.geoJson(statesData, {
            style: style,
            onEachFeature: onEachFeature
        }).addTo(map);
    } else {
        console.error('Data GeoJSON tidak ditemukan. Pastikan file JS dengan data tersebut dimuat dengan benar.');
    }
});

// Jika Anda menggunakan file inline, gunakan ini sebagai contoh:
// Contoh data GeoJSON dengan properti area yang ditambahkan secara manual
const sampleGeoJSON = {
    "type": "FeatureCollection",
    "features": [
        {
            "type": "Feature",
            "geometry": {
                "type": "MultiPolygon",
                "coordinates": [[[[99.171669, -1.502501], [99.11528, -1.44222], /* ... koordinat lainnya ... */]]]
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

// Untuk testing jika tidak ada file eksternal
if (typeof statesData === 'undefined') {
    const geojson = L.geoJson(sampleGeoJSON, {
        style: style,
        onEachFeature: onEachFeature
    }).addTo(map);
}

</script>

</body>
</html>
