const { use } = require("react");

document.addEventListener('DOMContentLoaded', function(){
    // Login form validation
/*
    const loginForm = document.querySelector("form[action='login.php']");
    if (loginForm) {
        loginForm.addEventListener('submit', function(e){
            const username = loginForm.querySelector("input[name='username']").value;
            const password = loginForm.querySelector("input[name='password']").value;
            if(!username || !password){
                alert("Please fill in all fields.");
                e.preventDefault();
            }
        });
    }

    // Register form validation (improved, from register.js)
    const registerForm = document.querySelector("form[action='register.php']") || (function() {
        // fallback: last form on page (for register.html)
        const forms = document.getElementsByTagName('form');
        return forms[forms.length - 1];
    })();
    if (registerForm) {
        registerForm.addEventListener('submit', function(event){
            const firstname = document.getElementById('firstname')?.value.trim();
            const lastname = document.getElementById('lastname')?.value.trim();
            const username = document.getElementById('username')?.value.trim();
            const email = document.getElementById('email')?.value.trim();
            const password = document.getElementById('password')?.value;
            const confirmPassword = document.getElementById('confirm_password')?.value;
            const gender = document.querySelector('input[name="gender"]:checked');

            let errors = [];
            if (!firstname) errors.push('Please enter your first name.');
            if (!lastname) errors.push('Please enter your last name.');
            if (!username) errors.push('Username is required.');
            if (!email) errors.push('Please put in email.');
            if (!password) errors.push('Password is required.');
            if (!confirmPassword) errors.push('Confirm password is required.');
            if (password && confirmPassword && password !== confirmPassword) {
                errors.push('Passwords do not match.');
            }
            if (!gender) errors.push('Gender is required.');

            // Remove any previous error message
            let errorDiv = document.getElementById('register-errors');
            if (errorDiv) errorDiv.remove();

            if (errors.length > 0) {
                event.preventDefault();
                // Show errors above the form
                errorDiv = document.createElement('div');
                errorDiv.id = 'register-errors';
                errorDiv.style.color = 'red';
                errorDiv.innerHTML = errors.join('<br>');
                registerForm.parentNode.insertBefore(errorDiv, registerForm);
            }
        });
    }

    // Farmer dashboard recommendation logic
    if (typeof generateRecommendation === 'undefined') {
        window.generateRecommendation = function() {
            const moisture = Number(document.getElementById('moisture')?.value);
            const temp = Number(document.getElementById('temperature')?.value);
            const crop = document.getElementById('crop')?.value;
            let rec = '';
            if (isNaN(moisture) || isNaN(temp)) {
                rec = 'Please enter valid soil moisture and temperature.';
            } else if (moisture < 50) {
                rec = 'Irrigate your ' + crop + ' field.';
            } else {
                rec = 'No irrigation needed for ' + crop + '.';
            }
            document.getElementById('recommendation').textContent = rec;
        }
    }
*/
    // History filter logic (dummy, for UI only)
    if (typeof filterHistory === 'undefined') {
        window.filterHistory = function() {
            alert('Filtering is a demo. Implement backend for real data.');
        }
    }
    if (typeof resetHistory === 'undefined') {
        window.resetHistory = function() {
            document.getElementById('filterCrop').value = '';
            document.getElementById('startDate').value = '';
            document.getElementById('endDate').value = '';
        }
    }

    // Farmer advice page logic -> forward to server-side recommendation page
    if (typeof giveAdvice === 'undefined') {
        window.giveAdvice = function() {
            // Collect values from the (soon-to-be-deleted) advice page or from localStorage
            let soil_condition = document.getElementById("soil_condition")?.value;
            let temperature = document.getElementById("temperature")?.value;
            let rainfall = document.getElementById("rainfall")?.value;
            let crop = document.getElementById("crop")?.value;

            if ((!soil_condition || !temperature || !rainfall || !crop) && localStorage.getItem('adviceData')) {
                try {
                    const adviceData = JSON.parse(localStorage.getItem('adviceData'));
                    soil_condition = soil_condition || adviceData.soil_condition;
                    temperature = temperature || adviceData.temperature;
                    rainfall = rainfall || adviceData.rainfall;
                    crop = crop || adviceData.crop;
                } catch (e) {
                    // ignore
                }
            }

            if (!soil_condition || !temperature || !rainfall || !crop) {
                alert('Please enter valid soil condition, temperature, rainfall, and crop values.');
                return;
            }

            // Create a form and POST to recommendation.php so server will generate and save the recommendation
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'recommendation.php';

            const addField = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                form.appendChild(input);
            };

            addField('soil_condition', soil_condition);
            addField('temperature', temperature);
            addField('rainfall', rainfall);
            addField('crop', crop);

            document.body.appendChild(form);
            form.submit();
        }
    }

});