document.addEventListener("DOMContentLoaded", function() {
  const form = document.getElementById("formLogin");

  form.addEventListener("submit", function(e) {
    e.preventDefault();

    const nom = document.getElementById("nom").value;
    const pwd = document.getElementById("pwd").value;

    fetch("LoginServlet", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: `nom=${nom}&pwd=${pwd}`
    })
    .then(res => res.text())
    .then(txt => {
      if (txt === "ok") {
        window.location.href = "servletControl.lk";
      } else {
        alert("Nom d'utilisateur ou mot de passe incorrect !");
      }
    });
  });
});
