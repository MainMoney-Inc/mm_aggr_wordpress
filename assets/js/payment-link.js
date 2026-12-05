(function () {
  function start(box) {
    var config = JSON.parse(box.getAttribute("data-config") || "{}");
    var button = box.querySelector(".mm-aggr-pay-button");
    var amount = box.querySelector(".mm-aggr-pay-amount");
    var error = box.querySelector(".mm-aggr-pay-error");
    button.addEventListener("click", function () {
      error.hidden = true;
      button.disabled = true;
      var body = { title: config.title || "" };
      if (amount) {
        body.amount = amount.value;
      }
      if (config.currency) {
        body.currency = config.currency;
      }
      fetch(config.endpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json", Authorization: "Bearer " + config.token, "X-WP-Nonce": config.nonce },
        body: JSON.stringify(body),
      })
        .then(function (response) {
          return response.json().then(function (data) {
            return { ok: response.ok, data: data };
          });
        })
        .then(function (result) {
          if (!result.ok || typeof result.data.url !== "string" || result.data.url.indexOf("https://") !== 0) {
            throw new Error((result.data && result.data.message) || "Payment could not be started.");
          }
          window.location.assign(result.data.url);
        })
        .catch(function (failure) {
          error.textContent = failure.message;
          error.hidden = false;
          button.disabled = false;
        });
    });
  }
  document.querySelectorAll(".mm-aggr-pay-link").forEach(start);
})();
