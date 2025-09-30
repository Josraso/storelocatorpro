document.addEventListener('DOMContentLoaded', function() {
    if (typeof adminMapConfig === 'undefined') return;
    
    var map = null;
    var marker = null;
    var mapLoaded = false;
    
    // Toggle mapa
    document.getElementById('mapToggleBtn').addEventListener('click', function() {
        var content = document.getElementById('mapContent');
        var isVisible = content.style.display !== 'none';
        
        content.style.display = isVisible ? 'none' : 'block';
        this.classList.toggle('active', !isVisible);
        
        if (!isVisible && !mapLoaded) {
            initMap();
        }
        
        if (!isVisible && map) {
            setTimeout(function() {
                map.invalidateSize();
            }, 100);
        }
    });
    
    function initMap() {
        map = L.map('leafletMap').setView([adminMapConfig.lat, adminMapConfig.lng], 15);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);
        
        marker = L.marker([adminMapConfig.lat, adminMapConfig.lng], {
            draggable: true
        }).addTo(map);
        
        marker.on('dragend', function() {
            var pos = marker.getLatLng();
            updateCoords(pos.lat, pos.lng);
        });
        
        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            updateCoords(e.latlng.lat, e.latlng.lng);
        });
        
        mapLoaded = true;
    }
    
    function updateCoords(lat, lng) {
        document.querySelector('input[name="latitude"]').value = lat.toFixed(8);
        document.querySelector('input[name="longitude"]').value = lng.toFixed(8);
    }
    
    // Buscar dirección
    document.getElementById('mapSearchBtn').addEventListener('click', function() {
        var address = document.getElementById('mapSearchInput').value;
        
        if (!address) {
            alert('Introduce una dirección');
            return;
        }
        
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner icon-spin"></i> Buscando...';
        
        fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(address) + '&limit=1')
            .then(response => response.json())
            .then(data => {
                if (data && data.length > 0) {
                    var lat = parseFloat(data[0].lat);
                    var lng = parseFloat(data[0].lon);
                    
                    updateCoords(lat, lng);
                    
                    // Mostrar mapa
                    var mapContent = document.getElementById('mapContent');
                    var mapToggle = document.getElementById('mapToggleBtn');
                    
                    if (mapContent.style.display === 'none') {
                        mapContent.style.display = 'block';
                        mapToggle.classList.add('active');
                        
                        if (!mapLoaded) {
                            initMap();
                        }
                    }
                    
                    if (map && marker) {
                        setTimeout(function() {
                            map.setView([lat, lng], 17);
                            marker.setLatLng([lat, lng]);
                        }, 100);
                    }
                    
                    btn.disabled = false;
                    btn.innerHTML = '<i class="icon-check"></i> ¡Encontrada!';
                    setTimeout(function() {
                        btn.innerHTML = '<i class="icon-search"></i> Buscar';
                    }, 2000);
                } else {
                    alert('No se encontró');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="icon-search"></i> Buscar';
                }
            })
            .catch(error => {
                alert('Error al buscar');
                btn.disabled = false;
                btn.innerHTML = '<i class="icon-search"></i> Buscar';
            });
    });
    
    document.getElementById('mapSearchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('mapSearchBtn').click();
        }
    });
});