// Bike rankings functionality
document.addEventListener('DOMContentLoaded', function() {
    const resultsDiv = document.getElementById('rankingResults');

    fetch('/api/ranking')
        .then(response => {
            if (!response.ok) {
                return response.json().then(data => {
                    throw new Error(data.error || 'Failed to load rankings');
                });
            }
            return response.json();
        })
        .then(rankings => {
            if (rankings.length === 0) {
                resultsDiv.innerHTML = '<div class="alert alert-info">No rankings available</div>';
                return;
            }

            let html = '<div class="table-responsive"><table class="table table-striped table-hover">';
            html += '<thead><tr><th>Rank</th><th>Brand</th><th>Model</th><th>Year</th><th>Frame Size</th><th>Fit Score</th></tr></thead><tbody>';

            rankings.forEach((bike, index) => {
                html += '<tr>';
                html += `<td>${index + 1}</td>`;
                html += `<td>${escapeHtml(bike.brand)}</td>`;
                html += `<td>${escapeHtml(bike.model)}</td>`;
                html += `<td>${bike.year || 'N/A'}</td>`;
                html += `<td>${bike.frame_size || 'N/A'}</td>`;
                html += `<td><strong>${bike.fit_score.toFixed(1)}%</strong></td>`;
                html += '</tr>';
            });

            html += '</tbody></table></div>';
            resultsDiv.innerHTML = html;
        })
        .catch(error => {
            console.error('Error loading rankings:', error);
            resultsDiv.innerHTML = `<div class="alert alert-danger">${escapeHtml(error.message)}</div>`;
        });

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
