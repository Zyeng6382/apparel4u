function togglePassword(icon) {
    if (icon.classList.contains("disabled")) return;

    const input = icon.previousElementSibling;
    const isHidden = input.type === "password";

    input.type = isHidden ? "text" : "password";
    icon.textContent = isHidden ? "🙈" : "👁";
}