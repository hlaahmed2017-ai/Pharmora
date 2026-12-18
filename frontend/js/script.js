
const registerForm = document.getElementById("registerForm");

if (registerForm) {

    registerForm.addEventListener("submit", function(event) {

        const name = document.querySelector('input[name="full_name"]').value;
        const email = document.querySelector('input[name="email"]').value;
        const password = document.querySelector('input[name="password"]').value;
        const confirmPassword = document.querySelector('input[name="confirm_password"]').value;

        if (name === "" || email === "" || password === "" || confirmPassword === "") {
            event.preventDefault();
            alert("Please fill in all fields.");
        }

        else if (password.length < 8) {
            event.preventDefault();
            alert("Password must be at least 8 characters.");
        }

        else if (password !== confirmPassword) {
            event.preventDefault();
            alert("Passwords do not match.");
        }

    });

}


const roleSelect = document.getElementById("role");

const pharmacistFields = document.getElementById("pharmacistFields");

if (roleSelect && pharmacistFields) {

    roleSelect.addEventListener("change", function() {

        if (this.value === "pharmacist") {

            pharmacistFields.style.display = "block";

            document.getElementById("pharmacy_name").required = true;
            document.getElementById("address").required = true;
            document.getElementById("phone").required = true;

        } else {

            pharmacistFields.style.display = "none";

            document.getElementById("pharmacy_name").required = false;
            document.getElementById("address").required = false;
            document.getElementById("phone").required = false;

        }

    });

}