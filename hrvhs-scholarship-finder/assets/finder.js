/* HRVHS Scholarship Finder front-end.
 * Reads the cached sheet data injected by the shortcode (#hrvhs-sf-data)
 * and renders a filterable card grid with an English/Spanish toggle.
 * All data is inserted with textContent, so nothing typed into the
 * spreadsheet can inject HTML.
 */
(function () {
  "use strict";

  var root = document.querySelector("[data-hrvhs-sf]");
  var dataEl = document.getElementById("hrvhs-sf-data");
  if (!root || !dataEl) return;

  var payload;
  try {
    payload = JSON.parse(dataEl.textContent);
  } catch (e) {
    return;
  }
  var ITEMS = payload.items || [];
  var CATEGORIES = payload.categories || [];
  if (!ITEMS.length) return;

  /* ------------------------------------------------------------------
   * Translations. UI strings are complete in both languages. Tags come
   * from the sheet, so Spanish display names live in TAG_ES below —
   * unknown tags fall back to their English sheet value. Notes use the
   * sheet's optional "Notes (ES)" column when it exists.
   * ---------------------------------------------------------------- */
  var STRINGS = {
    en: {
      filter: "Filter", reset: "Reset all", search: "Search",
      searchPh: "Name, topic, keyword…",
      headedTo: "After high school, I’m headed to…",
      anyPath: "Any path", fourYear: "A 4-year college", tradePath: "Trade / vocational / 2-year",
      myGpa: "My GPA", gpaHint: "Hides scholarships you fall short of",
      needPaperwork: "Financial-need paperwork",
      needAny: "Doesn’t matter", needFiled: "I’ve filed FAFSA/ORSAA", needSkip: "Only ones that skip it",
      noEssayOnly: "Only show scholarships with no essay",
      essayFocus: "Essay prompt focus", partner: "Funding partner",
      interests: "Interests & eligibility",
      moreInterests: "+ Show more interests", fewerInterests: "− Show fewer interests",
      sort: "Sort", sortAmount: "Award amount, high to low", sortAwards: "Most awards given", sortAz: "Name, A–Z",
      ofScholarships: function (n, total) { return [String(n), " of " + total + " scholarships"]; },
      degAny: "Any degree path", degFour: "4-year only", degTrade: "Trade / 2-year only",
      noGpaMin: "No GPA minimum", gpaPlus: function (g) { return g + "+ GPA"; },
      fafsaReq: "FAFSA/ORSAA required",
      noEssay: "No essay", essaySee: "Essay: see page", essayOf: function (e) { return e + " essay"; },
      multiYear: "Multi-year",
      awards: function (a) { return a === "1" ? "1 award" : a + " awards"; },
      amountVaries: "Amount varies",
      viewApply: "View & apply →",
      emptyTitle: "No scholarships match yet",
      emptyBody: "Try loosening a filter — GPA and financial-need paperwork narrow the list the most.",
      emptyReset: "Reset all filters",
      gpaLe: function (g) { return "GPA ≤ " + g; },
      requiresFafsa: "Requires FAFSA/ORSAA", skipsFafsa: "Skips FAFSA/ORSAA",
      noEssayPill: "No essay only",
      removeFilter: function (l) { return "Remove filter: " + l; },
      footer: function (d) { return "Scholarship data last updated from the program spreadsheet on " + d + ". Always verify details on each scholarship’s own page."; },
      catName: function (c) { return c; }
    },
    es: {
      filter: "Filtrar", reset: "Restablecer todo", search: "Buscar",
      searchPh: "Nombre, tema, palabra clave…",
      headedTo: "Después de la preparatoria, planeo…",
      anyPath: "Cualquier camino", fourYear: "Universidad de 4 años", tradePath: "Técnica / vocacional / 2 años",
      myGpa: "Mi GPA", gpaHint: "Oculta las becas cuyo requisito no cumples",
      needPaperwork: "Trámites de necesidad económica",
      needAny: "No importa", needFiled: "Ya presenté FAFSA/ORSAA", needSkip: "Solo las que no lo piden",
      noEssayOnly: "Mostrar solo becas sin ensayo",
      essayFocus: "Tema del ensayo", partner: "Organización patrocinadora",
      interests: "Intereses y elegibilidad",
      moreInterests: "+ Ver más intereses", fewerInterests: "− Ver menos intereses",
      sort: "Ordenar", sortAmount: "Monto, de mayor a menor", sortAwards: "Más becas otorgadas", sortAz: "Nombre, A–Z",
      ofScholarships: function (n, total) { return [String(n), " de " + total + " becas"]; },
      degAny: "Cualquier tipo de estudios", degFour: "Solo universidad de 4 años", degTrade: "Solo técnica / 2 años",
      noGpaMin: "Sin GPA mínimo", gpaPlus: function (g) { return "GPA " + g + "+"; },
      fafsaReq: "Requiere FAFSA/ORSAA",
      noEssay: "Sin ensayo", essaySee: "Ensayo: ver página", essayOf: function (e) { return "Ensayo: " + e; },
      multiYear: "Renovable (varios años)",
      awards: function (a) { return a === "1" ? "1 beca" : a + " becas"; },
      amountVaries: "Monto variable",
      viewApply: "Ver y solicitar →",
      emptyTitle: "Ninguna beca coincide todavía",
      emptyBody: "Prueba quitar algún filtro — el GPA y los trámites de necesidad económica son los que más reducen la lista.",
      emptyReset: "Restablecer filtros",
      gpaLe: function (g) { return "GPA ≤ " + g; },
      requiresFafsa: "Requiere FAFSA/ORSAA", skipsFafsa: "Sin FAFSA/ORSAA",
      noEssayPill: "Solo sin ensayo",
      removeFilter: function (l) { return "Quitar filtro: " + l; },
      footer: function (d) { return "Datos de becas actualizados desde la hoja de cálculo del programa el " + d + ". Verifica siempre los detalles en la página de cada beca."; },
      catName: function (c) { return "Becas " + c.replace(/\s*scholarships\s*$/i, ""); }
    }
  };

  /* Spanish display names for tag values that appear in the sheet's Tags
   * column. Keys are lowercase. Tags not listed here show in English. */
  var TAG_ES = {
    "community service": "Servicio comunitario",
    "volunteer": "Voluntariado",
    "service / volunteering essay prompt": "Ensayo de servicio / voluntariado",
    "agriculture": "Agricultura",
    "area of study: agriculture": "Área de estudio: agricultura",
    "health & medical": "Salud y medicina",
    "medical": "Medicina",
    "medical, health & human services": "Medicina, salud y servicios humanos",
    "stem / health / medical": "STEM / salud / medicina",
    "area of study: stem / health / medical": "Área de estudio: STEM / salud / medicina",
    "stem": "STEM",
    "area of study: education": "Área de estudio: educación",
    "education": "Educación",
    "business": "Negocios",
    "area of study: miscellaneous": "Área de estudio: varios",
    "music & arts": "Música y artes",
    "performing arts": "Artes escénicas",
    "sports / athletes": "Deportes / atletas",
    "athletics": "Deportes",
    "sports": "Deportes",
    "women": "Mujeres",
    "scholarships for women": "Becas para mujeres",
    "female": "Mujeres",
    "first generation": "Primera generación universitaria",
    "first generation college student": "Primera generación universitaria",
    "first-generation college": "Primera generación universitaria",
    "student & family employment": "Empleo del estudiante o la familia",
    "family employment": "Empleo familiar",
    "employment": "Empleo",
    "student / family membership": "Membresía del estudiante o la familia",
    "student leadership": "Liderazgo estudiantil",
    "local community ties": "Vínculos con la comunidad local",
    "club / membership required": "Requiere membresía de club",
    "or / wa school": "Escuela en OR / WA",
    "or/wa college required": "Universidad en OR / WA",
    "esl": "ESL (inglés como segundo idioma)",
    "languages & esl": "Idiomas y ESL",
    "immigrant / refugee": "Inmigrante / refugiado",
    "esl / immigrant or refugee": "Inmigrante / refugiado / ESL",
    "veteran": "Veteranos / familia militar",
    "veteran / military family": "Veteranos / familia militar",
    "first responder": "Servicios de emergencia",
    "fire, ems": "Bomberos / emergencias médicas",
    "trades & automotive": "Oficios y automotriz",
    "automotive": "Automotriz",
    "spanish": "Español",
    "bilingual / spanish": "Bilingüe / español",
    "writing": "Escritura",
    "mental health": "Salud mental",
    "peace & justice": "Paz y justicia",
    "nursing": "Enfermería",
    "goals": "Metas",
    "rotary": "Rotary",
    "black, biracial, multiracial": "Estudiantes afroamericanos, birraciales o multirraciales",
    "immigration": "Inmigración",
    "wrestling": "Lucha",
    "swim team or water polo": "Natación o waterpolo",
    "softball, baseball, basketball": "Sóftbol, béisbol, básquetbol",
    "track, cross country": "Atletismo, campo traviesa",
    "forestry": "Silvicultura",
    "parkdale": "Parkdale",
    "mosier": "Mosier",
    "mid-valley": "Mid-Valley",
    "cascade locks": "Cascade Locks"
  };

  var ESSAY_ES = {
    "goals": "Metas", "service": "Servicio", "personal growth": "Crecimiento personal",
    "athletics": "Deportes", "music & arts": "Música y artes", "music and arts": "Música y artes",
    "agriculture": "Agricultura", "rotary": "Rotary", "college essay": "Ensayo universitario",
    "no essay": "Sin ensayo"
  };

  var lang = payload.default_lang === "es" ? "es" : "en";
  try {
    var saved = window.localStorage.getItem("hrvhs_sf_lang");
    if (saved === "en" || saved === "es") lang = saved;
  } catch (e) { /* storage unavailable — keep default */ }

  function t(key) { return STRINGS[lang][key]; }
  function tagLabel(tag) {
    if (lang === "es") {
      var hit = TAG_ES[tag.toLowerCase()];
      if (hit) return hit;
    }
    return tag;
  }
  function essayLabel(e) {
    if (lang === "es") {
      var hit = ESSAY_ES[e.toLowerCase()];
      if (hit) return hit;
    }
    return e;
  }

  /* ------------------------------------------------------------------ */
  var CAT_COLORS = ["#12283f", "#2f7d90", "#c9861f", "#4c7a4f", "#8a5a6b", "#5b5f8f", "#7a6248"];
  function catColor(cat) {
    var i = CATEGORIES.indexOf(cat);
    return CAT_COLORS[(i < 0 ? 0 : i) % CAT_COLORS.length];
  }

  var tagCounts = {};
  var essaySet = {};
  ITEMS.forEach(function (it) {
    (it.tags || []).forEach(function (tg) { tagCounts[tg] = (tagCounts[tg] || 0) + 1; });
    var e = it.essay || "";
    if (e && e !== "No Essay" && e !== "Not specified") {
      e.split(",").forEach(function (part) {
        part = part.trim();
        if (part) essaySet[part] = true;
      });
    }
  });
  var ALL_TAGS = Object.keys(tagCounts).sort(function (a, b) { return tagCounts[b] - tagCounts[a]; });
  var TAGS_PRIMARY = ALL_TAGS.slice(0, 12);
  var TAGS_EXTRA = ALL_TAGS.slice(12);
  var ESSAY_FOCI = Object.keys(essaySet).sort();

  var state = {
    q: "", degree: "all", gpa: null, fafsa: "all",
    noEssay: false, essayFoci: [], cats: [], tags: [], sort: "amount-desc",
    tagsOpen: false
  };

  /* ---------- tiny DOM helpers ---------- */
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
  }
  function toggleIn(list, v) {
    var i = list.indexOf(v);
    if (i === -1) list.push(v); else list.splice(i, 1);
  }

  function degreeLabel(d) {
    if (d === "four") return t("degFour");
    if (d === "trade") return t("degTrade");
    return t("degAny");
  }

  function matches(it) {
    if (state.q) {
      var hay = (it.name + " " + (it.notes || "") + " " + (it.notes_es || "") + " " + (it.tags || []).join(" ") + " " + (it.tags || []).map(tagLabel).join(" ") + " " + it.category).toLowerCase();
      if (hay.indexOf(state.q.toLowerCase()) === -1) return false;
    }
    if (state.degree !== "all" && it.degree !== "any" && it.degree !== state.degree) return false;
    if (state.gpa !== null && !isNaN(state.gpa) && it.gpa !== null && it.gpa > state.gpa) return false;
    if (state.fafsa === "yes" && !it.fafsa) return false;
    if (state.fafsa === "no" && it.fafsa) return false;
    if (state.noEssay && it.essay !== "No Essay") return false;
    if (state.essayFoci.length) {
      var hit = state.essayFoci.some(function (f) { return (it.essay || "").indexOf(f) !== -1; });
      if (!hit) return false;
    }
    if (state.cats.length && state.cats.indexOf(it.category) === -1) return false;
    if (state.tags.length) {
      var all = state.tags.every(function (tg) { return (it.tags || []).indexOf(tg) !== -1; });
      if (!all) return false;
    }
    return true;
  }

  function awardsNum(s) {
    var m = String(s || "").match(/\d+/g);
    return m ? Math.max.apply(null, m.map(Number)) : 0;
  }
  function sortItems(arr) {
    arr = arr.slice();
    if (state.sort === "amount-desc") {
      arr.sort(function (a, b) { return (b.amount_sort || -1) - (a.amount_sort || -1); });
    } else if (state.sort === "awards-desc") {
      arr.sort(function (a, b) { return awardsNum(b.awards) - awardsNum(a.awards); });
    } else {
      arr.sort(function (a, b) { return a.name.localeCompare(b.name); });
    }
    return arr;
  }

  /* ------------------------------------------------------------------
   * The whole UI is rebuilt by buildUI(); switching language re-runs it
   * with the same filter state.
   * ---------------------------------------------------------------- */
  var refs = {};

  function buildUI() {
    root.textContent = "";
    root.setAttribute("lang", lang);

    var layout = el("div", "sf-layout");
    var rail = el("aside", "sf-filters");
    var main = el("main", "sf-main");
    layout.appendChild(rail);
    layout.appendChild(main);
    root.appendChild(layout);

    /* rail head */
    var railHead = el("div", "sf-filters-head");
    railHead.appendChild(el("h2", null, t("filter")));
    var resetBtn = el("button", "sf-reset", t("reset"));
    resetBtn.type = "button";
    resetBtn.addEventListener("click", resetAll);
    railHead.appendChild(resetBtn);
    rail.appendChild(railHead);

    function group(labelText) {
      var g = el("div", "sf-group");
      g.appendChild(el("span", "sf-label", labelText));
      rail.appendChild(g);
      return g;
    }

    refs.searchInput = el("input", "sf-search");
    refs.searchInput.type = "text";
    refs.searchInput.placeholder = t("searchPh");
    refs.searchInput.value = state.q;
    refs.searchInput.addEventListener("input", function () { state.q = refs.searchInput.value; render(); });
    group(t("search")).appendChild(refs.searchInput);

    function segmented(labelText, key, options) {
      var wrap = el("div", "sf-seg");
      options.forEach(function (opt) {
        var b = el("button", state[key] === opt.val ? "is-active" : "");
        b.type = "button";
        b.setAttribute("data-val", opt.val);
        b.appendChild(el("span", null, opt.label));
        b.appendChild(el("span", "sf-count", ""));
        b.addEventListener("click", function () {
          state[key] = opt.val;
          wrap.querySelectorAll("button").forEach(function (x) {
            x.classList.toggle("is-active", x.getAttribute("data-val") === opt.val);
          });
          render();
        });
        wrap.appendChild(b);
      });
      group(labelText).appendChild(wrap);
      return wrap;
    }

    refs.degreeSeg = segmented(t("headedTo"), "degree", [
      { val: "all", label: t("anyPath") },
      { val: "four", label: t("fourYear") },
      { val: "trade", label: t("tradePath") }
    ]);

    var gpaGroup = group(t("myGpa"));
    var gpaRow = el("div", "sf-gpa-row");
    refs.gpaInput = el("input", "sf-gpa-input");
    refs.gpaInput.type = "number"; refs.gpaInput.min = "0"; refs.gpaInput.max = "4"; refs.gpaInput.step = "0.05"; refs.gpaInput.placeholder = "3.20";
    if (state.gpa !== null && !isNaN(state.gpa)) refs.gpaInput.value = String(state.gpa);
    refs.gpaInput.addEventListener("input", function () {
      state.gpa = refs.gpaInput.value === "" ? null : parseFloat(refs.gpaInput.value);
      render();
    });
    gpaRow.appendChild(refs.gpaInput);
    gpaRow.appendChild(el("span", "sf-gpa-hint", t("gpaHint")));
    gpaGroup.appendChild(gpaRow);

    refs.fafsaSeg = segmented(t("needPaperwork"), "fafsa", [
      { val: "all", label: t("needAny") },
      { val: "yes", label: t("needFiled") },
      { val: "no", label: t("needSkip") }
    ]);

    var essayCheckGroup = el("div", "sf-group");
    var checkLabel = el("label", "sf-check");
    refs.noEssayCheck = el("input");
    refs.noEssayCheck.type = "checkbox";
    refs.noEssayCheck.checked = state.noEssay;
    refs.noEssayCheck.addEventListener("change", function () { state.noEssay = refs.noEssayCheck.checked; render(); });
    checkLabel.appendChild(refs.noEssayCheck);
    checkLabel.appendChild(el("span", null, t("noEssayOnly")));
    essayCheckGroup.appendChild(checkLabel);
    rail.appendChild(essayCheckGroup);

    function chipCloud(container, values, list, labelFn) {
      values.forEach(function (v) {
        var c = el("button", "sf-chip" + (list.indexOf(v) !== -1 ? " is-active" : ""), labelFn(v));
        c.type = "button";
        c.setAttribute("data-val", v);
        c.addEventListener("click", function () {
          toggleIn(list, v);
          c.classList.toggle("is-active", list.indexOf(v) !== -1);
          render();
        });
        container.appendChild(c);
      });
    }

    if (ESSAY_FOCI.length) {
      var essayWrap = el("div", "sf-chips");
      chipCloud(essayWrap, ESSAY_FOCI, state.essayFoci, essayLabel);
      group(t("essayFocus")).appendChild(essayWrap);
    }
    if (CATEGORIES.length > 1) {
      var catWrap = el("div", "sf-chips");
      chipCloud(catWrap, CATEGORIES, state.cats, t("catName"));
      group(t("partner")).appendChild(catWrap);
    }

    var tagGroup = group(t("interests"));
    var tagPrimaryWrap = el("div", "sf-chips");
    chipCloud(tagPrimaryWrap, TAGS_PRIMARY, state.tags, tagLabel);
    tagGroup.appendChild(tagPrimaryWrap);
    if (TAGS_EXTRA.length) {
      var moreBtn = el("button", "sf-more", state.tagsOpen ? t("fewerInterests") : t("moreInterests"));
      moreBtn.type = "button";
      var tagExtraWrap = el("div", "sf-chips sf-chips-extra" + (state.tagsOpen ? " is-open" : ""));
      chipCloud(tagExtraWrap, TAGS_EXTRA, state.tags, tagLabel);
      moreBtn.addEventListener("click", function () {
        state.tagsOpen = tagExtraWrap.classList.toggle("is-open");
        moreBtn.textContent = state.tagsOpen ? t("fewerInterests") : t("moreInterests");
      });
      tagGroup.appendChild(moreBtn);
      tagGroup.appendChild(tagExtraWrap);
    }

    /* results head */
    var resultsHead = el("div", "sf-results-head");
    var countP = el("div", "sf-results-count");
    refs.countStrong = el("strong", null, String(ITEMS.length));
    refs.countTail = document.createTextNode("");
    countP.appendChild(refs.countStrong);
    countP.appendChild(refs.countTail);
    resultsHead.appendChild(countP);

    var controls = el("div", "sf-sort");

    var langWrap = el("span", "sf-lang");
    [["en", "English"], ["es", "Español"]].forEach(function (o) {
      var b = el("button", "sf-lang-btn" + (lang === o[0] ? " is-active" : ""), o[1]);
      b.type = "button";
      b.setAttribute("aria-pressed", lang === o[0] ? "true" : "false");
      b.addEventListener("click", function () {
        if (lang === o[0]) return;
        lang = o[0];
        try { window.localStorage.setItem("hrvhs_sf_lang", lang); } catch (e) { /* ignore */ }
        buildUI();
        render();
      });
      langWrap.appendChild(b);
    });
    controls.appendChild(langWrap);

    controls.appendChild(el("span", null, t("sort")));
    refs.sortSelect = el("select");
    [["amount-desc", t("sortAmount")], ["awards-desc", t("sortAwards")], ["az", t("sortAz")]].forEach(function (o) {
      var opt = el("option", null, o[1]);
      opt.value = o[0];
      refs.sortSelect.appendChild(opt);
    });
    refs.sortSelect.value = state.sort;
    refs.sortSelect.addEventListener("change", function () { state.sort = refs.sortSelect.value; render(); });
    controls.appendChild(refs.sortSelect);
    resultsHead.appendChild(controls);
    main.appendChild(resultsHead);

    refs.activeWrap = el("div", "sf-active");
    main.appendChild(refs.activeWrap);
    refs.grid = el("div", "sf-cards");
    main.appendChild(refs.grid);

    if (payload.synced_at) {
      main.appendChild(el("p", "sf-foot", t("footer")(payload.synced_at)));
    }
  }

  function resetAll() {
    state.q = ""; state.degree = "all"; state.gpa = null; state.fafsa = "all";
    state.noEssay = false; state.essayFoci = []; state.cats = []; state.tags = [];
    buildUI();
    render();
  }

  /* ---------- rendering ---------- */
  function renderCard(it) {
    var card = el("div", "sf-card");
    card.style.setProperty("--sf-cat", catColor(it.category));

    var catRow = el("div", "sf-card-cat");
    catRow.appendChild(el("span", "sf-dot"));
    catRow.appendChild(document.createTextNode(t("catName")(it.category)));
    card.appendChild(catRow);

    card.appendChild(el("h3", null, it.name));

    var amtRow = el("div", "sf-amount-row");
    amtRow.appendChild(el("div", "sf-amount", it.amount || t("amountVaries")));
    amtRow.appendChild(el("div", "sf-awards", it.awards ? t("awards")(it.awards) : ""));
    card.appendChild(amtRow);

    var pills = el("div", "sf-pills");
    pills.appendChild(el("span", "sf-pill", degreeLabel(it.degree)));
    pills.appendChild(el("span", "sf-pill" + (it.gpa === null ? " sf-good" : ""), it.gpa === null ? t("noGpaMin") : t("gpaPlus")(it.gpa.toFixed(2))));
    if (it.fafsa) pills.appendChild(el("span", "sf-pill sf-flag", t("fafsaReq")));
    if (it.essay === "No Essay") {
      pills.appendChild(el("span", "sf-pill sf-good", t("noEssay")));
    } else if (it.essay === "Not specified") {
      pills.appendChild(el("span", "sf-pill", t("essaySee")));
    } else {
      pills.appendChild(el("span", "sf-pill", t("essayOf")(essayLabel(it.essay))));
    }
    if (it.multi_year) pills.appendChild(el("span", "sf-pill", t("multiYear")));
    card.appendChild(pills);

    if (it.tags && it.tags.length) {
      var topics = el("div", "sf-topics");
      it.tags.forEach(function (tg) { topics.appendChild(el("span", "sf-topic", tagLabel(tg))); });
      card.appendChild(topics);
    }

    var note = (lang === "es" && it.notes_es) ? it.notes_es : it.notes;
    if (note) card.appendChild(el("p", "sf-note", note));

    if (it.link) {
      var foot = el("div", "sf-card-foot");
      var a = el("a", null, t("viewApply"));
      a.href = it.link;
      a.target = "_blank";
      a.rel = "noopener";
      foot.appendChild(a);
      card.appendChild(foot);
    }
    return card;
  }

  function renderActive() {
    refs.activeWrap.textContent = "";
    var pills = [];
    if (state.q) pills.push({ label: "“" + state.q + "”", clear: function () { state.q = ""; refs.searchInput.value = ""; } });
    if (state.degree !== "all") pills.push({ label: degreeLabel(state.degree), clear: function () { state.degree = "all"; syncSeg(refs.degreeSeg, "all"); } });
    if (state.gpa !== null && !isNaN(state.gpa)) pills.push({ label: t("gpaLe")(state.gpa), clear: function () { state.gpa = null; refs.gpaInput.value = ""; } });
    if (state.fafsa !== "all") pills.push({ label: state.fafsa === "yes" ? t("requiresFafsa") : t("skipsFafsa"), clear: function () { state.fafsa = "all"; syncSeg(refs.fafsaSeg, "all"); } });
    if (state.noEssay) pills.push({ label: t("noEssayPill"), clear: function () { state.noEssay = false; refs.noEssayCheck.checked = false; } });
    state.essayFoci.slice().forEach(function (f) { pills.push({ label: t("essayOf")(essayLabel(f)), clear: function () { toggleIn(state.essayFoci, f); syncChip(f); } }); });
    state.cats.slice().forEach(function (c) { pills.push({ label: t("catName")(c), clear: function () { toggleIn(state.cats, c); syncChip(c); } }); });
    state.tags.slice().forEach(function (tg) { pills.push({ label: tagLabel(tg), clear: function () { toggleIn(state.tags, tg); syncChip(tg); } }); });

    pills.forEach(function (p) {
      var pill = el("span", "sf-active-pill");
      pill.appendChild(document.createTextNode(p.label));
      var x = el("button", null, "×");
      x.type = "button";
      x.setAttribute("aria-label", t("removeFilter")(p.label));
      x.addEventListener("click", function () { p.clear(); render(); });
      pill.appendChild(x);
      refs.activeWrap.appendChild(pill);
    });
  }

  function syncSeg(segEl, val) {
    segEl.querySelectorAll("button").forEach(function (b) {
      b.classList.toggle("is-active", b.getAttribute("data-val") === val);
    });
  }
  function syncChip(val) {
    root.querySelectorAll('.sf-chip[data-val]').forEach(function (c) {
      if (c.getAttribute("data-val") === val) {
        var inAny = state.essayFoci.indexOf(val) !== -1 || state.cats.indexOf(val) !== -1 || state.tags.indexOf(val) !== -1;
        c.classList.toggle("is-active", inAny);
      }
    });
  }

  function updateCounts() {
    function countWith(key, val) {
      var savedVal = state[key];
      state[key] = val;
      var n = ITEMS.filter(matches).length;
      state[key] = savedVal;
      return n;
    }
    refs.degreeSeg.querySelectorAll("button").forEach(function (b) {
      b.querySelector(".sf-count").textContent = String(countWith("degree", b.getAttribute("data-val")));
    });
    refs.fafsaSeg.querySelectorAll("button").forEach(function (b) {
      b.querySelector(".sf-count").textContent = String(countWith("fafsa", b.getAttribute("data-val")));
    });
  }

  function render() {
    var filtered = ITEMS.filter(matches);
    var sorted = sortItems(filtered);

    refs.grid.textContent = "";
    if (!sorted.length) {
      var empty = el("div", "sf-empty");
      empty.appendChild(el("h3", null, t("emptyTitle")));
      empty.appendChild(el("p", null, t("emptyBody")));
      var clearBtn = el("button", null, t("emptyReset"));
      clearBtn.type = "button";
      clearBtn.addEventListener("click", resetAll);
      empty.appendChild(clearBtn);
      refs.grid.appendChild(empty);
    } else {
      sorted.forEach(function (it) { refs.grid.appendChild(renderCard(it)); });
    }

    var parts = t("ofScholarships")(filtered.length, ITEMS.length);
    refs.countStrong.textContent = parts[0];
    refs.countTail.textContent = parts[1];
    renderActive();
    updateCounts();
  }

  buildUI();
  render();
})();
