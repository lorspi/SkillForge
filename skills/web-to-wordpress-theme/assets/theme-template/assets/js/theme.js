/*
 * Comportamiento del tema, en JS plano y sin compilar. Sustituya o amplíe con los scripts del
 * diseño original (menú móvil, carruseles, animaciones…). Incluye el envío del formulario de
 * contacto (inc/contact.php): sin JS el formulario sigue funcionando por admin-post.php.
 */
(function () {
	'use strict';

	var form = document.getElementById('contact-form');
	if (!form) return;

	var status = form.querySelector('.form__status');
	var button = form.querySelector('button[type="submit"]');
	var stamp = form.querySelector('input[name="t"]');
	if (stamp) stamp.value = String(Date.now()); // tiempo mínimo antes de enviar (antispam)

	function say(text) {
		if (status) status.textContent = text;
	}

	form.addEventListener('submit', function (event) {
		if (!window.fetch || !form.dataset.endpoint) return; // respaldo: envío normal
		event.preventDefault();
		if (!form.checkValidity()) {
			say(form.dataset.msgInvalid);
			form.reportValidity();
			return;
		}
		if (button) button.disabled = true;
		say(form.dataset.msgSending);

		fetch(form.dataset.endpoint, { method: 'POST', body: new FormData(form) })
			.then(function (res) { return res.json().catch(function () { return { ok: false }; }); })
			.then(function (json) {
				if (json && json.ok) {
					form.reset();
					say(form.dataset.msgOk);
				} else {
					say((json && json.message) || form.dataset.msgError);
				}
			})
			.catch(function () { say(form.dataset.msgError); })
			.then(function () { if (button) button.disabled = false; });
	});
})();
