// Tyre pressure calculator functionality
document.addEventListener('DOMContentLoaded', function() {
    const bikeSelect = document.getElementById('bike_id');
    const tyreWidthInput = document.getElementById('tyre_width');
    const tyreBrandSelect = document.getElementById('tyre_brand');
    const terrainSelect = document.getElementById('terrain');
    const calculateBtn = document.getElementById('calculateBtn');
    const resultsDiv = document.getElementById('pressureResults');

    // Load bikes into select
    fetch('/api/bikes')
        .then(response => response.json())
        .then(bikes => {
            bikes.forEach(bike => {
                const option = document.createElement('option');
                option.value = bike.id;
                option.textContent = `${bike.brand} ${bike.model}${bike.year ? ' (' + bike.year + ')' : ''}`;
                bikeSelect.appendChild(option);
            });
        })
        .catch(error => {
            console.error('Error loading bikes:', error);
        });

    // Calculate pressure
    calculateBtn.addEventListener('click', function() {
        const bikeId = bikeSelect.value;
        const tyreWidth = tyreWidthInput.value;
        const tyreBrand = tyreBrandSelect.value;
        const terrain = terrainSelect.value;

        if (!tyreWidth || tyreWidth < 20 || tyreWidth > 50) {
            resultsDiv.innerHTML = '<div class="alert alert-danger">Please enter a valid tyre width (20-50mm)</div>';
            return;
        }

        resultsDiv.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';

        let url = `/api/tyre-pressure?tyre_width=${tyreWidth}&terrain=${terrain}`;
        if (bikeId) {
            url += `&bike_id=${bikeId}`;
        }
        if (tyreBrand) {
            url += `&tyre_brand=${encodeURIComponent(tyreBrand)}`;
        }

        fetch(url)
            .then(response => {
                if (!response.ok) {
                    return response.json().then(data => {
                        throw new Error(data.error || 'Failed to calculate pressure');
                    });
                }
                return response.json();
            })
            .then(data => {
                let html = '<div class="card"><div class="card-body">';
                html += '<h5 class="card-title">Recommended Tyre Pressure</h5>';
                html += '<table class="table table-bordered">';
                const weightLabel = data.rider_weight_estimated ? 'Rider Weight (estimated)' : 'Rider Weight';
                html += '<tr><th>' + weightLabel + '</th><td>' + data.rider_weight_kg.toFixed(1) + ' kg</td></tr>';
                html += '<tr><th>Tyre Width</th><td>' + data.tyre_width_mm + ' mm</td></tr>';
                if (data.tyre_brand && data.tyre_brand !== 'Standard') {
                    html += '<tr><th>Tyre Brand</th><td>' + escapeHtml(data.tyre_brand) + '</td></tr>';
                }
                html += '<tr><th>Terrain</th><td>' + escapeHtml(data.terrain.charAt(0).toUpperCase() + data.terrain.slice(1)) + '</td></tr>';
                html += '<tr><th>Front Pressure</th><td><strong>' + data.front_pressure_psi.toFixed(1) + ' PSI</strong> (' + data.front_pressure_bar.toFixed(2) + ' bar)</td></tr>';
                html += '<tr><th>Rear Pressure</th><td><strong>' + data.rear_pressure_psi.toFixed(1) + ' PSI</strong> (' + data.rear_pressure_bar.toFixed(2) + ' bar)</td></tr>';
                html += '</table>';
                html += '<p class="text-muted mt-3"><small>Note: These are estimated values. Adjust based on your riding style and conditions.</small></p>';
                html += '</div></div>';
                resultsDiv.innerHTML = html;
            })
            .catch(error => {
                console.error('Error calculating pressure:', error);
                resultsDiv.innerHTML = `<div class="alert alert-danger">${escapeHtml(error.message)}</div>`;
            });
    });

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
