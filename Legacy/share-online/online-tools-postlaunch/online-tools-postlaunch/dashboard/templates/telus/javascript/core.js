document.addEventListener("DOMContentLoaded", function () {
    var closeButton = document.getElementById("error-close");
    if (!closeButton) return;
    closeButton.addEventListener("click", function () {
        var message = closeButton.closest("div");
        if (message) message.remove();
    });
});