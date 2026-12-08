document.addEventListener('submit', function (event) {
  var bouton = event.target.querySelector('button[type="submit"]');
  if (!bouton || bouton.disabled) {
    return;
  }
  var texte = bouton.getAttribute('data-chargement');
  if (texte) {
    bouton.textContent = texte;
  }

  setTimeout(function () { bouton.disabled = true; }, 0);
});
