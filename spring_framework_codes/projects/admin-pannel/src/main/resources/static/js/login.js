// Login page behaviour
document.addEventListener("DOMContentLoaded", function () {

    var password = document.getElementById("password");
    var toggle = document.getElementById("passwordToggle");

    if (password && toggle) {
        toggle.addEventListener("click", function () {
            var showing = password.type === "text";

            password.type = showing ? "password" : "text";
            toggle.textContent = showing ? "Show" : "Hide";
            toggle.setAttribute("aria-pressed", String(!showing));
        });
    }
});
