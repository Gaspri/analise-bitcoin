const chave = document.getElementById("currency-toggle");
const form = document.getElementById("form");

chave.addEventListener("change", () => {
  form.requestSubmit();
});
