@once
    @push('head')<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">@endpush
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    /* Map helpers (OpenStreetMap tiles via Leaflet). Popup text is inserted as text, never as HTML. */
    window.pnMap = function (id, points) {
        var el = document.getElementById(id);
        if (!el || !window.L) { return null; }
        var map = L.map(el, { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
        var bounds = [];
        points.forEach(function (p) {
            if (p.approx) {
                L.circle([p.lat, p.lng], { radius: 700, color: '#1166c4', weight: 2, fillColor: '#ff7813', fillOpacity: .2 }).addTo(map);
                bounds.push([p.lat - 0.007, p.lng - 0.007], [p.lat + 0.007, p.lng + 0.007]);
                return;
            }
            var marker = L.marker([p.lat, p.lng]).addTo(map);
            if (p.url) {
                var box = document.createElement('div');
                var link = document.createElement('a');
                link.href = p.url; link.textContent = p.title;
                box.appendChild(link);
                if (p.price) { box.appendChild(document.createElement('br')); box.appendChild(document.createTextNode(p.price)); }
                marker.bindPopup(box);
            }
            bounds.push([p.lat, p.lng]);
        });
        if (bounds.length === 1) { map.setView(bounds[0], 15); } else if (bounds.length) { map.fitBounds(bounds, { padding: [30, 30] }); } else { map.setView([22.9734, 78.6569], 5); }
        return map;
    };
    </script>
    @endpush
@endonce
