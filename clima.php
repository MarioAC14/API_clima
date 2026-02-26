<?php
// Capa de Procesos: Lógica para obtener datos del servicio
$ciudad = "Carmen, Campeche";
$lat = 18.453;
$lon = -91.413; // Corregí la longitud a valor negativo para Campeche

// Usamos una API pública de prueba (7-Timer) que no requiere registro para esta práctica inicial
$apiUrl = "http://www.7timer.info/bin/api.pl?lon={$lon}&lat={$lat}&product=civil&output=json";

$response = file_get_contents($apiUrl);
$data = json_decode($response, true);

// Función para obtener iconos según el clima
function getWeatherIcon($weather) {
    $icons = [
        'clear' => '☀️',
        'pcloudy' => '⛅',
        'mcloudy' => '☁️',
        'cloudy' => '☁️',
        'rain' => '🌧️',
        'lightrain' => '🌦️',
        'rainsnow' => '🌨️',
        'snow' => '❄️',
        'ts' => '⛈️',
        'tsrain' => '⛈️'
    ];
    return isset($icons[$weather]) ? $icons[$weather] : '☀️';
}

// Función para obtener color según temperatura
function getTempColor($temp) {
    if ($temp < 10) return '#00ffff';
    if ($temp < 20) return '#00ff00';
    if ($temp < 30) return '#ffff00';
    return '#ff0000';
}

// Capa de Acceso: Presentación de los datos al usuario
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mashup SOA - Unidad I</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- ========================================= -->
    <!-- ========== HOJA DE ESTILOS ============= -->
    <!-- ========================================= -->
    <style>
        /* Importamos fuente moderna de Google Fonts */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        /* ===== RESET Y ESTILOS GENERALES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow-x: hidden;
            padding: 20px;
        }
        
        /* ===== EFECTOS DE FONDO ANIMADOS ===== */
        body::before {
            content: '';
            position: fixed;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 50%);
            animation: rotate 20s linear infinite;
            z-index: 0;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        /* ===== CONTENEDOR PRINCIPAL ===== */
        .container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
            max-width: 1400px;
            width: 100%;
            position: relative;
            z-index: 2;
        }
        
        /* ===== ESTILOS DE LA TARJETA PRINCIPAL ===== */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 30px;
            box-shadow: 
                0 30px 60px rgba(0,0,0,0.3),
                0 0 0 2px rgba(255,255,255,0.1) inset;
            position: relative;
            max-width: 500px;
            width: 100%;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.5);
            flex: 1;
            min-width: 300px;
        }
        
        .card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 
                0 40px 80px rgba(0,0,0,0.4),
                0 0 0 3px rgba(255,255,255,0.2) inset;
        }
        
        /* ===== ESTILOS DEL CONTENEDOR DEL MAPA ===== */
        .map-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 30px;
            box-shadow: 
                0 30px 60px rgba(0,0,0,0.3),
                0 0 0 2px rgba(255,255,255,0.1) inset;
            position: relative;
            max-width: 800px;
            width: 100%;
            border: 1px solid rgba(255,255,255,0.5);
            flex: 2;
            min-width: 400px;
        }
        
        .map-title {
            color: #764ba2;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 15px;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        #map {
            height: 500px;
            width: 100%;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        /* ===== ESTILOS DEL TÍTULO ===== */
        h1 {
            color: #333;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            position: relative;
            padding-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 2px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 2px;
        }
        
        /* ===== ESTILOS DE LOS PÁRRAFOS (DATOS) ===== */
        .card p {
            margin: 15px 0;
            padding: 12px 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 15px;
            text-align: left;
            transition: all 0.3s ease;
            border-left: 5px solid transparent;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .card p:hover {
            transform: translateX(10px);
            border-left: 5px solid #764ba2;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            box-shadow: 0 8px 25px rgba(118, 75, 162, 0.2);
        }
        
        .card p strong {
            color: #764ba2;
            font-weight: 600;
            min-width: 140px;
            display: inline-block;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* ===== COLORES PERSONALIZADOS POR TIPO DE DATO ===== */
        .card p:nth-child(3) {  /* Temperatura */
            border-left-color: #ff6b6b;
        }
        
        .card p:nth-child(4) {  /* Viento */
            border-left-color: #4ecdc4;
        }
        
        .card p:nth-child(5) {  /* Nublado */
            border-left-color: #95a5a6;
        }
        
        .card p:nth-child(6) {  /* Humedad */
            border-left-color: #3498db;
        }
        
        .card p:nth-child(7) {  /* Precipitación */
            border-left-color: #9b59b6;
        }
        
        /* ===== DECORACIONES Y ELEMENTOS FLOTANTES ===== */
        .card::before {
            content: '⛅';
            position: absolute;
            top: -30px;
            right: -30px;
            font-size: 80px;
            opacity: 0.2;
            transform: rotate(15deg);
            animation: float 3s ease-in-out infinite;
        }
        
        .card::after {
            content: '';
            position: absolute;
            bottom: 20px;
            right: 20px;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
            animation: pulse 4s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: rotate(15deg) translateY(0); }
            50% { transform: rotate(15deg) translateY(-20px); }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.2); opacity: 0.5; }
        }
        
        /* ===== ESTILOS PARA LOS ÍCONOS FLOTANTES ===== */
        .weather-icon {
            position: fixed;
            font-size: 24px;
            opacity: 0.1;
            pointer-events: none;
            z-index: 1;
            animation: floatIcon 15s linear infinite;
        }
        
        @keyframes floatIcon {
            0% { transform: translateY(100vh) rotate(0deg); }
            100% { transform: translateY(-100px) rotate(360deg); }
        }
        
        /* ===== DISEÑO RESPONSIVE ===== */
        @media (max-width: 900px) {
            .container {
                flex-direction: column;
                align-items: center;
            }
            
            .map-container {
                max-width: 600px;
            }
        }
        
        @media (max-width: 600px) {
            .card {
                padding: 25px;
            }
            
            h1 {
                font-size: 22px;
            }
            
            .card p strong {
                min-width: 120px;
                font-size: 14px;
            }
            
            .card p {
                font-size: 14px;
            }
            
            #map {
                height: 350px;
            }
        }
        
        /* Estilo para el popup del mapa */
        .weather-popup {
            font-family: 'Poppins', sans-serif;
            text-align: center;
        }
        
        .weather-popup h3 {
            color: #764ba2;
            margin-bottom: 5px;
        }
        
        .weather-popup .temp {
            font-size: 24px;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .weather-popup .icon {
            font-size: 40px;
        }
    </style>
    <!-- ===== FIN DE LA HOJA DE ESTILOS ===== -->
    
</head>
<body>
    <div class="container">
        <!-- Tarjeta de información del clima -->
        <div class="card">
            <h1>Servicio del Clima 5 "A" (Mashup)</h1>
            <p><strong>Ciudad:</strong> <?php echo $ciudad; ?></p>
            <p><strong>Pronóstico:</strong> <?php echo $data['dataseries'][0]['weather']; ?></p>
            <p><strong>Temperatura:</strong> <?php echo $data['dataseries'][0]['temp2m']; ?>°C</p>
            <p><strong>Viento:</strong> <?php echo $data['dataseries'][0]['wind10m']['direction']; ?> a <?php echo $data['dataseries'][0]['wind10m']['speed']; ?> km/h</p>
            <p><strong>Nivel de Nublado:</strong> <?php echo $data['dataseries'][0]['cloudcover']; ?></p>
            <p><strong>Humedad:</strong> <?php echo $data['dataseries'][0]['rh2m']; ?>%</p>
            <p><strong>Precipitación:</strong> <?php echo $data['dataseries'][0]['prec_type']; ?></p>
        </div>
        
        <!-- Contenedor del mapa interactivo -->
        <div class="map-container">
            <div class="map-title">🗺️ Mapa Interactivo del Clima - Carmen, Campeche</div>
            <div id="map"></div>
            <p style="text-align: center; margin-top: 10px; color: #666; font-size: 12px;">
                El mapa se mueve automáticamente mostrando diferentes ángulos de la región
            </p>
        </div>
    </div>
    
    <!-- Leaflet JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- ========================================= -->
    <!-- ========== SCRIPT PARA ANIMACIONES ====== -->
    <!-- ========================================= -->
    <script>
        // Crear íconos de clima flotantes para dar más dinamismo
        const icons = ['☀️', '⛅', '🌧️', '⛈️', '🌪️', '🌈', '❄️', '🌊', '🌪️', '☁️'];
        for (let i = 0; i < 20; i++) {
            const icon = document.createElement('div');
            icon.className = 'weather-icon';
            icon.innerHTML = icons[Math.floor(Math.random() * icons.length)];
            icon.style.left = Math.random() * 100 + '%';
            icon.style.top = Math.random() * 100 + '%';
            icon.style.fontSize = (Math.random() * 40 + 20) + 'px';
            icon.style.animationDelay = Math.random() * 10 + 's';
            icon.style.animationDuration = (Math.random() * 15 + 15) + 's';
            document.body.appendChild(icon);
        }
        
        // ===== INICIALIZACIÓN DEL MAPA =====
        document.addEventListener('DOMContentLoaded', function() {
            // Coordenadas de Carmen, Campeche
            const lat = <?php echo $lat; ?>;
            const lon = <?php echo $lon; ?>;
            
            // Inicializar el mapa
            const map = L.map('map').setView([lat, lon], 12);
            
            // Capa de OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19
            }).addTo(map);
            
            // Datos del clima actual
            const weatherData = <?php echo json_encode($data['dataseries'][0]); ?>;
            const weatherIcon = '<?php echo getWeatherIcon($data['dataseries'][0]['weather']); ?>';
            const tempColor = '<?php echo getTempColor($data['dataseries'][0]['temp2m']); ?>';
            
            // Marcador principal con círculo de temperatura
            const mainMarker = L.marker([lat, lon]).addTo(map);
            
            // Popup personalizado para el marcador principal
            mainMarker.bindPopup(`
                <div class="weather-popup">
                    <h3>Carmen, Campeche</h3>
                    <div class="icon">${weatherIcon}</div>
                    <div class="temp" style="color: ${tempColor};">${weatherData.temp2m}°C</div>
                    <div>${weatherData.weather}</div>
                    <div>Viento: ${weatherData.wind10m.speed} km/h</div>
                    <div>Humedad: ${weatherData.rh2m}%</div>
                </div>
            `).openPopup();
            
            // Agregar círculo de temperatura alrededor del marcador
            L.circle([lat, lon], {
                color: tempColor,
                fillColor: tempColor,
                fillOpacity: 0.2,
                radius: 2000
            }).addTo(map);
            
            // ===== MOVIMIENTO AUTOMÁTICO DEL MAPA =====
            const views = [
                { center: [lat, lon], zoom: 12, name: 'Vista Principal' },
                { center: [lat + 0.05, lon - 0.05], zoom: 11, name: 'Vista Noroeste' },
                { center: [lat - 0.05, lon + 0.05], zoom: 11, name: 'Vista Sureste' },
                { center: [lat + 0.03, lon + 0.07], zoom: 10, name: 'Vista Regional' },
                { center: [lat - 0.04, lon - 0.06], zoom: 10, name: 'Vista Panorámica' },
                { center: [lat, lon], zoom: 13, name: 'Vista Detallada' },
                { center: [lat + 0.08, lon - 0.03], zoom: 9, name: 'Vista Amplia' }
            ];
            
            let currentView = 0;
            
            // Función para mover el mapa a la siguiente vista
            function moveMap() {
                currentView = (currentView + 1) % views.length;
                const view = views[currentView];
                
                // Animación suave del mapa
                map.flyTo(view.center, view.zoom, {
                    duration: 3,
                    easeLinearity: 0.5
                });
                
                // Cambiar el título según la vista
                document.querySelector('.map-title').innerHTML = `🗺️ Mapa Interactivo - ${view.name}`;
            }
            
            // Iniciar el movimiento automático cada 8 segundos
            setInterval(moveMap, 8000);
            
            // Agregar marcadores adicionales para mostrar pronóstico de los próximos días
            const forecastData = <?php echo json_encode(array_slice($data['dataseries'], 1, 5)); ?>;
            
            forecastData.forEach((day, index) => {
                // Desplazar ligeramente los marcadores para diferentes ubicaciones
                const offsetLat = (index + 1) * 0.02;
                const offsetLon = (index + 1) * 0.02;
                
                const markerLat = index % 2 === 0 ? lat + offsetLat : lat - offsetLat;
                const markerLon = index % 2 === 0 ? lon + offsetLon : lon - offsetLon;
                
                const dayWeatherIcon = '<?php echo getWeatherIcon(""); ?>'.replace('', day.weather);
                const dayTempColor = '<?php echo getTempColor(0); ?>'.replace('0', day.temp2m);
                
                const marker = L.marker([markerLat, markerLon], {
                    icon: L.divIcon({
                        className: 'custom-div-icon',
                        html: `<div style="background-color: ${dayTempColor}; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; border: 2px solid white;">${dayWeatherIcon}</div>`,
                        iconSize: [30, 30],
                        popupAnchor: [0, -15]
                    })
                }).addTo(map);
                
                marker.bindPopup(`
                    <div class="weather-popup">
                        <h3>Pronóstico +${index + 1} días</h3>
                        <div class="icon">${dayWeatherIcon}</div>
                        <div class="temp" style="color: ${dayTempColor};">${day.temp2m}°C</div>
                        <div>${day.weather}</div>
                        <div>Viento: ${day.wind10m.speed} km/h</div>
                    </div>
                `);
            });
            
            // Agregar capa de radar meteorológico simulado (círculos de calor)
            const heatPoints = [
                [lat + 0.02, lon + 0.03, 0.8],
                [lat - 0.03, lon - 0.02, 0.6],
                [lat + 0.04, lon - 0.04, 0.4],
                [lat - 0.02, lon + 0.05, 0.7],
                [lat + 0.01, lon - 0.03, 0.5]
            ];
            
            heatPoints.forEach(point => {
                L.circle([point[0], point[1]], {
                    color: '#ff6b6b',
                    fillColor: '#ff6b6b',
                    fillOpacity: point[2] * 0.3,
                    radius: 3000
                }).addTo(map);
            });
            
        });
    </script>
    <!-- ===== FIN DEL SCRIPT ===== -->
    
</body>
</html>