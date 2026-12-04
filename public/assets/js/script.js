window.addEventListener("load", function () {
  const likes = document.querySelectorAll(".like"); 

  likes.forEach(function(like) {
    like.addEventListener('click', function() {
      like.classList.add("active");
      setTimeout(() => like.classList.remove("active"), 200);

      const platNom = like.id;
      const isLiked = like.classList.contains("bi-heart");

      // Animation locale
      if (isLiked) {
        like.classList.remove("bi-heart", "text-white");
        like.classList.add("bi-heart-fill", "text-danger");
      } else {
        like.classList.add("bi-heart", "text-white");
        like.classList.remove("bi-heart-fill", "text-danger");
      }

      // ⚡ Envoi vers la servlet pour MAJ du cookie
      fetch("LikeServlet", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `plat=${encodeURIComponent(platNom)}&like=${isLiked}`
      });
    });
  });
});


// deconnexion
document.getElementById("logoutBtn").addEventListener("click", function() {
    fetch("LogoutServlet")
        .then(() => {
            window.location.href = "login.jsp";
        });
});
