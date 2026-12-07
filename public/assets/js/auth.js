document.querySelectorAll(".auth-password-toggle").forEach((button) => {
    const input = document.getElementById(button.getAttribute("aria-controls"));
    const icon = button.querySelector("img");

    button.addEventListener("click", () => {
        const isVisible = input.type === "password";
        input.type = isVisible ? "text" : "password";
        button.setAttribute("aria-label", isVisible ? "Masquer le mot de passe" : "Afficher le mot de passe");
        button.setAttribute("aria-pressed", String(isVisible));
        icon.src = isVisible ? "/assets/icons/eye-slash.svg" : "/assets/icons/eye.svg";
    });
});
