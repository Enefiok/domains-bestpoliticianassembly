(function () {
  var m = location.pathname.match(/payment-(bangkok|warsaw|belgrade|bucharest|brussels)/i);
  if (!m) return;
  var city = m[1].toLowerCase();
  var plan = 0;
  var o = document.createElement('div');
  o.style.cssText = 'display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;align-items:center;justify-content:center;padding:16px';
  o.innerHTML = '<form id="cityPayForm" style="background:#fff;border-radius:12px;max-width:400px;width:100%;padding:24px;font-family:Arial,sans-serif">'
    + '<h3 id="cityPayTitle" style="margin:0 0 12px;color:#1a3a6b;font-size:20px"></h3>'
    + '<input name="name" placeholder="Full name" required maxlength="120" style="width:100%;padding:10px;margin-bottom:8px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box">'
    + '<input name="email" type="email" placeholder="Email" required maxlength="160" style="width:100%;padding:10px;margin-bottom:8px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box">'
    + '<input name="phone" placeholder="Phone (with country code)" required maxlength="40" style="width:100%;padding:10px;margin-bottom:8px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box">'
    + '<input name="country" placeholder="Country" required maxlength="80" style="width:100%;padding:10px;margin-bottom:12px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box">'
    + '<p id="cityPayErr" style="color:#b91c1c;font-size:13px;margin:0 0 8px;display:none"></p>'
    + '<button id="cityPayBtn" type="submit" style="width:100%;background:#1a3a6b;color:#fff;border:0;padding:12px;border-radius:8px;font-weight:bold;cursor:pointer">Continue to payment</button>'
    + '<button id="cityPayX" type="button" style="width:100%;background:none;border:0;color:#666;margin-top:8px;cursor:pointer">Cancel</button></form>';
  document.body.appendChild(o);
  var f = o.querySelector('form'), err = o.querySelector('#cityPayErr'), btn = o.querySelector('#cityPayBtn');
  o.querySelector('#cityPayX').onclick = function () { o.style.display = 'none'; };
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-pay]') : null;
    if (!a) return;
    e.preventDefault();
    plan = a.getAttribute('data-pay');
    o.querySelector('#cityPayTitle').textContent = 'Pay $' + plan + ' - ' + city.charAt(0).toUpperCase() + city.slice(1) + ' Assembly';
    err.style.display = 'none';
    o.style.display = 'flex';
  });
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    btn.disabled = true; btn.textContent = 'Please wait...'; err.style.display = 'none';
    var d = new FormData(f); d.append('city', city); d.append('plan', plan);
    fetch('city-pay.php', { method: 'POST', body: d })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.link) { location.href = j.link; return; }
        err.textContent = j.error || 'Something went wrong.'; err.style.display = 'block';
        btn.disabled = false; btn.textContent = 'Continue to payment';
      })
      .catch(function () {
        err.textContent = 'Network error. Please try again.'; err.style.display = 'block';
        btn.disabled = false; btn.textContent = 'Continue to payment';
      });
  });
})();