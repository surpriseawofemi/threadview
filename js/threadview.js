document.addEventListener("click", function (e) {
  if (e.target.classList.contains("toggle-thread")) {
    let body = e.target.parentNode.nextElementSibling;
    body.style.display = body.style.display === "none" ? "block" : "none";
  }
});
