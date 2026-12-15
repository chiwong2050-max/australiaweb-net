/* AW Trip Planner - front-end (vanilla, small). Loaded only on /trip-planner/
   and /trip/<code>/. Leaflet is fetched lazily and only on the plan page.
   Two-finger map rule comes from the site's global catx-map-touch hook. */
(function () {
	'use strict';
	var S = window.awtripSettings || {};
	var I = S.i18n || {};
	var API = (S.apiBase || '').replace(/\/$/, '');
	var RECENTS = 'awtrip-recents';
	var view = S.view || '';

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
	function fmtKm(m) { return m >= 1000 ? Math.round(m / 1000) + ' km' : Math.round(m) + ' m'; }
	function fmtHrs(s) { var t = Math.round(s / 60), h = Math.floor(t / 60), mi = t % 60; return h > 0 ? h + ' h ' + mi + ' min' : mi + ' min'; }
	function debounce(fn, ms) { var t; return function () { var a = arguments, self = this; clearTimeout(t); t = setTimeout(function () { fn.apply(self, a); }, ms); }; }

	function recents() { try { return JSON.parse(localStorage.getItem(RECENTS)) || []; } catch (e) { return []; } }
	function saveRecent(p) { try { var r = recents().filter(function (x) { return x.name !== p.name; }); r.unshift(p); localStorage.setItem(RECENTS, JSON.stringify(r.slice(0, 5))); } catch (e) { } }

	function api(path, opts) {
		return fetch(API + path, opts).then(function (r) {
			return r.json().then(function (d) { if (!r.ok) throw new Error(d && d.message ? d.message : 'Request failed'); return d; });
		});
	}

	/* ------------------------------------------------------------------ */
	/* Lazy Leaflet                                                        */
	/* ------------------------------------------------------------------ */
	var leafletLoading = null;
	function loadLeaflet(cb) {
		if (window.L && window.L.map) return cb();
		if (!leafletLoading) {
			leafletLoading = [];
			var link = document.createElement('link'); link.rel = 'stylesheet'; link.href = S.leafletCss || 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
			document.head.appendChild(link);
			var s = document.createElement('script'); s.src = S.leafletJs || 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
			s.onload = function () { var q = leafletLoading; leafletLoading = null; q.forEach(function (f) { try { f(); } catch (e) { } }); };
			s.onerror = function () { leafletLoading = null; };
			document.head.appendChild(s);
		}
		leafletLoading.push(cb);
	}
	function decodePolyline(str) {
		var pts = [], i = 0, lat = 0, lng = 0;
		while (i < str.length) {
			var b, shift = 0, result = 0;
			do { b = str.charCodeAt(i++) - 63; result |= (b & 0x1f) << shift; shift += 5; } while (b >= 0x20);
			lat += (result & 1) ? ~(result >> 1) : (result >> 1);
			shift = 0; result = 0;
			do { b = str.charCodeAt(i++) - 63; result |= (b & 0x1f) << shift; shift += 5; } while (b >= 0x20);
			lng += (result & 1) ? ~(result >> 1) : (result >> 1);
			pts.push([lat / 1e5, lng / 1e5]);
		}
		return pts;
	}

	/* ------------------------------------------------------------------ */
	/* Planner form                                                        */
	/* ------------------------------------------------------------------ */
	function Picker(root, opts) {
		var input = root.querySelector('.awtrip-pick-input');
		var list = root.querySelector('.awtrip-pick-list');
		var status = root.querySelector('.awtrip-pick-status');
		var picked = null;
		var box = el('div');

		function close() { list.hidden = true; }
		function setStatus(t) { status.textContent = t || ''; }

		function choose(p) {
			picked = p; input.value = p.name; saveRecent(p); close(); setStatus('');
			if (opts.onPick) opts.onPick(p);
		}
		function render(items) {
			list.innerHTML = '';
			if (!items.length) {
				setStatus(I.noPlaces + ' — ' + (I.noPlacesHint || ''));
				close(); return;
			}
			setStatus('');
			items.forEach(function (p) {
				var b = el('button', 'awtrip-pick-item', '<b>' + esc(p.name) + '</b>' +
					(p.state_region ? ' <span>' + esc(p.state_region) + '</span>' : '') +
					(p.country ? ' <i>' + esc(p.country) + '</i>' : ''));
				b.type = 'button';
				b.onclick = function () { choose(p); };
				list.appendChild(b);
			});
			list.hidden = false;
		}

		var search = debounce(function () {
			var q = input.value.trim();
			if (q.length < 3) { setStatus(''); close(); return; }
			setStatus(I.searching || '…');
			api('/places/search?q=' + encodeURIComponent(q)).then(function (d) { render(d.results || []); })
				.catch(function () { setStatus(I.tryAgain || 'Try again'); close(); });
		}, 300);

		input.addEventListener('input', function () { picked = null; if (opts.onClear) opts.onClear(); search(); });
		input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); search(); } });
		var sbtn = root.querySelector('.awtrip-pick-search');
		if (sbtn) sbtn.addEventListener('click', function () { search(); });
		document.addEventListener('mousedown', function (e) { if (!root.contains(e.target)) close(); });

		var near = root.querySelector('.awtrip-nearme');
		if (near) near.addEventListener('click', function () {
			if (!navigator.geolocation) { setStatus('Your browser cannot share your location.'); return; }
			setStatus(I.searching || '…');
			navigator.geolocation.getCurrentPosition(function (pos) {
				api('/places/reverse?lat=' + pos.coords.latitude + '&lng=' + pos.coords.longitude)
					.then(function (d) { if (!d.place) throw 0; choose(d.place); })
					.catch(function () { setStatus('Could not find a town near you. Please type one instead.'); });
			}, function () { setStatus('Location was blocked. Please type a town or postcode instead.'); });
		});

		return { get: function () { return picked; }, clear: function () { picked = null; input.value = ''; } };
	}

	function initPlanner() {
		var form = document.getElementById('awtrip-form');
		if (!form) return;
		var startPicker = Picker(form.querySelector('.awtrip-picker[data-role=start]'), {});
		var stopPicker = Picker(form.querySelector('.awtrip-picker[data-role=stop]'), { onPick: addStop });
		var stops = [];
		var ul = form.querySelector('.awtrip-stops');
		var maxNote = form.querySelector('.awtrip-stops-max');
		var status = form.querySelector('.awtrip-form-status');

		function renderStops() {
			ul.innerHTML = '';
			stops.forEach(function (p, i) {
				var li = el('li', 'awtrip-stop');
				li.innerHTML = '<span>' + esc(p.name) + (p.state_region ? ', ' + esc(p.state_region) : '') + '</span>';
				var b = el('button', 'awtrip-stop-x', '✕'); b.type = 'button';
				b.setAttribute('aria-label', 'Remove ' + p.name);
				b.onclick = function () { stops.splice(i, 1); stopPicker.clear(); renderStops(); };
				li.appendChild(b);
				ul.appendChild(li);
			});
			maxNote.hidden = stops.length < 8;
		}
		function addStop(p) {
			if (!p || stops.length >= 8) return;
			stops.push(p); stopPicker.clear(); renderStops();
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			status.textContent = '';
			var start = startPicker.get();
			if (!start) { status.textContent = I.needStart; return; }
			if (!stops.length) { status.textContent = I.needStop; return; }
			var pace = form.querySelector('input[name=awtrip_pace]:checked');
			var interests = Array.prototype.map.call(form.querySelectorAll('input[name=awtrip_interest]:checked'), function (c) { return c.value; });
			var payload = {
				start: start, stops: stops,
				days: parseInt(form.querySelector('.awtrip-days').value, 10) || 1,
				maxDriveHours: parseInt(form.querySelector('.awtrip-drive').value, 10) || 4,
				pace: pace ? pace.value : 'normal',
				interests: interests,
				autoOrder: form.querySelector('.awtrip-auto').checked
			};
			var btn = document.getElementById('awtrip-go');
			btn.disabled = true; status.textContent = I.building || '…';
			api('/plan', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
				.then(function (d) {
					try { if (d.edit_token) localStorage.setItem('awtrip-token-' + d.share_code, d.edit_token); } catch (x) { }
					window.location.href = d.url || ('/trip/' + d.share_code + '/');
				})
				.catch(function (err) { btn.disabled = false; status.textContent = err.message || (I.tryAgain || 'Try again'); });
		});

		renderStops();
	}

	/* ------------------------------------------------------------------ */
	/* Plan page                                                           */
	/* ------------------------------------------------------------------ */
	function initPlan() {
		var dataEl = document.getElementById('awtrip-plan-data');
		if (!dataEl) return;
		var state;
		try { state = JSON.parse(dataEl.textContent); } catch (e) { return; }
		var code = state.code;
		var maxDrive = state.maxDrive || 4;
		var history = [], future = [], MAXH = 10;
		var activeDay = 1;
		var token = null;
		try { token = localStorage.getItem('awtrip-token-' + code); } catch (e) { }
		var isOwner = !!token;

		var daysBox = document.querySelector('.awtrip-days');
		var daybar = document.querySelector('.awtrip-daybar');
		var summary = document.querySelector('.awtrip-summary');
		var editToggle = document.querySelector('.awtrip-edit-toggle');
		var editbar = document.querySelector('.awtrip-editbar');
		var saveStatus = document.querySelector('.awtrip-save-status');
		var mapEl = document.getElementById('awtrip-map');
		var editing = false;
		var map = null, layer = null, bounds = null;

		if (!isOwner && editToggle) editToggle.hidden = true;

		function dayHtml(d) {
			var h = '<h2>' + esc('Day ' + d.day) + '</h2>';
			h += '<p class="awtrip-day-meta">' + esc(fmtKm(d.total_distance_m)) + ' · ' + esc(fmtHrs(d.total_duration_s)) + ' driving · pace: ' + esc(d.pace) + '</p>';
			h += '<ol class="awtrip-legs">';
			(d.legs || []).forEach(function (leg) {
				var to = leg.toUrl
					? '<a class="awtrip-leg-to" href="' + esc(leg.toUrl) + '">' + esc(leg.toName) + '</a>'
					: '<span class="awtrip-leg-to">' + esc(leg.toName) + '</span>';
				h += '<li><span class="awtrip-dot"></span>' + to +
					(leg.source === 'estimate' ? '<span class="awtrip-est">estimate</span>' : '') +
					'<span class="awtrip-leg-from">from ' + esc(leg.fromName) + ' — ' + esc(fmtKm(leg.distance_m)) + ', ' + esc(fmtHrs(leg.duration_s)) + '</span></li>';
			});
			h += '</ol>';
			if ((d.attractions || []).length) {
				h += '<h3>Suggested stops along the way</h3><ul class="awtrip-attractions">';
				d.attractions.forEach(function (a) {
					var name = a.url
						? '<a class="awtrip-att-name" href="' + esc(a.url) + '">' + esc(a.name) + '</a>'
						: '<span class="awtrip-att-name">' + esc(a.name) + '</span>';
					h += '<li>' + name +
						(a.category ? '<span class="awtrip-att-cat">' + esc(a.category) + '</span>' : '') +
						'<span class="awtrip-att-why">' + esc(a.reason) +
						(a.detour_s != null ? ' · about ' + Math.round(a.detour_s / 60) + ' min detour' : '') + '</span></li>';
				});
				h += '</ul>';
			}
			if ((d.meals || []).length || (d.fuel || []).length) {
				h += '<h3>Meal and fuel suggestions</h3><ul class="awtrip-meals">';
				(d.meals || []).forEach(function (m) { h += '<li>☕ ' + esc(m.name) + ' — ' + esc(m.reason) + '</li>'; });
				(d.fuel || []).forEach(function (f) { h += '<li>⛽ ' + esc(f.name) + ' — ' + esc(f.reason) + '</li>'; });
				h += '</ul>';
			}
			h += '<div class="awtrip-edit"' + (editing ? '' : ' hidden') + ' data-day="' + d.day + '"><h3>Edit this day</h3><ul class="awtrip-edit-stops">';
			(d.stops || []).forEach(function (st) {
				h += '<li data-name="' + esc(st.name) + '"><span>' + esc(st.name) + '</span>' +
					'<button type="button" class="awtrip-move" data-dir="-1">↑ Move up</button>' +
					'<button type="button" class="awtrip-move" data-dir="1">↓ Move down</button>' +
					'<button type="button" class="awtrip-remove">Remove</button></li>';
			});
			h += '</ul></div>';
			return h;
		}

		function render() {
			var plan = state.plan;
			if (!daybar.querySelector('.awtrip-daytab[data-day="' + activeDay + '"]')) activeDay = 1;
			daysBox.innerHTML = plan.days.map(function (d, i) {
				return '<section class="awtrip-day" data-day="' + d.day + '"' + (d.day === activeDay ? '' : ' hidden') + '>' + dayHtml(d) + '</section>';
			}).join('');
			Array.prototype.forEach.call(daybar.querySelectorAll('.awtrip-daytab'), function (b) {
				b.classList.toggle('on', +b.dataset.day === activeDay);
			});
			var s = plan.summary;
			if (summary) summary.innerHTML = '<span>' + esc(fmtKm(s.total_distance_m)) + ' total</span><span>' + esc(fmtHrs(s.total_duration_s)) + ' driving</span><span>' + s.days + ' day' + (s.days > 1 ? 's' : '') + '</span>';
			if (editbar) {
				editbar.hidden = !editing;
				editbar.querySelector('.awtrip-undo').disabled = history.length === 0;
				editbar.querySelector('.awtrip-redo').disabled = future.length === 0;
			}
			drawMap();
		}

		function drawMap() {
			if (!mapEl) return;
			var d = state.plan.days.filter(function (x) { return x.day === activeDay; })[0];
			if (!d) return;
			loadLeaflet(function () {
				if (!map) {
					map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true });
					L.tileLayer(S.tileUrl || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' }).addTo(map);
					layer = L.layerGroup().addTo(map);
				}
				layer.clearLayers();
				var pts = [];
				var first = d.legs && d.legs[0];
				if (first) pts.push([first.fromLat, first.fromLng]);
				(d.legs || []).forEach(function (leg) {
					if (leg.geometry) {
						var dec = decodePolyline(leg.geometry);
						if (dec.length > 1) { L.polyline(dec, { color: '#0288D1', weight: 4, opacity: 0.8 }).addTo(layer); dec.forEach(function (p) { pts.push(p); }); }
					}
				});
				var n = 1;
				if (first) { L.marker([first.fromLat, first.fromLng], { icon: pin(n++) }).addTo(layer); }
				(d.stops || []).forEach(function (s) {
					if (!s || s.latitude == null) return;
					var m = L.marker([s.latitude, s.longitude], { icon: pin(n++) }).addTo(layer);
					m.bindPopup('<b>' + esc(s.name) + '</b><br>Stop on your plan');
					pts.push([s.latitude, s.longitude]);
				});
				if (pts.length) map.fitBounds(pts, { padding: [30, 30] });
			});
		}
		function pin(n) {
			return L.divIcon({ className: '', html: '<div style="width:28px;height:28px;border-radius:50%;background:#1B5E20;color:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.35)">' + n + '</div>', iconSize: [28, 28], iconAnchor: [14, 14] });
		}

		function pushHistory() { history.push(JSON.stringify(state.plan)); if (history.length > MAXH) history.shift(); future = []; }

		function applyDays(days) {
			pushHistory();
			var next = JSON.parse(JSON.stringify(state.plan));
			next.days = days;
			state.plan = next;
			render();
			saveStatus.textContent = 'Recalculating…';
			api('/plan/edit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ plan: next }) })
				.then(function (d) { if (d.plan) { state.plan = d.plan; render(); } })
				.catch(function () { })
				.then(function () {
					saveStatus.textContent = '';
					if (isOwner) {
						saveStatus.textContent = 'Saving changes…';
						api('/trips/' + code + '/update', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ plan: state.plan, edit_token: token }) })
							.catch(function () { }).then(function () { saveStatus.textContent = ''; });
					}
				});
		}

		function mutate(fn) {
			if (!isOwner) return;
			var days = JSON.parse(JSON.stringify(state.plan.days));
			var d = days.filter(function (x) { return x.day === activeDay; })[0];
			if (!d || !fn(d, days)) return;
			applyDays(days);
		}

		daysBox.addEventListener('click', function (e) {
			var li = e.target.closest('li[data-name]');
			if (!li) return;
			var name = li.getAttribute('data-name');
			if (e.target.classList.contains('awtrip-move')) {
				var dir = +e.target.dataset.dir;
				mutate(function (d) {
					var i = d.stops.findIndex(function (s) { return s.name === name; });
					var j = i + dir; if (i < 0 || j < 0 || j >= d.stops.length) return false;
					var t = d.stops[i]; d.stops[i] = d.stops[j]; d.stops[j] = t; return true;
				});
			} else if (e.target.classList.contains('awtrip-remove')) {
				mutate(function (d) {
					var len = d.stops.length;
					d.stops = d.stops.filter(function (s) { return s.name !== name; });
					return d.stops.length !== len;
				});
			}
		});

		if (daybar) daybar.addEventListener('click', function (e) {
			var b = e.target.closest('.awtrip-daytab'); if (!b) return;
			activeDay = +b.dataset.day; render();
		});

		if (editToggle) editToggle.addEventListener('click', function () {
			editing = !editing;
			editToggle.textContent = editing ? 'Done editing' : 'Edit plan';
			render();
		});

		if (editbar) editbar.addEventListener('click', function (e) {
			if (e.target.classList.contains('awtrip-undo') && history.length) {
				future.push(JSON.stringify(state.plan)); state.plan = JSON.parse(history.pop()); render();
			} else if (e.target.classList.contains('awtrip-redo') && future.length) {
				history.push(JSON.stringify(state.plan)); state.plan = JSON.parse(future.shift()); render();
			} else if (e.target.classList.contains('awtrip-fix')) {
				pushHistory();
				api('/plan/edit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ plan: state.plan, action: 'rebalance' }) })
					.then(function (d) { if (d.plan) { state.plan = d.plan; render(); } }).catch(function () { });
			}
		});

		var shareBtn = document.querySelector('.awtrip-share');
		if (shareBtn) shareBtn.addEventListener('click', function () {
			var url = location.href;
			if (navigator.share) { navigator.share({ title: document.title, url: url }).catch(function () { }); return; }
			if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { shareBtn.textContent = I.copied || 'Link copied'; setTimeout(function () { shareBtn.textContent = 'Share'; }, 2500); });
		});
		var printBtn = document.querySelector('.awtrip-print');
		if (printBtn) printBtn.addEventListener('click', function () { window.print(); });

		render();
	}

	/* ------------------------------------------------------------------ */
	/* Feedback forms (lazy Turnstile is handled by the site's antispam)   */
	/* ------------------------------------------------------------------ */
	function initFeedback() {
		document.querySelectorAll('.awtrip-feedback').forEach(function (form) {
			var msg = form.querySelector('.awtrip-fb-msg');
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var body = {
					type: (form.querySelector('input[name=awtrip_type]:checked') || { value: 'problem' }).value,
					message: form.querySelector('textarea[name=awtrip_message]').value,
					email: form.querySelector('input[name=awtrip_email]').value,
					page_url: form.querySelector('input[name=awtrip_page_url]').value,
					awtrip_hp: form.querySelector('input[name=awtrip_hp]').value
				};
				var ts = form.querySelector('input[name="cf-turnstile-response"]');
				if (ts) body['cf-turnstile-response'] = ts.value;
				var btn = form.querySelector('button[type=submit]');
				btn.disabled = true; msg.textContent = 'Sending…';
				api('/feedback', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
					.then(function () { msg.textContent = I.footThanks || 'Thanks, we got it'; msg.className = 'awtrip-fb-msg ok'; form.querySelector('textarea[name=awtrip_message]').value = ''; })
					.catch(function (err) { msg.textContent = err.message || I.footError || 'Sorry, sending failed. Please try again.'; msg.className = 'awtrip-fb-msg err'; })
					.then(function () { btn.disabled = false; });
			});
		});
	}

	function start() { if (view === 'planner') initPlanner(); else if (view === 'plan') initPlan(); initFeedback(); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
