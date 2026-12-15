
document.addEventListener("DOMContentLoaded", () => {

    const form = document.getElementById("productForm");
    const imageInput = document.getElementById("image");
    const uploadArea = document.getElementById("imageUploadArea");
    const browseButton = document.getElementById("browseButton");
    const uploadContent = document.getElementById("uploadContent");
    const imagePreview = document.getElementById("imagePreview");
    const previewImage = document.getElementById("previewImage");
    const removeImageButton = document.getElementById("removeImage");
    const submitButton = document.getElementById("submitButton");
    const currentYear = document.getElementById("currentYear");

    let previewUrl = null;

    if (currentYear) {
        currentYear.textContent = new Date().getFullYear();
    }

    function showPreview(file) {
        if (!file) return;

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type)) {
            alert("Please select a JPG, PNG or WEBP image.");
            imageInput.value = "";
            return;
        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(file);

        previewImage.src = previewUrl;
        uploadContent.hidden = true;
        imagePreview.hidden = false;
    }

    function clearPreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        imageInput.value = "";
        previewImage.removeAttribute("src");
        imagePreview.hidden = true;
        uploadContent.hidden = false;
    }

    if (browseButton && imageInput) {
        browseButton.addEventListener("click", () => {
            imageInput.click();
        });

        imageInput.addEventListener("change", () => {
            showPreview(imageInput.files[0]);
        });
    }

    if (removeImageButton) {
        removeImageButton.addEventListener("click", clearPreview);
    }

    if (uploadArea) {
        uploadArea.addEventListener("dragover", (event) => {
            event.preventDefault();
            uploadArea.classList.add("drag-over");
        });

        uploadArea.addEventListener("dragleave", () => {
            uploadArea.classList.remove("drag-over");
        });

        uploadArea.addEventListener("drop", (event) => {
            event.preventDefault();
            uploadArea.classList.remove("drag-over");

            const file = event.dataTransfer.files[0];

            if (!file) return;

            const transfer = new DataTransfer();
            transfer.items.add(file);
            imageInput.files = transfer.files;

            showPreview(file);
        });
    }

    if (form && submitButton) {
        form.addEventListener("submit", () => {
            submitButton.disabled = true;
            submitButton.querySelector("span:first-child").textContent =
                "Saving...";
        });
    }

});
