// Farmersdashboard: Save data to localStorage for advice page
document.addEventListener('DOMContentLoaded', function() {
    const dashboardForm = document.querySelector('.dashboard-form');
    if (dashboardForm) {
        dashboardForm.addEventListener('submit', function() {
            const soil_condition = document.getElementById('soil_condition')?.value;
            const temperature = document.getElementById('temperature')?.value;
            const rainfall = document.getElementById('rainfall')?.value;
            const crop = document.getElementById('crop')?.value;
            localStorage.setItem('adviceData', JSON.stringify({ soil_condition, temperature, rainfall, crop }));
        });
    }
});