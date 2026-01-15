// Compare bikes functionality
document.addEventListener('DOMContentLoaded', function() {
    const bike1Select = document.getElementById('bike1');
    const bike2Select = document.getElementById('bike2');
    const compareBtn = document.getElementById('compareBtn');
    const resultsDiv = document.getElementById('compareResults');

    // Load bikes into selects
    fetch('/api/bikes')
        .then(response => response.json())
        .then(bikes => {
            bikes.forEach(bike => {
                const option1 = document.createElement('option');
                option1.value = bike.id;
                option1.textContent = `${bike.brand} ${bike.model}${bike.year ? ' (' + bike.year + ')' : ''}`;
                bike1Select.appendChild(option1);

                const option2 = document.createElement('option');
                option2.value = bike.id;
                option2.textContent = `${bike.brand} ${bike.model}${bike.year ? ' (' + bike.year + ')' : ''}`;
                bike2Select.appendChild(option2);
            });
        })
        .catch(error => {
            console.error('Error loading bikes:', error);
            resultsDiv.innerHTML = '<div class="alert alert-danger">Error loading bikes</div>';
        });

    // Enable compare button when both bikes are selected
    function updateCompareButton() {
        compareBtn.disabled = !bike1Select.value || !bike2Select.value || bike1Select.value === bike2Select.value;
    }

    bike1Select.addEventListener('change', updateCompareButton);
    bike2Select.addEventListener('change', updateCompareButton);

    // Compare bikes
    compareBtn.addEventListener('click', function() {
        const bike1Id = bike1Select.value;
        const bike2Id = bike2Select.value;

        if (!bike1Id || !bike2Id || bike1Id === bike2Id) {
            return;
        }

        resultsDiv.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';

        fetch(`/api/compare?bike1=${bike1Id}&bike2=${bike2Id}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    resultsDiv.innerHTML = `<div class="alert alert-danger">${escapeHtml(data.error)}</div>`;
                    return;
                }

                let html = '<div class="row"><div class="col-md-6">';
                if (data.bike1.image_url) {
                    html += `<img src="${escapeHtml(data.bike1.image_url)}" alt="${escapeHtml(data.bike1.brand + ' ' + data.bike1.model)}" class="bike-image-small mb-3">`;
                }
                html += '<h4>' + escapeHtml(data.bike1.brand + ' ' + data.bike1.model) + '</h4>';
                html += '<table class="table table-bordered"><tbody>';
                html += `<tr><th>Stack (mm)</th><td>${data.bike1.stack_mm || 'N/A'}</td></tr>`;
                html += `<tr><th>Reach (mm)</th><td>${data.bike1.reach_mm || 'N/A'}</td></tr>`;
                html += `<tr><th>Head Tube Angle</th><td>${data.bike1.head_tube_angle || 'N/A'}</td></tr>`;
                html += `<tr><th>Seat Tube Angle</th><td>${data.bike1.seat_tube_angle || 'N/A'}</td></tr>`;
                html += `<tr><th>Chainstay Length (mm)</th><td>${data.bike1.chainstay_length_mm || 'N/A'}</td></tr>`;
                html += `<tr><th>Wheelbase (mm)</th><td>${data.bike1.wheelbase_mm || 'N/A'}</td></tr>`;
                html += '</tbody></table></div>';

                html += '<div class="col-md-6">';
                if (data.bike2.image_url) {
                    html += `<img src="${escapeHtml(data.bike2.image_url)}" alt="${escapeHtml(data.bike2.brand + ' ' + data.bike2.model)}" class="bike-image-small mb-3">`;
                }
                html += '<h4>' + escapeHtml(data.bike2.brand + ' ' + data.bike2.model) + '</h4>';
                html += '<table class="table table-bordered"><tbody>';
                html += `<tr><th>Stack (mm)</th><td>${data.bike2.stack_mm || 'N/A'}</td></tr>`;
                html += `<tr><th>Reach (mm)</th><td>${data.bike2.reach_mm || 'N/A'}</td></tr>`;
                html += `<tr><th>Head Tube Angle</th><td>${data.bike2.head_tube_angle || 'N/A'}</td></tr>`;
                html += `<tr><th>Seat Tube Angle</th><td>${data.bike2.seat_tube_angle || 'N/A'}</td></tr>`;
                html += `<tr><th>Chainstay Length (mm)</th><td>${data.bike2.chainstay_length_mm || 'N/A'}</td></tr>`;
                html += `<tr><th>Wheelbase (mm)</th><td>${data.bike2.wheelbase_mm || 'N/A'}</td></tr>`;
                html += '</tbody></table></div></div>';

                if (data.differences) {
                    html += '<div class="row mt-4"><div class="col-md-12"><h4>Differences</h4>';
                    html += '<table class="table table-striped"><thead><tr><th>Measurement</th><th>Difference</th></tr></thead><tbody>';
                    html += `<tr><td>Stack (mm)</td><td>${data.differences.stack_mm > 0 ? '+' : ''}${data.differences.stack_mm.toFixed(1)}</td></tr>`;
                    html += `<tr><td>Reach (mm)</td><td>${data.differences.reach_mm > 0 ? '+' : ''}${data.differences.reach_mm.toFixed(1)}</td></tr>`;
                    html += `<tr><td>Head Tube Angle</td><td>${data.differences.head_tube_angle > 0 ? '+' : ''}${data.differences.head_tube_angle.toFixed(1)}°</td></tr>`;
                    html += `<tr><td>Seat Tube Angle</td><td>${data.differences.seat_tube_angle > 0 ? '+' : ''}${data.differences.seat_tube_angle.toFixed(1)}°</td></tr>`;
                    html += '</tbody></table></div></div>';
                }

                if (data.fit_analysis) {
                    html += '<div class="row mt-4"><div class="col-md-12"><h4>Fit Analysis</h4>';
                    html += `<p>Bike 1 Fit Score: ${data.fit_analysis.bike1_fit_score.toFixed(1)}%</p>`;
                    html += `<p>Bike 2 Fit Score: ${data.fit_analysis.bike2_fit_score.toFixed(1)}%</p>`;
                    html += `<p><strong>Better Fit: ${data.fit_analysis.better_fit === 'bike1' ? escapeHtml(data.bike1.brand + ' ' + data.bike1.model) : escapeHtml(data.bike2.brand + ' ' + data.bike2.model)}</strong></p>`;
                    html += '</div></div>';
                }

                resultsDiv.innerHTML = html;
            })
            .catch(error => {
                console.error('Error comparing bikes:', error);
                resultsDiv.innerHTML = '<div class="alert alert-danger">Error comparing bikes</div>';
            });
    });

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
