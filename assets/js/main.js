// Дәмді — клиент жағындағы скрипттер
document.addEventListener('DOMContentLoaded', function () {
	// 1) Мобильді мәзір
	var burger = document.getElementById('burger')
	var nav = document.getElementById('nav')
	if (burger && nav) {
		burger.addEventListener('click', function () {
			var open = nav.classList.toggle('open')
			burger.setAttribute('aria-expanded', open ? 'true' : 'false')
		})
	}

	// 2) Күн таңдағышында өткен күндерді өшіру
	var today = new Date()
	var iso =
		today.getFullYear() +
		'-' +
		String(today.getMonth() + 1).padStart(2, '0') +
		'-' +
		String(today.getDate()).padStart(2, '0')
	document
		.querySelectorAll('input[type="date"][data-min-today]')
		.forEach(function (el) {
			el.min = iso
		})

	// 3) Жою/бас тартуды растау
	document.querySelectorAll('form[data-confirm]').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			if (!window.confirm(form.getAttribute('data-confirm'))) {
				e.preventDefault()
			}
		})
	})

	// 4) Таңдау өзгергенде форманы автоматты жіберу (әкімші кестелері)
	document.querySelectorAll('[data-autosubmit]').forEach(function (sel) {
		sel.addEventListener('change', function () {
			sel.form.submit()
		})
	})

	// 5) Мәзір санаттарының қойындылары
	var tabs = document.querySelectorAll('.tab')
	tabs.forEach(function (tab) {
		tab.addEventListener('click', function () {
			tabs.forEach(function (t) {
				t.classList.remove('active')
			})
			tab.classList.add('active')
			var key = tab.getAttribute('data-tab')
			document.querySelectorAll('.menu-group').forEach(function (g) {
				g.hidden = !(key === 'all' || g.getAttribute('data-group') === key)
			})
		})
	})

	// 6) Карта (Leaflet + OpenStreetMap, API кілтінсіз)
	var mapEl = document.getElementById('restaurant-map')
	if (mapEl && window.L) {
		var lat = parseFloat(mapEl.dataset.lat),
			lng = parseFloat(mapEl.dataset.lng)
		var map = L.map(mapEl).setView([lat, lng], 16)
		L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			attribution: '&copy; OpenStreetMap contributors',
		}).addTo(map)
		L.marker([lat, lng])
			.addTo(map)
			.bindPopup(
				Object.assign(document.createElement('b'), {
					textContent: mapEl.dataset.name,
				}),
			)
			.openPopup()
	} else if (mapEl) {
		mapEl.innerHTML =
			'<p class="muted" style="padding:1rem">Картаны жүктеу үшін интернет қажет.</p>'
	}
})

// Құпиясөзді көрсету/жасыру
document.querySelectorAll('[data-toggle-password]').forEach(button => {
	button.addEventListener('click', () => {
		const input = document.getElementById(button.dataset.togglePassword)
		if (!input) return
		const show = input.type === 'password'
		input.type = show ? 'text' : 'password'
		button.textContent = show ? 'Жасыру' : 'Көрсету'
		button.setAttribute(
			'aria-label',
			show ? 'Құпиясөзді жасыру' : 'Құпиясөзді көрсету',
		)
	})
})
