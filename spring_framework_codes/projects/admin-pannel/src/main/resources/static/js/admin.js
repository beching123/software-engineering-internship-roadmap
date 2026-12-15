
document.addEventListener("DOMContentLoaded", () => {

    // Mobile sidebar
    const menuToggle = document.getElementById("menuToggle");
    const sidebar = document.getElementById("sidebar");

    if (menuToggle && sidebar) {
        menuToggle.addEventListener("click", () => {
            const isOpen = sidebar.classList.toggle("is-open");

            menuToggle.setAttribute("aria-expanded", String(isOpen));
        });

        // Close sidebar when clicking outside it on mobile
        document.addEventListener("click", (event) => {
            const clickedOutside =
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target);

            if (clickedOutside && window.innerWidth <= 720) {
                sidebar.classList.remove("is-open");
                menuToggle.setAttribute("aria-expanded", "false");
            }
        });
    }

    // Product table search
    const searchInput = document.getElementById("dashboardSearch");
    const productRows = document.querySelectorAll(".product-row");
    const noSearchResults = document.getElementById("noSearchResults");

    if (searchInput) {
        searchInput.addEventListener("input", () => {
            const searchTerm = searchInput.value.trim().toLowerCase();
            let visibleRows = 0;

            productRows.forEach((row) => {
                const matches = row.textContent
                    .toLowerCase()
                    .includes(searchTerm);

                row.style.display = matches ? "" : "none";

                if (matches) {
                    visibleRows++;
                }
            });

            if (noSearchResults) {
                noSearchResults.hidden =
                    visibleRows > 0 || productRows.length === 0;
            }
        });
    }

});
