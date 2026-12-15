
document.addEventListener("DOMContentLoaded", () => {

    // =========================================
    // 1. MOBILE NAVIGATION
    // =========================================

    const menuToggle = document.querySelector(".mobile-menu-toggle");
    const navigation = document.querySelector(".main-navigation");

    if (menuToggle && navigation) {

        menuToggle.addEventListener("click", () => {

            const isOpen = navigation.classList.toggle("is-open");

            menuToggle.setAttribute("aria-expanded", isOpen);

            menuToggle.setAttribute(
                "aria-label",
                isOpen ? "Close navigation menu" : "Open navigation menu"
            );

        });

        // Close navigation after selecting a link
        navigation.querySelectorAll("a").forEach(link => {

            link.addEventListener("click", () => {

                navigation.classList.remove("is-open");
                menuToggle.setAttribute("aria-expanded", "false");
                menuToggle.setAttribute("aria-label", "Open navigation menu");

            });

        });

    }


    // =========================================
    // 2. PRODUCT SEARCH
    // =========================================

    const searchInput = document.getElementById("productSearch");
    const productCards = document.querySelectorAll(".product-card");
    const productGrid = document.querySelector(".product-grid");
    const collectionToolbar = document.querySelector(".collection-toolbar");
    const emptySearchState = document.getElementById("searchEmptyState");
    const clearSearchButton = document.getElementById("clearSearch");

    if (searchInput && productCards.length > 0) {

        const filterProducts = () => {

            const searchTerm = searchInput.value
                .trim()
                .toLowerCase();

            let visibleProducts = 0;

            productCards.forEach(card => {

                const searchableText = (
                    card.dataset.search || card.textContent
                ).toLowerCase();

                const matches = searchableText.includes(searchTerm);

                card.hidden = !matches;

                if (matches) {
                    visibleProducts++;
                }

            });


            // Show or hide the no-results message
            const noResults = visibleProducts === 0;

            if (emptySearchState) {
                emptySearchState.hidden = !noResults;
            }

            // Hide the grid when there are no matching products
            if (productGrid) {
                productGrid.hidden = noResults;
            }

            if (collectionToolbar) {
                collectionToolbar.hidden = noResults;
            }

        };


        // Filter as the user types
        searchInput.addEventListener("input", filterProducts);


        // Prevent the form from reloading the page
        const searchForm = searchInput.closest("form");

        if (searchForm) {

            searchForm.addEventListener("submit", event => {

                event.preventDefault();
                filterProducts();

            });

        }


        // Clear search
        if (clearSearchButton) {

            clearSearchButton.addEventListener("click", () => {

                searchInput.value = "";
                filterProducts();
                searchInput.focus();

            });

        }

    }


    // =========================================
    // 3. IMAGE FALLBACK
    // =========================================

    const productImages = document.querySelectorAll(
        ".product-image, .featured-image"
    );

    productImages.forEach(image => {

        image.addEventListener("error", () => {

            const container = image.parentElement;

            if (!container) return;

            image.remove();

            const placeholder = document.createElement("div");

            placeholder.className =
                "product-image-placeholder media-placeholder";

            placeholder.innerHTML = `
                <span class="placeholder-icon" aria-hidden="true">✧</span>
                <span>Image unavailable</span>
            `;

            container.appendChild(placeholder);

        }, { once: true });

    });


    // =========================================
    // 4. CURRENT YEAR IN FOOTER
    // =========================================

    const yearElement = document.querySelector(".footer-bottom span");

    if (yearElement) {
        yearElement.textContent = new Date().getFullYear();
    }

});

// Category tiles reuse the search box to filter the collection
document.querySelectorAll(".category-tile").forEach(tile => {
    tile.addEventListener("click", () => {
        const input = document.getElementById("productSearch");
        if (!input) return;

        input.value = tile.dataset.category;
        input.dispatchEvent(new Event("input", { bubbles: true }));

        const collection = document.getElementById("collection");
        if (collection) collection.scrollIntoView({ behavior: "smooth" });
    });
});
