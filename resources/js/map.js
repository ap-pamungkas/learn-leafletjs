// Add these variables to your existing variables
const choroplethButton = document.createElement('button');
choroplethButton.id = 'choropleth-button';
choroplethButton.textContent = 'Mode Choropleth';
choroplethButton.classList.add('control-button');
document.querySelector('.control-buttons').appendChild(choroplethButton);

const choroplethPanel = document.createElement('div');
choroplethPanel.id = 'choropleth-panel';
choroplethPanel.classList.add('panel', 'hidden');
choroplethPanel.innerHTML = `
  <h3>Konfigurasi Choropleth</h3>
  <div class="form-group">
    <label for="data-upload">Upload GeoJSON/Data:</label>
    <input type="file" id="data-upload" accept=".geojson,.json">
  </div>
  <div class="form-group">
    <label for="property-select">Properti Data:</label>
    <select id="property-select" disabled>
      <option value="">Pilih properti...</option>
    </select>
  </div>
  <div class="form-group">
    <label for="color-scheme">Skema Warna:</label>
    <select id="color-scheme">
      <option value="YlOrRd">Kuning-Oranye-Merah</option>
      <option value="YlGnBu">Kuning-Hijau-Biru</option>
      <option value="RdYlGn">Merah-Kuning-Hijau</option>
      <option value="Blues">Gradasi Biru</option>
      <option value="Greens">Gradasi Hijau</option>
    </select>
  </div>
  <div class="form-group">
    <label for="classes">Jumlah Kelas:</label>
    <input type="number" id="classes" min="3" max="9" value="5">
  </div>
  <div class="form-group">
    <button id="apply-choropleth">Terapkan</button>
    <button id="clear-choropleth">Hapus</button>
  </div>
  <div id="choropleth-legend" class="legend"></div>
`;
document.body.appendChild(choroplethPanel);

// Add these style rules to your CSS
const styleElement = document.createElement('style');
styleElement.textContent = `
  #choropleth-panel {
    position: absolute;
    top: 10px;
    right: 10px;
    background: white;
    padding: 15px;
    border-radius: 5px;
    box-shadow: 0 0 10px rgba(0,0,0,0.2);
    z-index: 1000;
    max-width: 300px;
  }
  
  .hidden {
    display: none;
  }
  
  .form-group {
    margin-bottom: 10px;
  }
  
  .form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
  }
  
  .legend {
    margin-top: 15px;
    background: white;
    padding: 10px;
    border-radius: 4px;
  }
  
  .legend-item {
    display: flex;
    align-items: center;
    margin-bottom: 5px;
  }
  
  .legend-color {
    width: 20px;
    height: 20px;
    margin-right: 5px;
    border: 1px solid #ccc;
  }
  
  .legend-label {
    font-size: 12px;
  }
`;
document.head.appendChild(styleElement);

// Variables for choropleth functionality
let choroplethMode = false;
let choroplethLayer = null;
let geoJsonData = null;
let selectedProperty = null;
let colorScheme = 'YlOrRd';
let numClasses = 5;

// Toggle choropleth mode
choroplethButton.addEventListener('click', function() {
  if (!choroplethMode) {
    // Switch to choropleth mode
    choroplethMode = true;
    choroplethPanel.classList.remove('hidden');
    modeInfo.textContent = 'Mode: Choropleth';
    
    // Hide measurement panel if it exists
    const measurementPanel = document.getElementById('measurement-panel');
    if (measurementPanel) measurementPanel.classList.add('hidden');
  } else {
    // Switch back to measurement mode
    choroplethMode = false;
    choroplethPanel.classList.add('hidden');
    modeInfo.textContent = 'Mode: Pengukuran';
    
    // Show measurement panel if it exists
    const measurementPanel = document.getElementById('measurement-panel');
    if (measurementPanel) measurementPanel.classList.remove('hidden');
  }
});

// Handle GeoJSON file upload
document.getElementById('data-upload').addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (!file) return;
  
  const reader = new FileReader();
  reader.onload = function(e) {
    try {
      geoJsonData = JSON.parse(e.target.result);
      
      // Get available properties for select element
      const propertySelect = document.getElementById('property-select');
      propertySelect.innerHTML = '<option value="">Pilih properti...</option>';
      propertySelect.disabled = false;
      
      // Extract properties from the first feature
      if (geoJsonData.features && geoJsonData.features.length > 0) {
        const properties = geoJsonData.features[0].properties;
        for (const key in properties) {
          if (typeof properties[key] === 'number') {  // Only allow numeric properties
            const option = document.createElement('option');
            option.value = key;
            option.textContent = key;
            propertySelect.appendChild(option);
          }
        }
      }
    } catch (error) {
      console.error('Error parsing GeoJSON:', error);
      alert('File tidak valid! Pastikan format GeoJSON yang benar.');
    }
  };
  reader.readAsText(file);
});

// Update selected property
document.getElementById('property-select').addEventListener('change', function(e) {
  selectedProperty = e.target.value;
});

// Update color scheme
document.getElementById('color-scheme').addEventListener('change', function(e) {
  colorScheme = e.target.value;
});

// Update number of classes
document.getElementById('classes').addEventListener('change', function(e) {
  numClasses = parseInt(e.target.value);
});

// Apply choropleth
document.getElementById('apply-choropleth').addEventListener('click', function() {
  if (!geoJsonData || !selectedProperty) {
    alert('Pilih file GeoJSON dan properti data terlebih dahulu!');
    return;
  }
  
  // Clear existing choropleth layer
  if (choroplethLayer) {
    map.removeLayer(choroplethLayer);
  }
  
  // Get array of all values for the selected property
  const values = geoJsonData.features
    .map(feature => feature.properties[selectedProperty])
    .filter(val => typeof val === 'number');
  
  // Calculate min and max values
  const min = Math.min(...values);
  const max = Math.max(...values);
  
  // Create color function using chroma.js
  const colorScale = chroma.scale(colorScheme).domain([min, max]).classes(numClasses);
  
  // Create choropleth layer
  choroplethLayer = L.geoJSON(geoJsonData, {
    style: function(feature) {
      const value = feature.properties[selectedProperty];
      return {
        fillColor: typeof value === 'number' ? colorScale(value).hex() : '#cccccc',
        weight: 1,
        opacity: 1,
        color: 'white',
        fillOpacity: 0.7
      };
    },
    onEachFeature: function(feature, layer) {
      const value = feature.properties[selectedProperty];
      const popupContent = `
        <div>
          <strong>${feature.properties.name || 'Area'}</strong><br>
          ${selectedProperty}: ${value !== undefined ? value : 'Data tidak tersedia'}
        </div>
      `;
      layer.bindPopup(popupContent);
      
      layer.on({
        mouseover: function(e) {
          const layer = e.target;
          layer.setStyle({
            weight: 3,
            fillOpacity: 0.9
          });
          layer.bringToFront();
        },
        mouseout: function(e) {
          choroplethLayer.resetStyle(e.target);
        }
      });
    }
  }).addTo(map);
  
  // Fit map to choropleth bounds
  map.fitBounds(choroplethLayer.getBounds());
  
  // Create legend
  createChoroplethLegend(min, max, colorScale, numClasses);
});

// Clear choropleth
document.getElementById('clear-choropleth').addEventListener('click', function() {
  if (choroplethLayer) {
    map.removeLayer(choroplethLayer);
    choroplethLayer = null;
  }
  
  // Clear legend
  document.getElementById('choropleth-legend').innerHTML = '';
});

// Create legend for choropleth
function createChoroplethLegend(min, max, colorScale, numClasses) {
  const legendContainer = document.getElementById('choropleth-legend');
  legendContainer.innerHTML = '<h4>Legenda</h4>';
  
  const step = (max - min) / numClasses;
  
  for (let i = 0; i < numClasses; i++) {
    const start = min + (step * i);
    const end = min + (step * (i + 1));
    const color = colorScale(start + (step / 2)).hex();
    
    const legendItem = document.createElement('div');
    legendItem.className = 'legend-item';
    legendItem.innerHTML = `
      <div class="legend-color" style="background-color: ${color}"></div>
      <div class="legend-label">${start.toFixed(2)} - ${end.toFixed(2)}</div>
    `;
    
    legendContainer.appendChild(legendItem);
  }
}

// Add chroma.js library for color scales (before your script runs)
function loadChromaJs() {
  return new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/chroma-js/2.4.2/chroma.min.js';
    script.onload = resolve;
    script.onerror = reject;
    document.head.appendChild(script);
  });
}

// Make sure to load chroma.js first
loadChromaJs().then(() => {
  console.log('Choropleth feature initialized');
}).catch(error => {
  console.error('Failed to load chroma.js:', error);
});

// Add Choropleth tab to chart tabs if it doesn't exist
const chartTabsContainer = document.querySelector('.chart-tabs');
if (chartTabsContainer) {
  const choroplethTab = document.createElement('div');
  choroplethTab.className = 'chart-tab';
  choroplethTab.dataset.chart = 'choropleth';
  choroplethTab.textContent = 'Choropleth';
  chartTabsContainer.appendChild(choroplethTab);
  
  // Add event listener
  choroplethTab.addEventListener('click', function() {
    // Remove 'active' class from all tabs
    chartTabs.forEach(t => t.classList.remove('active'));
    // Add 'active' class to this tab
    this.classList.add('active');
    // Update chart type
    currentChartType = 'choropleth';
    // Update chart
    updateChart();
  });
  
  // Update the chartTabs NodeList
  chartTabs = document.querySelectorAll('.chart-tab');
}

// Add choropleth chart type
function createChoroplethChart(ctx, isPrint = false) {
  if (!geoJsonData || !selectedProperty) {
    return new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['No Data'],
        datasets: [{
          label: 'Upload GeoJSON pertama',
          data: [0],
          backgroundColor: 'rgba(200, 200, 200, 0.5)'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          title: {
            display: true,
            text: 'Data Choropleth'
          }
        }
      }
    });
  }
  
  // Extract data for chart
  const labels = geoJsonData.features
    .map(feature => feature.properties.name || `Area ${geoJsonData.features.indexOf(feature) + 1}`);
  
  const values = geoJsonData.features
    .map(feature => feature.properties[selectedProperty]);
  
  // Get min and max values
  const validValues = values.filter(val => typeof val === 'number');
  const min = Math.min(...validValues);
  const max = Math.max(...validValues);
  
  // Create color function using chroma.js
  const colorScale = chroma.scale(colorScheme).domain([min, max]).classes(numClasses);
  
  // Create background colors
  const backgroundColors = values.map(value => 
    typeof value === 'number' ? colorScale(value).alpha(0.5).css() : 'rgba(200, 200, 200, 0.5)'
  );
  
  // Create border colors
  const borderColors = values.map(value => 
    typeof value === 'number' ? colorScale(value).css() : 'rgb(200, 200, 200)'
  );
  
  return new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: selectedProperty || 'Value',
        data: values,
        backgroundColor: backgroundColors,
        borderColor: borderColors,
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          title: {
            display: true,
            text: selectedProperty || 'Value'
          }
        }
      },
      plugins: {
        title: {
          display: true,
          text: 'Data Choropleth'
        }
      }
    }
  });
}

// Update the updateChart function to include choropleth type
const originalUpdateChart = updateChart;
updateChart = function() {
  // Hapus chart lama jika ada
  if (chartInstance) {
    chartInstance.destroy();
  }
  
  const ctx = document.getElementById('measurementChart').getContext('2d');
  
  // Persiapkan data chart berdasarkan tipe yang aktif
  switch (currentChartType) {
    case 'segment':
      chartInstance = createSegmentChart(ctx);
      break;
    case 'elevation':
      chartInstance = createElevationChart(ctx);
      break;
    case 'comparison':
      chartInstance = createComparisonChart(ctx);
      break;
    case 'choropleth':
      chartInstance = createChoroplethChart(ctx);
      break;
    default:
      chartInstance = createSegmentChart(ctx);
  }
};

// Add choropleth chart to print functionality
const originalPreparePrintCharts = preparePrintCharts;
preparePrintCharts = function() {
  // Hapus chart yang sudah ada
  Object.values(printChartInstances).forEach(chart => {
    if (chart) chart.destroy();
  });
  
  // Buat chart untuk semua jenis
  const segmentCtx = document.getElementById('print-segment-chart').getContext('2d');
  const elevationCtx = document.getElementById('print-elevation-chart').getContext('2d');
  const comparisonCtx = document.getElementById('print-comparison-chart').getContext('2d');
  
  // Buat elemen canvas untuk chart choropleth
  let choroplethCanvas = document.getElementById('print-choropleth-chart');
  if (!choroplethCanvas) {
    choroplethCanvas = document.createElement('canvas');
    choroplethCanvas.id = 'print-choropleth-chart';
    choroplethCanvas.height = 300;
    
    // Tambahkan ke container
    const chartSection = document.querySelector('.print-chart-section');
    if (chartSection) {
      const chartContainer = document.createElement('div');
      chartContainer.className = 'print-chart';
      chartContainer.appendChild(choroplethCanvas);
      chartSection.appendChild(chartContainer);
    }
  }
  
  const choroplethCtx = choroplethCanvas.getContext('2d');
  
  // Simpan tipe chart saat ini
  const currentType = currentChartType;
  
  // Buat chart segmen
  currentChartType = 'segment';
  printChartInstances.segment = createSegmentChart(segmentCtx, true);
  
  // Buat chart elevasi
  currentChartType = 'elevation';
  printChartInstances.elevation = createElevationChart(elevationCtx, true);
  
  // Buat chart perbandingan
  currentChartType = 'comparison';
  printChartInstances.comparison = createComparisonChart(comparisonCtx, true);
  
  // Buat chart choropleth
  currentChartType = 'choropleth';
  printChartInstances.choropleth = createChoroplethChart(choroplethCtx, true);
  
  // Kembalikan tipe chart
  currentChartType = currentType;
};

// Function to generate sample GeoJSON data for testing
function generateSampleGeoJSON() {
  // Create a simple polygon around the map center
  const center = map.getCenter();
  const points = [];
  const radius = 0.05;  // Roughly 5km
  const numPoints = 8;
  
  for (let i = 0; i < numPoints; i++) {
    const angle = (i / numPoints) * Math.PI * 2;
    const lat = center.lat + Math.sin(angle) * radius;
    const lng = center.lng + Math.cos(angle) * radius;
    points.push([lng, lat]);
  }
  
  // Close the polygon
  points.push(points[0]);
  
  // Create multiple features with random data
  const features = [];
  const numFeatures = 5;
  
  for (let i = 0; i < numFeatures; i++) {
    const featureCenter = {
      lat: center.lat + (Math.random() - 0.5) * radius * 4,
      lng: center.lng + (Math.random() - 0.5) * radius * 4
    };
    
    const featurePoints = [];
    for (let j = 0; j < numPoints; j++) {
      const angle = (j / numPoints) * Math.PI * 2;
      const size = radius * (0.5 + Math.random() * 0.5);
      const lat = featureCenter.lat + Math.sin(angle) * size;
      const lng = featureCenter.lng + Math.cos(angle) * size;
      featurePoints.push([lng, lat]);
    }
    
    // Close the polygon
    featurePoints.push(featurePoints[0]);
    
    features.push({
      type: "Feature",
      properties: {
        name: `Area ${i + 1}`,
        population: Math.floor(1000 + Math.random() * 9000),
        density: Math.floor(50 + Math.random() * 200),
        rainfall: Math.floor(500 + Math.random() * 1500),
        elevation: Math.floor(100 + Math.random() * 900)
      },
      geometry: {
        type: "Polygon",
        coordinates: [featurePoints]
      }
    });
  }
  
  return {
    type: "FeatureCollection",
    features: features
  };
}

// Add button to load sample data
const sampleDataButton = document.createElement('button');
sampleDataButton.id = 'sample-data-button';
sampleDataButton.textContent = 'Load Sample Data';
sampleDataButton.classList.add('control-button');
choroplethPanel.querySelector('.form-group:first-child').appendChild(sampleDataButton);

sampleDataButton.addEventListener('click', function() {
  geoJsonData = generateSampleGeoJSON();
  
  // Get available properties for select element
  const propertySelect = document.getElementById('property-select');
  propertySelect.innerHTML = '<option value="">Pilih properti...</option>';
  propertySelect.disabled = false;
  
  // Extract properties from the first feature
  if (geoJsonData.features && geoJsonData.features.length > 0) {
    const properties = geoJsonData.features[0].properties;
    for (const key in properties) {
      if (typeof properties[key] === 'number') {  // Only allow numeric properties
        const option = document.createElement('option');
        option.value = key;
        option.textContent = key;
        propertySelect.appendChild(option);
      }
    }
  }
  
  alert('Data sampel berhasil dimuat! Silakan pilih properti untuk visualisasi.');
});