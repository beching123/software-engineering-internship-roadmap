// Product details page behaviour
document.addEventListener("DOMContentLoaded", function () {

    // Footer year
    var year = document.getElementById("currentYear");
    if (year) {
        year.textContent = new Date().getFullYear();
    }

    // If the product image cannot load, swap in a quiet placeholder
    var stage = document.getElementById("productStage");
    var image = document.getElementById("productImage");

    function showMissing() {
        if (!stage || stage.classList.contains("is-missing")) {
            return;
        }
        if (image) {
            image.remove();
        }
        stage.classList.add("is-missing");

        var note = document.createElement("span");
        note.textContent = "Image not available";
        stage.insertBefore(note, stage.firstChild);
    }

    if (image) {
        image.addEventListener("error", showMissing);
        if (image.complete && image.naturalWidth === 0) {
            showMissing();
        }
    }

    // Copy the page link
    var copyButton = document.getElementById("copyLink");
    var copyLabel = document.getElementById("copyLinkLabel");
    var copyStatus = document.getElementById("copyStatus");
    var resetTimer;

    function confirmCopy() {
        copyButton.classList.add("is-copied");
        copyLabel.textContent = "Link copied";
        copyStatus.textContent = "Link copied to clipboard";

        clearTimeout(resetTimer);
        resetTimer = setTimeout(function () {
            copyButton.classList.remove("is-copied");
            copyLabel.textContent = "Copy link";
            copyStatus.textContent = "";
        }, 2200);
    }

    function fallbackCopy(text) {
        var field = document.createElement("textarea");
        field.value = text;
        field.setAttribute("readonly", "");
        field.style.position = "fixed";
        field.style.opacity = "0";
        document.body.appendChild(field);
        field.select();
        try {
            document.execCommand("copy");
            confirmCopy();
        } catch (e) {
            // Nothing else to do; the address bar still has the link
        }
        document.body.removeChild(field);
    }

    if (copyButton) {
        copyButton.addEventListener("click", function () {
            var link = window.location.href;

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(link).then(confirmCopy, function () {
                    fallbackCopy(link);
                });
            } else {
                fallbackCopy(link);
            }
        });
    }
});
