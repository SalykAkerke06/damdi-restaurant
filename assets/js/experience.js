;(() => {
	const $ = (s, root = document) => root.querySelector(s)
	const $$ = (s, root = document) => [...root.querySelectorAll(s)]

	function escapeHtml(s) {
		return String(s).replace(
			/[&<>"']/g,
			c =>
				({
					'&': '&amp;',
					'<': '&lt;',
					'>': '&gt;',
					'"': '&quot;',
					"'": '&#39;',
				})[c],
		)
	}

	// 1. Себет және алдын ала тапсырыс
	const basket = new Map()
	const cartLines = $('#cart-lines')
	const countEl = $('#cart-count')
	const totalEl = $('#cart-total')
	const orderField = $('#preorder-json')

	function renderCart() {
		const items = [...basket.values()]
		const qty = items.reduce((n, x) => n + x.qty, 0)
		const total = items.reduce((n, x) => n + x.qty * x.price, 0)

		if (countEl) {
			countEl.textContent = qty
				? `${qty} тағам таңдалды`
				: 'Әзірге тағам таңдалмады'
		}
		if (totalEl) {
			totalEl.textContent = total.toLocaleString('ru-RU') + ' ₸'
		}
		if (cartLines) {
			cartLines.innerHTML = items
				.map(
					x => `
        <div class="cart-line">
          <span>${escapeHtml(x.name)}</span>
          <div>
            <button type="button" data-minus="${x.id}">−</button>
            <b>${x.qty}</b>
            <button type="button" data-plus="${x.id}">+</button>
            <strong>${(x.qty * x.price).toLocaleString('ru-RU')} ₸</strong>
          </div>
        </div>
      `,
				)
				.join('')
		}
		if (orderField) {
			orderField.value = JSON.stringify(
				items.map(x => ({ id: x.id, qty: x.qty })),
			)
		}
	}

	$$('.add-food').forEach(btn =>
		btn.addEventListener('click', () => {
			const id = Number(btn.dataset.id)
			const old = basket.get(id)
			basket.set(
				id,
				old
					? { ...old, qty: old.qty + 1 }
					: {
							id,
							name: btn.dataset.name,
							price: Number(btn.dataset.price),
							qty: 1,
						},
			)
			btn.classList.add('added')
			btn.textContent = '✓'
			setTimeout(() => {
				btn.classList.remove('added')
				btn.textContent = '+'
			}, 650)
			renderCart()
		}),
	)

	if (cartLines) {
		cartLines.addEventListener('click', e => {
			const plus = e.target.closest('[data-plus]')
			const minus = e.target.closest('[data-minus]')
			if (plus) {
				const x = basket.get(Number(plus.dataset.plus))
				if (x) x.qty++
			}
			if (minus) {
				const id = Number(minus.dataset.minus)
				const x = basket.get(id)
				if (x && --x.qty <= 0) basket.delete(id)
			}
			renderCart()
		})
	}

	$('#cart-checkout')?.addEventListener('click', () => {
		const book = $('#book')
		if (!basket.size) {
			$('#floor-plan')?.scrollIntoView({ behavior: 'smooth' })
			return
		}
		if (book) {
			book.scrollIntoView({ behavior: 'smooth', block: 'center' })
			book.classList.add('book-highlight')
			setTimeout(() => book.classList.remove('book-highlight'), 1500)
		}
		if (orderField) {
			orderField.value = JSON.stringify(
				[...basket.values()].map(x => ({ id: x.id, qty: x.qty })),
			)
		}
	})

	// 2. Үстел таңдалғаннан кейін ғана шығатын ақылды ұсыныстар
	const menuSection = $('#menu')
	const foodCartBox = $('#food-cart')
	const floorSection = $('#floor-plan')

	let upsellBox = document.createElement('div')
	upsellBox.id = 'post-table-upsell'
	upsellBox.style.cssText =
		'display:none; margin-top:18px; padding:20px; border-radius:18px; background:#fff; border:2px solid #0f4c45; box-shadow:0 12px 28px rgba(0,0,0,0.06);'
	upsellBox.innerHTML = `
    <h3 style="margin:0 0 8px 0; color:#0f4c45;">✨ Үстел сәтті таңдалды!</h3>
    <p style="margin:0 0 14px 0; color:#4b5563; font-size:0.95rem;">Келесі әрекетті таңдаңыз:</p>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <button type="button" id="btn-upsell-food" class="btn btn-accent">🍽 Уақыт үнемдеу үшін тағамға алдын ала тапсырыс бересіз бе?</button>
      <button type="button" id="btn-upsell-split" class="btn btn-ghost">💸 Достарыңызға сілтеме жіберіп, шотты бөлесіз бе?</button>
    </div>
  `
	if (floorSection) {
		floorSection.appendChild(upsellBox)
	}
	if (foodCartBox) {
		foodCartBox.style.display = 'none'
	}

	const tableField = $('#selected-table')
	const floor = $('#floor-plan-view')
	const selectedText = $('#floor-selected')

	function chooseTableByBtn(btn) {
		if (!btn || btn.disabled) return
		$$('.floor-table').forEach(x => x.classList.remove('is-chosen'))
		btn.classList.add('is-chosen')

		if (tableField) tableField.value = btn.dataset.table
		const label = btn.querySelector('b')?.textContent || 'Үстел'
		const seats = btn.dataset.seats || '2'

		if (selectedText) {
			selectedText.innerHTML = `<b>${escapeHtml(label)}</b> · ${escapeHtml(seats)} орын — таңдалды.`
		}

		const guests = $('input[name="guests"]')
		if (guests && Number(guests.value) > Number(seats)) {
			guests.value = seats
		}

		upsellBox.style.display = 'block'
		if (foodCartBox) foodCartBox.style.display = 'flex'
		upsellBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' })

		update3DSelection(Number(btn.dataset.table))
	}

	$$('.floor-table').forEach(btn => {
		btn.addEventListener('click', () => chooseTableByBtn(btn))
	})

	$('#btn-upsell-food')?.addEventListener('click', () => {
		menuSection?.scrollIntoView({ behavior: 'smooth', block: 'start' })
	})
	$('#btn-upsell-split')?.addEventListener('click', openSplitBillModal)

	// 3. Retina HD сапалы 3D-интерьер (Three.js)
	const view3dBtn = $('#view3d')
	const viewPreview = $('#view-preview')
	let threeContainer = null
	let threeMeshes = []
	let is3DActive = false

	function getHallTheme() {
		const cuisineText = (
			$('.detail-hero .chip')?.textContent || ''
		).toLowerCase()
		const restTitle = ($('.detail-hero h1')?.textContent || '').toLowerCase()
		const hay = cuisineText + ' ' + restTitle

		if (/қазақ|kazakh|ұлттық|дастархан/.test(hay)) {
			return {
				name: 'Ұлттық «Шаңырақ» залы',
				bg: '#1c1917',
				floorBase: '#78350f',
				floorLine: '#451a03',
				wall: '#292524',
				carpet: '#991b1b',
				tableTop: '#fef3c7',
				chair: '#92400e',
				accent: '#f59e0b',
			}
		}
		if (/жапон|japan|сакура|суши/.test(hay)) {
			return {
				name: 'Жапон «Сакура» залы',
				bg: '#18181b',
				floorBase: '#a8a29e',
				floorLine: '#78716c',
				wall: '#27272a',
				carpet: '#3f3f46',
				tableTop: '#18181b',
				chair: '#be185d',
				accent: '#f472b6',
			}
		}
		if (/итал|ital|европ|europe/.test(hay)) {
			return {
				name: 'Еуропалық «Терраса» залы',
				bg: '#0f172a',
				floorBase: '#cbd5e1',
				floorLine: '#94a3b8',
				wall: '#1e293b',
				carpet: '#0f4c45',
				tableTop: '#ffffff',
				chair: '#0f766e',
				accent: '#2dd4bf',
			}
		}
		return {
			name: 'Шығыс / Кавказ панорама залы',
			bg: '#1c1917',
			floorBase: '#9a5b2e',
			floorLine: '#5c3214',
			wall: '#2c221e',
			carpet: '#6b1d1d',
			tableTop: '#fffbeb',
			chair: '#7c2d12',
			accent: '#fb923c',
		}
	}

	// Жоғары ажыратымдылықтағы паркет/мәрмәр еден текстурасын генерациялау
	function createWoodFloorTexture(THREE, baseHex, lineHex) {
		const canvas = document.createElement('canvas')
		canvas.width = 512
		canvas.height = 512
		const ctx = canvas.getContext('2d')

		ctx.fillStyle = baseHex
		ctx.fillRect(0, 0, 512, 512)

		ctx.strokeStyle = lineHex
		ctx.lineWidth = 3
		const planks = 8
		const h = 512 / planks
		for (let i = 0; i < planks; i++) {
			ctx.beginPath()
			ctx.moveTo(0, i * h)
			ctx.lineTo(512, i * h)
			ctx.stroke()

			const offset = (i % 2) * 128
			ctx.beginPath()
			ctx.moveTo(offset + 128, i * h)
			ctx.lineTo(offset + 128, (i + 1) * h)
			ctx.stroke()
		}

		const tex = new THREE.CanvasTexture(canvas)
		tex.wrapS = THREE.RepeatWrapping
		tex.wrapT = THREE.RepeatWrapping
		tex.repeat.set(4, 3)
		tex.anisotropy = 8
		return tex
	}

	// Өте айқын (512x256) үстел нөмірінің белгішесі
	function createTableLabelSprite(THREE, text, seats, isBusy, isChosen) {
		const canvas = document.createElement('canvas')
		canvas.width = 512
		canvas.height = 256
		const ctx = canvas.getContext('2d')

		// Көлеңкелі фон
		ctx.fillStyle = isBusy
			? 'rgba(185, 28, 28, 0.95)'
			: isChosen
				? 'rgba(217, 119, 6, 0.98)'
				: 'rgba(15, 76, 69, 0.95)'
		ctx.beginPath()
		ctx.roundRect(24, 24, 464, 208, 48)
		ctx.fill()

		ctx.strokeStyle = 'rgba(255,255,255,0.45)'
		ctx.lineWidth = 6
		ctx.stroke()

		ctx.fillStyle = '#ffffff'
		ctx.font = 'bold 68px system-ui, -apple-system, sans-serif'
		ctx.textAlign = 'center'
		ctx.fillText(text, 256, 118)

		ctx.font = '600 44px system-ui, -apple-system, sans-serif'
		ctx.fillStyle = '#e2e8f0'
		ctx.fillText(isBusy ? 'Бос емес' : `${seats} орын · Бос`, 256, 185)

		const tex = new THREE.CanvasTexture(canvas)
		tex.minFilter = THREE.LinearFilter
		const mat = new THREE.SpriteMaterial({ map: tex, transparent: true })
		const sprite = new THREE.Sprite(mat)
		sprite.scale.set(1.75, 0.88, 1)
		return sprite
	}

	function update3DSelection(chosenId) {
		threeMeshes.forEach(item => {
			if (!item.disabled) {
				const isChosen = item.id === chosenId
				item.ring.material.color.setHex(isChosen ? 0xf59e0b : 0x10b981)
				item.ring.material.emissive.setHex(isChosen ? 0xd97706 : 0x059669)
				if (window.THREE && item.sprite) {
					const parent = item.sprite.parent
					const pos = item.sprite.position.clone()
					parent.remove(item.sprite)
					const newSprite = createTableLabelSprite(
						window.THREE,
						item.label,
						item.seats,
						false,
						isChosen,
					)
					newSprite.position.copy(pos)
					parent.add(newSprite)
					item.sprite = newSprite
				}
			}
		})
	}

	function buildReal3DHall() {
		if (threeContainer) return
		const theme = getHallTheme()

		threeContainer = document.createElement('div')
		threeContainer.id = 'real-3d-hall'
		threeContainer.style.cssText =
			'width:100%; height:490px; border-radius:20px; overflow:hidden; position:relative; background:#1c1917; border:2px solid #0f4c45; margin-bottom:12px; box-shadow:0 20px 44px rgba(0,0,0,0.18); cursor:grab;'
		threeContainer.innerHTML = `
      <div style="position:absolute; top:14px; left:14px; z-index:5; background:rgba(15,23,42,0.86); backdrop-filter:blur(8px); color:#fff; padding:10px 16px; border-radius:12px; font-size:0.86rem; border:1px solid rgba(255,255,255,0.15);">
        🏛 <b>${escapeHtml(theme.name)}</b> · Тінтуірмен бұрыңыз · Жасыл үстелді басып таңдаңыз
      </div>
    `
		floor.parentNode.insertBefore(threeContainer, floor)

		const script = document.createElement('script')
		script.src =
			'https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js'
		script.onload = () => {
			const THREE = window.THREE
			const scene = new THREE.Scene()
			scene.background = new THREE.Color(theme.bg)
			scene.fog = new THREE.FogExp2(theme.bg, 0.025)

			const camera = new THREE.PerspectiveCamera(
				42,
				threeContainer.clientWidth / threeContainer.clientHeight,
				0.1,
				100,
			)
			const renderer = new THREE.WebGLRenderer({
				antialias: true,
				powerPreference: 'high-performance',
			})
			// Retina HD айқындылық!
			renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2))
			renderer.setSize(threeContainer.clientWidth, threeContainer.clientHeight)
			renderer.shadowMap.enabled = true
			renderer.shadowMap.type = THREE.PCFSoftShadowMap
			renderer.toneMapping = THREE.ACESFilmicToneMapping
			renderer.toneMappingExposure = 1.15
			threeContainer.appendChild(renderer.domElement)

			// Жылы мейрамханалық жарықтандыру + көлеңкелер
			const hemiLight = new THREE.HemisphereLight(0xfffbeb, 0x292524, 0.85)
			scene.add(hemiLight)

			const dirLight = new THREE.DirectionalLight(0xffedd5, 0.95)
			dirLight.position.set(6, 14, 8)
			dirLight.castShadow = true
			dirLight.shadow.mapSize.width = 2048
			dirLight.shadow.mapSize.height = 2048
			dirLight.shadow.camera.near = 1
			dirLight.shadow.camera.far = 35
			const d = 9
			dirLight.shadow.camera.left = -d
			dirLight.shadow.camera.right = d
			dirLight.shadow.camera.top = d
			dirLight.shadow.camera.bottom = -d
			scene.add(dirLight)

			// Текстуралы паркет/мәрмәр еден
			const floorTex = createWoodFloorTexture(
				THREE,
				theme.floorBase,
				theme.floorLine,
			)
			const floorMesh = new THREE.Mesh(
				new THREE.BoxGeometry(15.5, 0.25, 11.5),
				new THREE.MeshStandardMaterial({
					map: floorTex,
					roughness: 0.45,
					metalness: 0.05,
				}),
			)
			floorMesh.position.y = -0.125
			floorMesh.receiveShadow = true
			scene.add(floorMesh)

			// Орталық кілем
			const carpetMesh = new THREE.Mesh(
				new THREE.BoxGeometry(11.6, 0.03, 7.6),
				new THREE.MeshStandardMaterial({
					color: theme.carpet,
					roughness: 0.85,
				}),
			)
			carpetMesh.position.y = 0.015
			carpetMesh.receiveShadow = true
			scene.add(carpetMesh)

			// Артқы қабырға және түнгі панорамалық терезе
			const backWall = new THREE.Mesh(
				new THREE.BoxGeometry(15.5, 3.4, 0.3),
				new THREE.MeshStandardMaterial({ color: theme.wall, roughness: 0.7 }),
			)
			backWall.position.set(0, 1.7, -5.6)
			backWall.receiveShadow = true
			scene.add(backWall)

			const windowGlass = new THREE.Mesh(
				new THREE.PlaneGeometry(11.5, 2.3),
				new THREE.MeshStandardMaterial({
					color: 0x0284c7,
					emissive: 0x0369a1,
					emissiveIntensity: 0.55,
					roughness: 0.1,
				}),
			)
			windowGlass.position.set(0, 1.8, -5.44)
			scene.add(windowGlass)

			// Бұрыштардағы сәндік құмырадағы өсімдіктер
			;[
				[-6.6, -4.5],
				[6.6, -4.5],
				[-6.6, 4.5],
				[6.6, 4.5],
			].forEach(([px, pz]) => {
				const pot = new THREE.Mesh(
					new THREE.CylinderGeometry(0.32, 0.22, 0.6, 24),
					new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.3 }),
				)
				pot.position.set(px, 0.3, pz)
				pot.castShadow = true
				scene.add(pot)

				const plant = new THREE.Mesh(
					new THREE.IcosahedronGeometry(0.55, 2),
					new THREE.MeshStandardMaterial({ color: 0x166534, roughness: 0.75 }),
				)
				plant.position.set(px, 0.98, pz)
				plant.castShadow = true
				scene.add(plant)
			})

			// Үстелдер, тарелкалар, шамдар және жұмсақ орындықтар
			const clickableTargets = []
			const btns = $$('.floor-table')

			btns.forEach((btn, idx) => {
				const col = idx % 4
				const row = Math.floor(idx / 4)
				const x = -4.2 + col * 2.8
				const z = -2.0 + row * 3.3
				const seats = Number(btn.dataset.seats || 2)
				const label = btn.querySelector('b')?.textContent || `№${idx + 1}`
				const isBusy = btn.disabled
				const isChosen = btn.classList.contains('is-chosen')
				const radius = seats >= 6 ? 0.92 : 0.72

				// Үстел үсті
				const topMesh = new THREE.Mesh(
					new THREE.CylinderGeometry(radius, radius, 0.1, 48),
					new THREE.MeshStandardMaterial({
						color: theme.tableTop,
						roughness: 0.25,
						metalness: 0.05,
					}),
				)
				topMesh.position.set(x, 0.78, z)
				topMesh.castShadow = true
				topMesh.receiveShadow = true
				scene.add(topMesh)

				// Үстел ортасындағы сәндік алтын шам
				const lamp = new THREE.Mesh(
					new THREE.CylinderGeometry(0.08, 0.11, 0.22, 16),
					new THREE.MeshStandardMaterial({
						color: 0xfbbf24,
						emissive: 0xf59e0b,
						emissiveIntensity: 0.6,
					}),
				)
				lamp.position.set(x, 0.94, z)
				scene.add(lamp)

				// Күйін көрсететін жарық сақина
				const ringColor = isBusy ? 0xdc2626 : isChosen ? 0xf59e0b : 0x10b981
				const ring = new THREE.Mesh(
					new THREE.TorusGeometry(radius + 0.05, 0.04, 16, 48),
					new THREE.MeshStandardMaterial({
						color: ringColor,
						emissive: isBusy ? 0x991b1b : isChosen ? 0xd97706 : 0x059669,
						emissiveIntensity: 0.45,
					}),
				)
				ring.rotation.x = Math.PI / 2
				ring.position.set(x, 0.79, z)
				scene.add(ring)

				// Металл аяғы
				const leg = new THREE.Mesh(
					new THREE.CylinderGeometry(0.07, 0.26, 0.78, 24),
					new THREE.MeshStandardMaterial({
						color: 0x1e293b,
						metalness: 0.6,
						roughness: 0.3,
					}),
				)
				leg.position.set(x, 0.39, z)
				leg.castShadow = true
				scene.add(leg)

				// Орындықтар мен үстелдегі ақ тарелкалар
				const chairCount = Math.min(seats, 6)
				for (let c = 0; c < chairCount; c++) {
					const a = (c / chairCount) * Math.PI * 2
					const cx = x + Math.cos(a) * (radius + 0.35)
					const cz = z + Math.sin(a) * (radius + 0.35)

					// Тарелка
					const plate = new THREE.Mesh(
						new THREE.CylinderGeometry(0.14, 0.11, 0.025, 24),
						new THREE.MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.2 }),
					)
					plate.position.set(
						x + Math.cos(a) * (radius - 0.24),
						0.84,
						z + Math.sin(a) * (radius - 0.24),
					)
					scene.add(plate)

					// Орындық
					const seat = new THREE.Mesh(
						new THREE.CylinderGeometry(0.24, 0.21, 0.44, 24),
						new THREE.MeshStandardMaterial({
							color: theme.chair,
							roughness: 0.55,
						}),
					)
					seat.position.set(cx, 0.22, cz)
					seat.castShadow = true
					scene.add(seat)

					const back = new THREE.Mesh(
						new THREE.BoxGeometry(0.36, 0.42, 0.07),
						new THREE.MeshStandardMaterial({
							color: theme.chair,
							roughness: 0.55,
						}),
					)
					back.position.set(
						x + Math.cos(a) * (radius + 0.53),
						0.56,
						z + Math.sin(a) * (radius + 0.53),
					)
					back.rotation.y = -a + Math.PI / 2
					back.castShadow = true
					scene.add(back)
				}

				// Жоғары сапалы HD белгіше
				const sprite = createTableLabelSprite(
					THREE,
					label,
					seats,
					isBusy,
					isChosen,
				)
				sprite.position.set(x, 1.62, z)
				scene.add(sprite)

				const itemData = {
					id: Number(btn.dataset.table),
					label,
					seats,
					disabled: isBusy,
					btn,
					ring,
					sprite,
				}
				topMesh.userData = itemData
				ring.userData = itemData
				clickableTargets.push(topMesh, ring)
				threeMeshes.push(itemData)
			})

			const raycaster = new THREE.Raycaster()
			const mouse = new THREE.Vector2()
			let dragging = false,
				prevX = 0,
				angle = 0.22

			renderer.domElement.addEventListener('mousedown', e => {
				dragging = true
				prevX = e.clientX
				threeContainer.style.cursor = 'grabbing'
			})
			window.addEventListener('mouseup', () => {
				dragging = false
				if (threeContainer) threeContainer.style.cursor = 'grab'
			})
			renderer.domElement.addEventListener('mousemove', e => {
				if (dragging) {
					angle -= (e.clientX - prevX) * 0.007
					prevX = e.clientX
				}
			})

			renderer.domElement.addEventListener('click', e => {
				const rect = renderer.domElement.getBoundingClientRect()
				mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1
				mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1
				raycaster.setFromCamera(mouse, camera)
				const hits = raycaster.intersectObjects(clickableTargets)
				if (hits.length > 0 && !hits[0].object.userData.disabled) {
					chooseTableByBtn(hits[0].object.userData.btn)
				}
			})

			function animate() {
				requestAnimationFrame(animate)
				camera.position.x = Math.sin(angle) * 11.2
				camera.position.z = Math.cos(angle) * 11.2
				camera.position.y = 7.4
				camera.lookAt(0, 0.5, 0)
				renderer.render(scene, camera)
			}
			animate()
		}
		document.head.appendChild(script)
	}

	view3dBtn?.addEventListener('click', e => {
		is3DActive = !is3DActive
		e.currentTarget.classList.toggle('active', is3DActive)
		if (viewPreview) viewPreview.style.display = 'none'

		if (is3DActive) {
			buildReal3DHall()
			floor.style.display = 'none'
			if (threeContainer) threeContainer.style.display = 'block'
			e.currentTarget.textContent = '✓ 2D схемаға қайту'
		} else {
			floor.style.display = ''
			if (threeContainer) threeContainer.style.display = 'none'
			e.currentTarget.textContent = '◇ 3D-көрініспен таңдау'
		}
	})

	const dateInput = $('#book input[name="date"]')
	const timeInput = $('#book select[name="time"]')
	;[dateInput, timeInput].forEach(el =>
		el?.addEventListener('change', () => {
			if (selectedText) {
				selectedText.textContent =
					'Күн немесе уақыт өзгерді. Бос үстелдерді қайта тексеру үшін бетті жаңартыңыз.'
			}
			$$('.floor-table.is-chosen').forEach(x => x.classList.remove('is-chosen'))
			if (tableField) tableField.value = ''
			upsellBox.style.display = 'none'
		}),
	)

	// 4. Достармен шот бөлу терезесі
	function openSplitBillModal() {
		const items = [...basket.values()]
		const total = items.reduce((n, x) => n + x.price * x.qty, 0)
		const overlay = document.createElement('div')
		overlay.className = 'ai-modal show'
		overlay.innerHTML = `
      <div class="ai-dialog split-dialog">
        <button class="ai-close" type="button">×</button>
        <span class="eyebrow">GROUP ORDER · SPLIT BILL</span>
        <h2>Достармен бірге тапсырыс</h2>
        <p>Таңдалған тағамдар мен ортақ шотты достарыңызға тең бөліп жіберіңіз.</p>
        <div class="split-list">
          ${items.map(x => `<div><span>${escapeHtml(x.name)} × ${x.qty}</span><b>${(x.price * x.qty).toLocaleString('ru-RU')} ₸</b></div>`).join('') || '<p>Әзірге тағам таңдалмаған. Алдымен мәзірден тағам қосыңыз.</p>'}
        </div>
        <div class="split-total">Жалпы сома <b>${total.toLocaleString('ru-RU')} ₸</b></div>
        <label>Қанша адамға бөлінеді?
          <input type="number" min="1" max="20" value="3" id="split-people">
        </label>
        <div class="split-total" id="split-each">Бір адамға: ${Math.ceil(total / 3).toLocaleString('ru-RU')} ₸</div>
        <button class="btn btn-accent btn-block" type="button" id="copy-invite">Шақыру сілтемесін көшіру</button>
      </div>
    `
		document.body.append(overlay)
		const close = () => overlay.remove()
		$('.ai-close', overlay).onclick = close
		overlay.addEventListener('click', e => {
			if (e.target === overlay) close()
		})

		$('#split-people', overlay).addEventListener('input', e => {
			const n = Math.max(1, Number(e.target.value) || 1)
			$('#split-each', overlay).textContent =
				`Бір адамға: ${Math.ceil(total / n).toLocaleString('ru-RU')} ₸`
		})

		$('#copy-invite', overlay).onclick = async () => {
			const people = Math.max(1, Number($('#split-people', overlay).value) || 1)
			const each = Math.ceil(total / people)
			const shareUrl = `${location.origin}${location.pathname}${location.search}#menu`
			const shareText = `Мейрамханаға бірге барайық! Жалпы шот: ${total.toLocaleString('ru-RU')} ₸ (Әр адамға: ${each.toLocaleString('ru-RU')} ₸). Сілтеме: ${shareUrl}`
			try {
				await navigator.clipboard.writeText(shareText)
				$('#copy-invite', overlay).textContent = 'Шақыру мен сома көшірілді ✓'
			} catch {
				$('#copy-invite', overlay).textContent = shareUrl
			}
		}
	}

	const splitBtn = document.createElement('button')
	splitBtn.type = 'button'
	splitBtn.className = 'split-entry'
	splitBtn.textContent = 'Достармен бөлісу · Шотты бөлу'
	if (cartLines?.parentElement) cartLines.parentElement.append(splitBtn)
	splitBtn.addEventListener('click', openSplitBillModal)

	// 5. AI гастрогид
	const aiModal = $('#ai-modal')
	$('#ai-open')?.addEventListener('click', () => {
		aiModal?.classList.add('show')
		aiModal?.setAttribute('aria-hidden', 'false')
	})
	$('#ai-close')?.addEventListener('click', () => {
		aiModal?.classList.remove('show')
		aiModal?.setAttribute('aria-hidden', 'true')
	})
	aiModal?.addEventListener('click', e => {
		if (e.target === aiModal) {
			aiModal.classList.remove('show')
			aiModal.setAttribute('aria-hidden', 'true')
		}
	})

	$$('.ai-chip').forEach(chip => {
		chip.addEventListener('click', () => {
			if ($('#ai-prompt')) {
				$('#ai-prompt').value = chip.dataset.q
				$('#ai-suggest')?.click()
			}
		})
	})

	$('#ai-suggest')?.addEventListener('click', () => {
		const q = ($('#ai-prompt')?.value || '').toLowerCase()
		const results = $('#ai-results')
		if (!q.trim()) {
			results.innerHTML =
				'<p class="muted">Алдымен қалауыңызды жазыңыз немесе жоғарыдағы дайын нұсқаларды басыңыз.</p>'
			return
		}
		const all = window.DAMDI_RESTAURANTS || []
		const budgetMatch = q.match(/(\d[\d\s]{2,})/)
		const budget = budgetMatch ? Number(budgetMatch[1].replace(/\s+/g, '')) : 0

		const scored = all
			.map(r => {
				let score = 0
				const hay = (
					r.name +
					' ' +
					r.cuisine +
					' ' +
					r.description +
					' ' +
					r.city
				).toLowerCase()
				q.split(/\s+/)
					.filter(w => w.length > 2)
					.forEach(w => {
						if (hay.includes(w)) score += 2
					})
				if (
					/тыныш|романтик|жайлы|кездесу/.test(q) &&
					/europe|ital|japan|coffee|европ|италь|жапон/i.test(hay)
				)
					score += 3
				if (
					/шулы|достар|компан|отырыс/.test(q) &&
					/kazakh|caucas|барбекю|қазақ|кавказ|грузин/i.test(hay)
				)
					score += 3
				if (budget > 0) {
					if (budget <= 7000 && Number(r.price_level) === 1) score += 2
					if (budget > 7000 && budget <= 18000 && Number(r.price_level) <= 2)
						score += 2
					if (budget > 18000 && Number(r.price_level) === 3) score += 2
				}
				return { ...r, score }
			})
			.sort((a, b) => b.score - a.score || b.rating - a.rating)
			.slice(0, 3)

		results.innerHTML = scored.length
			? scored
					.map(
						r => `
          <a class="ai-result" href="restaurant.php?id=${r.id}">
            <span>
              <b>${escapeHtml(r.name)}</b>
              <small>${escapeHtml(r.cuisine)} · ${escapeHtml(r.city)} · ★ ${r.rating}</small>
            </span>
            <strong>Үстел таңдау ↗</strong>
          </a>`,
					)
					.join('')
			: '<p>Сұранысыңыз бойынша мейрамханалар табылмады.</p>'
	})
})()
