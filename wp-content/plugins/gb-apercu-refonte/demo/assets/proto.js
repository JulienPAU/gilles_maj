/* MAQUETTE de refonte (jetable) : en-tête, pied de page, visionneuse et barre de bascule des variantes.
   Chaque page déclare window.VARIANTES = [{ cle, nom, note, rendu() }] puis appelle Proto.demarrer('page'). */
(function () {
	'use strict';

	const P = window.GB.projets;
	const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	const params = () => new URLSearchParams(location.search);

	const Proto = {
		esc,
		P,
		projet: (slug) => P.find((p) => p.slug === slug),
		metier: (m) => P.filter((p) => p.metier === m),
		numero: (p) => String(P.indexOf(p) + 1).padStart(2, '0'),
		etiquette: (p) => window.GB.etiquettes[p.slug] || p.title,
		lienProjet: (p) => 'projet.html?p=' + p.slug,
		lienMetier: (m, f) => 'categorie.html?cat=' + m + (f ? '&f=' + f : ''),
		img: (p, i) => (p.img[i || 0] || p.img[0])[0],
		paysage: (p, i) => { const im = p.img[i || 0]; return im && im[1] >= im[2]; },
		// Première image paysage (ou portrait) d'un projet, pour choisir la bonne couverture selon la case.
		imgForme: (p, forme) => {
			const im = p.img.find((x) => (forme === 'portrait' ? x[2] > x[1] : x[1] >= x[2])) || p.img[0];
			return im[0];
		},
		nomMetier: (m) => ({ photographie: 'Photographie', graphisme: 'Graphisme', illustration: 'Illustration' }[m]),
		theme: (p) => (p.sous.includes('illustration') ? 'Illustration' : p.metier === 'graphisme' ? 'Graphisme' : 'Photographie'),
		nomSous: (s) => ({ sport: 'Sport', hospitalite: 'Hospitalité', illustration: 'Illustration' }[s] || s),
		param: (k) => params().get(k),
	};

	const cadenas = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';

	// Menu déroulant : chaque sous-entrée ouvre la page du métier avec le bon filtre déjà choisi.
	function deroulant(m, nom, sous, cur) {
		return '<div class="deroulant"><a href="' + Proto.lienMetier(m) + '"' + cur(m) + ' aria-haspopup="true">' + nom + '</a><ul>'
			+ sous.map(([f, n]) => '<li><a href="' + Proto.lienMetier(m, f) + '">' + n + '</a></li>').join('') + '</ul></div>';
	}

	function entete(page) {
		const cur = (k) => (k === page ? ' aria-current="page"' : '');
		return '<header class="entete"><div class="wrap entete__in">'
			+ '<a class="entete__logo" href="accueil.html"><img src="/wp-content/uploads/2025/02/SWGB_logotype-3.png" alt="Gilles Brayé, accueil" width="190" height="45"></a>'
			+ '<button class="entete__burger" type="button" aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>'
			+ '<nav class="entete__nav" aria-label="Menu principal"><div class="entete__gauche">'
			+ deroulant('photographie', 'Photographie', [['sport', 'Sports'], ['hospitalite', 'Hospitalité'], ['corporate', 'Corporate'], ['mariage', 'Mariage'], ['culture', 'Culture']], cur)
			+ deroulant('graphisme', 'Graphisme', [['affiches', 'Affiches'], ['supports-evenementiels', 'Événementiel'], ['reseaux-sociaux', 'Réseaux sociaux'], ['courir-en-alsace', 'Édition'], ['gribouillages', 'Illustration']], cur)
			+ '<a href="apropos.html"' + cur('apropos') + '>Qui suis-je ?</a>'
			+ '</div><div class="entete__droite"><a class="prive" href="/galerie-privee/">' + cadenas + 'Galerie privée</a>'
			+ '<a class="contact" href="contact.html"' + cur('contact') + '>Contact</a>'
			+ '</div></nav></div></header>';
	}

	function pied() {
		const c = window.GB.contact;
		return '<footer class="pied"><div class="wrap pied__in">'
			+ '<div><h2>Gilles Brayé</h2><p>Photographe, graphiste et illustrateur.<br>Spécialisé dans la création de visuels destinés à la promotion. ' + esc(c.lieu.replace('à ', 'À ')) + '.</p></div>'
			+ '<ul><li><a href="tel:' + c.tel.replace(/\s/g, '') + '">' + c.tel + '</a></li><li><a href="mailto:' + c.mail + '">' + c.mail + '</a></li></ul>'
			+ '<ul><li><a href="' + Proto.lienMetier('photographie') + '">Photographie</a></li><li><a href="' + Proto.lienMetier('graphisme') + '">Graphisme</a></li><li><a href="apropos.html">Qui suis-je ?</a></li><li><a href="/galerie-privee/">Galerie privée</a></li></ul>'
			+ '</div></footer>';
	}

	/* Formulaire de contact de la maquette : rien n'est envoyé. */
	Proto.formulaire = function () {
		const choix = ['Photographie', 'Graphisme', 'Illustration', 'Autre'].map((c) => '<label><input type="radio" name="type" value="' + c + '"><span>' + c + '</span></label>').join('');
		return '<form class="form" onsubmit="event.preventDefault(); this.querySelector(\'.note\').textContent = \'Maquette : rien n’a été envoyé.\';">'
			+ '<div class="deux"><label>Nom<input name="nom" autocomplete="name" required></label><label>E-mail<input type="email" name="email" autocomplete="email" required></label></div>'
			+ '<fieldset><legend>Votre projet concerne</legend><div class="choix">' + choix + '</div></fieldset>'
			+ '<label>Message<textarea name="message" required></textarea></label>'
			+ '<button class="bouton" type="submit">Envoyer le message</button><p class="note">Vos coordonnées servent uniquement à vous répondre.</p></form>';
	};

	/* Visionneuse : Proto.visionneuse([src...], index) */
	let lb, lbImgs = [], lbI = 0;
	function lbMontrer() {
		lb.querySelector('.lb__img').src = lbImgs[lbI];
		lb.querySelector('.lb__compte').textContent = (lbI + 1) + ' / ' + lbImgs.length;
	}
	// Zone réellement occupée par l'image (object-fit: contain laisse des bandes vides autour).
	function dansImage(img, e) {
		const b = img.getBoundingClientRect(), cs = getComputedStyle(img);
		const pl = parseFloat(cs.paddingLeft), pr = parseFloat(cs.paddingRight), pt = parseFloat(cs.paddingTop);
		const w = b.width - pl - pr, h = b.height - pt, k = Math.min(w / img.naturalWidth, h / img.naturalHeight);
		const x0 = b.left + pl + (w - img.naturalWidth * k) / 2, y0 = b.top + pt + (h - img.naturalHeight * k) / 2;
		return e.clientX >= x0 && e.clientX <= x0 + img.naturalWidth * k && e.clientY >= y0 && e.clientY <= y0 + img.naturalHeight * k;
	}
	Proto.visionneuse = function (imgs, i) {
		if (!lb) {
			lb = document.createElement('div');
			lb.className = 'lb';
			lb.setAttribute('role', 'dialog');
			lb.setAttribute('aria-label', 'Visionneuse');
			lb.innerHTML = '<img class="lb__img" alt=""><button class="lb__prec" type="button" aria-label="Photo précédente">←</button><button class="lb__suiv" type="button" aria-label="Photo suivante">→</button><div class="lb__barre"><span class="lb__compte"></span><button class="lb__fermer" type="button" aria-label="Fermer">×</button></div>';
			document.body.appendChild(lb);
			lb.querySelector('.lb__prec').onclick = () => { lbI = (lbI - 1 + lbImgs.length) % lbImgs.length; lbMontrer(); };
			lb.querySelector('.lb__suiv').onclick = () => { lbI = (lbI + 1) % lbImgs.length; lbMontrer(); };
			lb.querySelector('.lb__fermer').onclick = () => lb.classList.remove('ouvert');
			// Un clic à côté de l'image ferme aussi la visionneuse.
			lb.addEventListener('click', (e) => { if (e.target === lb || (e.target.classList.contains('lb__img') && !dansImage(e.target, e))) lb.classList.remove('ouvert'); });
			document.addEventListener('keydown', (e) => {
				if (!lb.classList.contains('ouvert')) return;
				if (e.key === 'Escape') lb.classList.remove('ouvert');
				if (e.key === 'ArrowLeft') lb.querySelector('.lb__prec').click();
				if (e.key === 'ArrowRight') lb.querySelector('.lb__suiv').click();
			}, true);
		}
		lbImgs = imgs;
		lbI = i || 0;
		lbMontrer();
		lb.classList.add('ouvert');
		lb.querySelector('.lb__fermer').focus();
	};

	/* Barre de bascule : ?variant=A|B|C, flèches ← → (sauf dans un champ). */
	Proto.demarrer = function (page) {
		const V = window.VARIANTES;
		document.body.insertAdjacentHTML('afterbegin', entete(page === 'categorie' ? (Proto.param('cat') || 'photographie') : page));
		document.body.insertAdjacentHTML('beforeend', pied());
		const main = document.getElementById('page');
		// Mode démo (extension gb-apercu-refonte) : parcours retenu seulement, pas de barre des variantes, bandeau « aperçu ».
		const demo = !!window.GB_DEMO;
		const barre = document.createElement('div');
		barre.className = 'proto';
		barre.innerHTML = '<a href="index.html" title="Sommaire des maquettes">☰</a><button type="button" data-d="-1" aria-label="Variante précédente">←</button><span class="proto__nom" aria-live="polite"></span><button type="button" data-d="1" aria-label="Variante suivante">→</button>';
		// target="_top" : quitte aussi le cadre de la page d'admin quand la démo y est affichée.
		if (demo) document.body.insertAdjacentHTML('beforeend', '<div class="demo-bandeau"><span>Maquette de refonte · aperçu, non fonctionnel</span><a href="/wp-admin/" target="_top">← Retour à l’admin</a></div>');
		else document.body.appendChild(barre);

		const burger = document.querySelector('.entete__burger');
		burger.onclick = () => {
			const o = document.querySelector('.entete').classList.toggle('ouvert');
			burger.setAttribute('aria-expanded', o);
		};

		function afficher(cle) {
			const v = V.find((x) => x.cle === cle) || V[0];
			main.className = 'page page--' + page + ' v' + v.cle;
			main.innerHTML = v.rendu();
			if (v.apres) v.apres(main);
			barre.querySelector('.proto__nom').innerHTML = v.cle + ' · ' + esc(v.nom) + '<small>' + (V.indexOf(v) + 1) + ' sur ' + V.length + ' · ' + esc(v.note || '') + '</small>';
			document.title = demo ? 'Aperçu de la refonte · Gilles Brayé' : 'Maquette ' + page + ' ' + v.cle + ' · ' + v.nom;
			return v;
		}
		// Parcours retenu par Julien le 13/12/2026 : variante affichée quand l'adresse n'en précise pas.
		const CHOIX = { accueil: 'D', categorie: 'C', projet: 'C', apropos: 'B', contact: 'A' };
		const defaut = V.some((x) => x.cle === CHOIX[page]) ? CHOIX[page] : V[0].cle;
		function aller(d) {
			const cur = V.findIndex((x) => x.cle === (Proto.param('variant') || defaut));
			const v = V[(cur + d + V.length) % V.length];
			const q = params();
			q.set('variant', v.cle);
			history.replaceState(null, '', '?' + q.toString());
			afficher(v.cle);
			window.scrollTo(0, 0);
		}
		if (demo) { afficher(defaut); return; }
		barre.querySelectorAll('[data-d]').forEach((b) => (b.onclick = () => aller(+b.dataset.d)));
		document.addEventListener('keydown', (e) => {
			// Les flèches servent aux images quand la page a sa propre visionneuse (data-fleches).
			if (e.target.closest('input, textarea, select, [contenteditable]') || (lb && lb.classList.contains('ouvert')) || document.querySelector('[data-fleches]')) return;
			if (e.key === 'ArrowLeft') aller(-1);
			if (e.key === 'ArrowRight') aller(1);
		});
		afficher(Proto.param('variant') || defaut);
	};

	window.Proto = Proto;
})();
