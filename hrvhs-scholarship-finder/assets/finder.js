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
  var ORGS = payload.orgs || [];
  var GROUPS = payload.tag_groups || [];
  if (!ITEMS.length) return;

  /* ------------------------------------------------------------------
   * Translations.
   *
   * The Spanish below is the reviewed set, generated from
   * translations/spanish-review.csv (rows with Status "Reviewed", column
   * "Final Spanish"); edit the CSV and regenerate rather than editing here.
   * Anything without a Spanish entry falls back to English, so a new tag
   * or label added to the sheet never breaks the page; it just shows in
   * English until translated.
   *
   * A page may set window.HRVHS_SF_ES_DRAFT = { ui, tags, essay, groups }
   * to preview unreviewed translations. The plugin itself never does.
   * ---------------------------------------------------------------- */
  var STRINGS = {
    en: {
      filter: "Filter", clearAll: "Clear all", search: "Search",
      searchPh: "Name, topic, keyword…",
      headedTo: "After high school, I’m headed to…",
      anyPath: "Any path", fourYear: "A 4-year college", tradePath: "Trade / vocational / 2-year",
      myGpa: "My GPA",
      needPaperwork: "FAFSA/ORSAA required",
      needAny: "Doesn’t matter", needFiled: "FAFSA required", needSkip: "No FAFSA",
      noEssayOnly: "Only show scholarships with no essay",
      essayFocus: "Essay Bank Question",
      showMore: "+ Show more", showFewer: "− Show fewer",
      sort: "Sort", sortAmount: "Award amount, high to low", sortAwards: "Most awards given", sortAz: "Name, A–Z",
      ofScholarships: function (n, total) { return [String(n), " of " + total + " scholarships"]; },
      degAny: "Any degree path", degFour: "4-year only", degTrade: "Trade / 2-year only",
      noGpaMin: "No GPA minimum", gpaPlus: function (g) { return g + "+ GPA"; },
      fafsaReq: "FAFSA/ORSAA required",
      noEssay: "No essay", essaySee: "Essay: see page", essayOf: function (e) { return e + " essay"; },
      multiYear: "Multi-year",
      awards: function (a) { return a === "1" ? "1 award" : a + " awards"; },
      awardsVary: "Number of awards varies",
      amountVaries: "Amount varies",
      amountUnknown: "Amount not listed",
      viewApply: "View & apply →",
      emptyTitle: "No scholarships match yet",
      emptyBody: "Try loosening a filter — GPA and FAFSA/ORSAA narrow the list the most.",
      emptyReset: "Reset all filters",
      gpaLe: function (g) { return "GPA ≤ " + g; },
      requiresFafsa: "Requires FAFSA/ORSAA", skipsFafsa: "Skips FAFSA/ORSAA",
      noEssayPill: "No essay only",
      removeFilter: function (l) { return "Remove filter: " + l; },
      clearedForSearch: "Other filters were cleared for this search.",
      footer: function (d) { return "Scholarship data last updated from the program spreadsheet on " + d + ". Always verify details on each scholarship’s own page."; }
    },
    es: {
      filter: "Filtrar",
      clearAll: "Borrar todo",
      search: "Buscar",
      searchPh: "Nombre, tema, palabra clave…",
      headedTo: "Después de la preparatoria, planeo…",
      anyPath: "Cualquier camino",
      fourYear: "Una universidad de 4 años",
      tradePath: "Técnica / vocacional / 2 años",
      myGpa: "Mi GPA",
      needPaperwork: "FAFSA/ORSAA requerido",
      needAny: "No importa",
      needFiled: "Requiere FAFSA",
      needSkip: "Sin FAFSA",
      noEssayOnly: "Mostrar solo becas sin ensayo",
      essayFocus: "Pregunta del banco de ensayos",
      showMore: "+ Ver más",
      showFewer: "− Ver menos",
      sort: "Ordenar",
      sortAmount: "Monto, de mayor a menor",
      sortAwards: "Más becas otorgadas",
      sortAz: "Nombre, A–Z",
      degAny: "Cualquier tipo de estudios",
      degFour: "Solo licenciatura de 4 años",
      degTrade: "Solo técnica / 2 años",
      noGpaMin: "Sin GPA mínimo",
      fafsaReq: "Requiere FAFSA/ORSAA",
      noEssay: "Sin ensayo",
      essaySee: "Ensayo: ver página",
      multiYear: "Renovable (varios años)",
      amountVaries: "Monto variable",
      amountUnknown: "Monto no publicado",
      awardsVary: "El número de premios varía",
      viewApply: "Ver y solicitar →",
      emptyTitle: "Ninguna beca coincide todavía",
      emptyBody: "Prueba quitar un filtro: el GPA y FAFSA/ORSAA son los que más reducen la lista.",
      emptyReset: "Restablecer los filtros",
      requiresFafsa: "Requiere FAFSA/ORSAA",
      skipsFafsa: "Sin FAFSA/ORSAA",
      noEssayPill: "Solo sin ensayo",
      clearedForSearch: "Se eliminaron otros filtros para esta búsqueda.",
      ofScholarships: function (n, total) { return [String(n), " de " + total + " becas"]; },
      gpaPlus: function (x) { return "GPA " + x + "+"; },
      essayOf: function (x) { return "Ensayo: " + x; },
      gpaLe: function (x) { return "GPA ≤ " + x; },
      removeFilter: function (x) { return "Quitar filtro: " + x; },
      footer: function (x) { return "Datos actualizados desde la hoja del programa el " + x + ". Verifica siempre los detalles en la página de cada beca."; },
      awards: function (a) { return a === "1" ? "1 beca" : String(a).replace(/\s+or\s+/i, " o ") + " becas"; }
    }
  };

  /* Spanish for tag values from the sheet's "Tags: …" columns, keyed by the
   * lowercase English value. Unlisted tags show in English. */
  var TAG_ES = {
    "agriculture": "Agricultura",
    "automotive": "Mecánica automotriz",
    "business": "Negocios",
    "education": "Educación",
    "emergency healthcare": "Atención médica de emergencia",
    "environmental science": "Ciencias ambientales",
    "fire sciences": "Ciencias del fuego",
    "first responder": "Servicios de emergencia",
    "forestry": "Silvicultura",
    "healthcare": "Área de salud",
    "human services": "Servicios sociales",
    "nursing": "Enfermería",
    "peace & justice": "Paz y justicia",
    "performing arts": "Artes escénicas",
    "stem": "STEM",
    "club / organization": "Club u organización",
    "community service": "Servicio comunitario",
    "student employment": "Empleo del estudiante",
    "student in agriculture": "Con experiencia en agricultura",
    "any sport": "Cualquier deporte",
    "baseball": "Béisbol",
    "basketball": "Básquetbol",
    "cross country": "Campo traviesa",
    "river sports": "Deportes acuáticos",
    "skiing": "Esquí",
    "soccer": "Fútbol",
    "softball": "Sóftbol",
    "swimming": "Natación",
    "tennis": "Tenis",
    "track": "Atletismo",
    "water polo": "Waterpolo",
    "wrestling": "Lucha",
    "bilingual": "Bilingüe",
    "family first responder": "Familiar en servicios de emergencia",
    "family in agriculture": "Familia en la agricultura",
    "family in military": "Familiar en el servicio militar",
    "first generation": "Primera generación universitaria",
    "immigration": "Inmigración",
    "leadership": "Liderazgo",
    "mental health": "Salud mental",
    "mid-valley": "Mid-Valley",
    "minority": "Grupo minoritario",
    "parkdale": "Parkdale",
    "women": "Mujeres",
    "cascade locks": "Cascade Locks",
    "may street": "May Street",
    "mosier": "Mosier",
    "oregon school": "Universidad en Oregon",
    "oregon state university": "Oregon State University (OSU)",
    "washington school": "Universidad en Washington"
  };

  /* Spanish for Essay Bank values, keyed by the lowercase English value. */
  var ESSAY_ES = {
    "agriculture": "Agricultura",
    "athletics": "Deportes",
    "custom prompt": "Pregunta personalizada de la beca",
    "goals": "Metas",
    "music & arts": "Música y artes",
    "music and arts": "Música y artes",
    "no essay": "Sin ensayo",
    "personal growth": "Crecimiento personal",
    "rotary": "Rotary",
    "service": "Servicio"
  };

  /* Spanish for filter group headings, keyed by normalised English label
   * ("major/career interest"). */
  var GROUP_ES = {
    "major/career interest": "Área de estudio o carrera",
    "extracurricular": "Actividades extracurriculares",
    "athletics": "Deportes",
    "background": "Antecedentes personales",
    "location": "Comunidad o escuela"
  };

  var DRAFT = window.HRVHS_SF_ES_DRAFT;
  if (DRAFT) {
    merge(STRINGS.es, DRAFT.ui);
    merge(TAG_ES, DRAFT.tags);
    merge(ESSAY_ES, DRAFT.essay);
    merge(GROUP_ES, DRAFT.groups);
  }
  function merge(into, from) {
    if (from) Object.keys(from).forEach(function (k) { into[k] = from[k]; });
  }

  var lang = payload.default_lang === "es" ? "es" : "en";
  if (payload.force_lang === "en" || payload.force_lang === "es") {
    // A page in a set language (e.g. the Spanish finder page) always opens in it.
    lang = payload.force_lang;
  } else {
    try {
      var saved = window.localStorage.getItem("hrvhs_sf_lang");
      if (saved === "en" || saved === "es") lang = saved;
    } catch (e) { /* storage unavailable — keep default */ }
  }

  function t(key) {
    var v = STRINGS[lang][key];
    return v !== undefined ? v : STRINGS.en[key];
  }
  /* Lowercase and strip accents, so "educacion" matches "Educación". */
  function fold(s) {
    return String(s || "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
  }
  function lookup(dict, value) {
    if (lang !== "es") return value;
    return dict[String(value).toLowerCase()] || value;
  }
  function tagLabel(v) { return lookup(TAG_ES, v); }
  function essayLabel(v) { return lookup(ESSAY_ES, v); }
  function groupLabel(g) {
    if (lang !== "es") return g.label;
    var key = fold(g.label).replace(/\s*\/\s*/g, "/").replace(/\s+/g, " ").trim();
    return GROUP_ES[key] || g.label;
  }

  /* ------------------------------------------------------------------ */
  var ORG_COLORS = ["#12283f", "#2f7d90", "#c9861f", "#4c7a4f", "#8a5a6b", "#5b5f8f", "#7a6248"];
  function orgColor(org) {
    var i = ORGS.indexOf(org);
    return ORG_COLORS[(i < 0 ? 0 : i) % ORG_COLORS.length];
  }

  function tagsOf(it, key) {
    var v = it.tags && it.tags[key];
    return Array.isArray(v) ? v : [];
  }
  function essayParts(it) {
    var e = it.essay || "";
    if (!e || e === "No Essay" || e === "Not specified") return [];
    return e.split(",").map(function (s) { return s.trim(); }).filter(Boolean);
  }

  /* Filter options: essay values alphabetically, tag values most-common first. */
  var essaySet = {};
  ITEMS.forEach(function (it) { essayParts(it).forEach(function (p) { essaySet[p] = true; }); });
  var ESSAY_OPTS = Object.keys(essaySet).sort();

  var GROUP_OPTS = {};
  GROUPS.forEach(function (g) {
    var counts = {};
    ITEMS.forEach(function (it) {
      tagsOf(it, g.key).forEach(function (v) { counts[v] = (counts[v] || 0) + 1; });
    });
    GROUP_OPTS[g.key] = Object.keys(counts).sort(function (a, b) {
      return (counts[b] - counts[a]) || a.localeCompare(b);
    });
  });
  var VISIBLE_CHIPS = 6;   /* shown before "Show more"… */
  var MIN_HIDDEN = 4;      /* …but only when at least this many would be hidden */

  var state = {
    q: "", degree: "all", gpa: null, fafsa: "all", noEssay: false,
    essays: [], tags: {}, sort: "amount-desc", open: {}, cleared: false,
    /* Set only from a card's labels; the sidebar has no control for them. */
    only: { anyDegree: false, noGpaMin: false, essayUnlisted: false, multiYear: false }
  };
  var ONLY_KEYS = ["anyDegree", "noGpaMin", "essayUnlisted", "multiYear"];
  function onlyLabel(k) {
    return { anyDegree: t("degAny"), noGpaMin: t("noGpaMin"), essayUnlisted: t("essaySee"), multiYear: t("multiYear") }[k];
  }
  GROUPS.forEach(function (g) { state.tags[g.key] = []; });

  /* Selection lists are emptied in place, never replaced, because chip
   * handlers hold references to them. */
  function listFor(groupKey) {
    return groupKey === "__essay" ? state.essays : state.tags[groupKey];
  }
  function anyFilterActive() {
    if (state.degree !== "all" || state.gpa !== null || state.fafsa !== "all" || state.noEssay || state.essays.length) return true;
    if (ONLY_KEYS.some(function (k) { return state.only[k]; })) return true;
    return GROUPS.some(function (g) { return state.tags[g.key].length > 0; });
  }
  function clearFilters() {
    state.degree = "all"; state.gpa = null; state.fafsa = "all"; state.noEssay = false;
    state.essays.length = 0;
    GROUPS.forEach(function (g) { state.tags[g.key].length = 0; });
    ONLY_KEYS.forEach(function (k) { state.only[k] = false; });
  }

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
  function amountLabel(it) {
    var a = (it.amount || "").trim();
    if (!a || /^varies$/i.test(a)) return t("amountVaries");
    if (/^unknown$/i.test(a)) return t("amountUnknown");
    return a;
  }
  function awardsLabel(it) {
    var a = (it.awards || "").trim();
    if (!a || /^unknown$/i.test(a)) return "";
    if (/^varies$/i.test(a)) return t("awardsVary");
    var plus = a.match(/^varies\s*\((\d+)\+\)$/i);
    if (plus) return t("awards")(plus[1] + "+");
    return t("awards")(a);
  }
  /* The pills on a card. Each carries apply() to set the filter it stands
   * for and on() to say whether that filter is set. Most map to a sidebar
   * control; "Any degree path", "No GPA minimum", "Essay: see page" and
   * "Multi-year" use filters that only the card labels set (state.only). */
  function cardPills(it) {
    var p = [];
    function only(k) {
      return {
        apply: function () { state.only[k] = true; },
        on: function () { return state.only[k]; }
      };
    }
    function withFilter(pill, f) { pill.apply = f.apply; pill.on = f.on; return pill; }
    if (it.degree === "four" || it.degree === "trade") {
      p.push({
        text: degreeLabel(it.degree), cls: "",
        apply: function () { state.degree = it.degree; },
        on: function () { return state.degree === it.degree; }
      });
    } else {
      p.push(withFilter({ text: degreeLabel(it.degree), cls: "" }, only("anyDegree")));
    }
    if (it.gpa === null) {
      p.push(withFilter({ text: t("noGpaMin"), cls: "sf-good" }, only("noGpaMin")));
    } else {
      p.push({
        text: t("gpaPlus")(Number(it.gpa).toFixed(2)), cls: "",
        apply: function () { state.gpa = Number(it.gpa); },
        on: function () { return state.gpa !== null && Number(state.gpa) === Number(it.gpa); }
      });
    }
    if (it.fafsa) {
      p.push({
        text: t("fafsaReq"), cls: "sf-flag",
        apply: function () { state.fafsa = "yes"; },
        on: function () { return state.fafsa === "yes"; }
      });
    }
    if (it.essay === "No Essay") {
      p.push({
        text: t("noEssay"), cls: "sf-good",
        apply: function () { state.noEssay = true; },
        on: function () { return state.noEssay; }
      });
    } else if (it.essay === "Not specified" || !it.essay) {
      p.push(withFilter({ text: t("essaySee"), cls: "" }, only("essayUnlisted")));
    } else {
      var parts = essayParts(it);
      p.push({
        text: t("essayOf")(essayLabel(it.essay)), cls: "",
        apply: function () { parts.forEach(function (e) { state.essays.push(e); }); },
        on: function () { return parts.length > 0 && parts.every(function (e) { return state.essays.indexOf(e) !== -1; }); }
      });
    }
    if (it.multi_year) p.push(withFilter({ text: t("multiYear"), cls: "" }, only("multiYear")));
    return p;
  }
  /* A card's tags, each once, with the first filter group it appears in
   * ("STEM" can be both a major and an extracurricular). */
  function cardTopicEntries(it) {
    var seen = {}, out = [];
    GROUPS.forEach(function (g) {
      tagsOf(it, g.key).forEach(function (v) {
        if (!seen[v]) { seen[v] = true; out.push({ value: v, group: g.key }); }
      });
    });
    return out;
  }
  function cardTopics(it) {
    return cardTopicEntries(it).map(function (e) { return e.value; });
  }

  /* Clicking a tag or a filter pill on a card starts over: it clears the
   * search and every filter, then applies just that one. Clicking it again
   * while it is the only filter set clears it. */
  function filterSnapshot() {
    return JSON.stringify([state.q, state.degree, state.gpa, state.fafsa, state.noEssay,
      state.essays.slice().sort(), state.only,
      GROUPS.map(function (g) { return state.tags[g.key].slice().sort(); })]);
  }
  /* On a phone the filters sit above the results, so after a filter is
   * added the page jumps to the top of the list. On a wide screen the list
   * is beside the filters; there it only scrolls back up when a click on a
   * card ("force") leaves the top of the list off screen. */
  var NARROW = window.matchMedia ? window.matchMedia("(max-width: 840px)") : null;
  function jumpToResults(force) {
    var h = refs.resultsHead;
    if (!h || !h.scrollIntoView) return;
    var top = h.getBoundingClientRect().top;
    var narrow = !!(NARROW && NARROW.matches);
    if (narrow ? Math.abs(top) < 4 : !(force && top < 0)) return;
    var still = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    try { h.scrollIntoView({ block: "start", behavior: still ? "auto" : "smooth" }); }
    catch (e) { h.scrollIntoView(); }
  }

  function filterOnly(apply) {
    var before = filterSnapshot();
    clearFilters();
    state.q = "";
    state.cleared = false;
    if (refs.searchInput) refs.searchInput.value = "";
    apply();
    if (filterSnapshot() === before) clearFilters();
    syncControls();
    render();
    if (anyFilterActive()) jumpToResults(true);
  }
  function filterByTag(groupKey, v) {
    filterOnly(function () { state.tags[groupKey].push(v); });
  }
  function pressable(cls, text, on, onClick) {
    var b = el("button", cls, text);
    b.type = "button";
    b.classList.toggle("is-active", on);
    b.setAttribute("aria-pressed", on ? "true" : "false");
    b.addEventListener("click", onClick);
    return b;
  }

  /* Search text per item and language: the scholarship name, its tags and
   * essay value in both English and the current language, and the words on
   * its pills. Fields are joined with a line break so a phrase can't match
   * across two of them. The organization name is deliberately left out —
   * "Gorge Community Foundation" would otherwise match every search for
   * "community". */
  var INDEX = {};
  function searchText(i) {
    if (!INDEX[lang]) {
      INDEX[lang] = ITEMS.map(function (it) {
        var parts = [it.name];
        cardTopics(it).forEach(function (v) { parts.push(v, tagLabel(v)); });
        essayParts(it).forEach(function (e) { parts.push(e, essayLabel(e)); });
        cardPills(it).forEach(function (p) { parts.push(p.text); });
        return parts.map(function (p) { return fold(p).replace(/\s+/g, " "); }).join("\n");
      });
    }
    return INDEX[lang][i];
  }

  function matches(it, i) {
    if (state.q) {
      var phrase = fold(state.q).replace(/\s+/g, " ").trim();
      if (phrase && searchText(i).indexOf(phrase) === -1) return false;
    }
    /* Strict: "A 4-year college" shows only scholarships marked four-year,
     * and trade only those marked trade. Scholarships open to any path show
     * under "Any path" (or the card's "Any degree path" label). */
    if (state.degree !== "all" && it.degree !== state.degree) return false;
    if (state.gpa !== null && !isNaN(state.gpa) && it.gpa !== null && it.gpa > state.gpa) return false;
    if (state.fafsa === "yes" && !it.fafsa) return false;
    if (state.fafsa === "no" && it.fafsa) return false;
    if (state.noEssay && it.essay !== "No Essay") return false;
    if (state.only.anyDegree && it.degree !== "any") return false;
    if (state.only.noGpaMin && it.gpa !== null) return false;
    if (state.only.essayUnlisted && !(it.essay === "Not specified" || !it.essay)) return false;
    if (state.only.multiYear && !it.multi_year) return false;
    if (state.essays.length) {
      var parts = essayParts(it);
      if (!state.essays.some(function (e) { return parts.indexOf(e) !== -1; })) return false;
    }
    /* Within a group a scholarship needs any one selected value; across
     * groups it needs to satisfy every group with a selection. */
    for (var g = 0; g < GROUPS.length; g++) {
      var sel = state.tags[GROUPS[g].key];
      if (sel.length) {
        var have = tagsOf(it, GROUPS[g].key);
        if (!sel.some(function (v) { return have.indexOf(v) !== -1; })) return false;
      }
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
   * buildUI() creates every control; switching language re-runs it with
   * the same state. Other changes update controls in place via
   * syncControls(), so the search box keeps focus while typing.
   * ---------------------------------------------------------------- */
  var refs = {};

  function buildUI() {
    root.textContent = "";
    root.setAttribute("lang", lang);
    INDEX = {};

    var layout = el("div", "sf-layout");
    var rail = el("aside", "sf-filters");
    refs.rail = rail;
    var main = el("div", "sf-main");
    layout.appendChild(rail);
    layout.appendChild(main);
    root.appendChild(layout);

    var railHead = el("div", "sf-filters-head");
    railHead.appendChild(el("h2", null, t("filter")));
    var clearBtn = el("button", "sf-reset", t("clearAll"));
    clearBtn.type = "button";
    clearBtn.addEventListener("click", clearEverything);
    railHead.appendChild(clearBtn);
    rail.appendChild(railHead);

    function group(labelText) {
      var g = el("div", "sf-group");
      g.appendChild(el("span", "sf-label", labelText));
      rail.appendChild(g);
      return g;
    }

    refs.searchInput = el("input", "sf-search");
    refs.searchInput.type = "search";
    refs.searchInput.id = "hrvhs-sf-search";
    refs.searchInput.placeholder = t("searchPh");
    refs.searchInput.setAttribute("aria-label", t("search"));
    refs.searchInput.value = state.q;
    refs.searchInput.addEventListener("input", function () {
      var wasEmpty = !state.q.trim();
      state.q = refs.searchInput.value;
      if (wasEmpty && state.q.trim() && anyFilterActive()) {
        clearFilters();
        state.cleared = true;
        syncControls();
      } else if (!state.q.trim()) {
        state.cleared = false;
      }
      render();
    });
    refs.searchInput.setAttribute("enterkeyhint", "search");
    refs.searchInput.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && state.q.trim()) {
        e.preventDefault();
        refs.searchInput.blur();
        jumpToResults();
      }
    });
    group(t("search")).appendChild(refs.searchInput);

    function segmented(labelText, key, options) {
      var wrap = el("div", "sf-seg");
      wrap.setAttribute("role", "group");
      wrap.setAttribute("aria-label", labelText);
      options.forEach(function (opt) {
        var b = el("button", state[key] === opt.val ? "is-active" : "");
        b.type = "button";
        b.setAttribute("data-val", opt.val);
        b.setAttribute("aria-pressed", state[key] === opt.val ? "true" : "false");
        b.appendChild(el("span", null, opt.label));
        b.appendChild(el("span", "sf-count", ""));
        b.addEventListener("click", function () {
          state[key] = opt.val;
          state.cleared = false;
          syncSeg(wrap, opt.val);
          render();
          if (opt.val !== "all") jumpToResults();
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

    refs.gpaInput = el("input", "sf-gpa-input");
    refs.gpaInput.type = "number"; refs.gpaInput.min = "0"; refs.gpaInput.max = "4"; refs.gpaInput.step = "0.05";
    refs.gpaInput.placeholder = "3.20";
    refs.gpaInput.id = "hrvhs-sf-gpa";
    refs.gpaInput.setAttribute("aria-label", t("myGpa"));
    if (state.gpa !== null && !isNaN(state.gpa)) refs.gpaInput.value = String(state.gpa);
    refs.gpaInput.addEventListener("input", function () {
      state.gpa = refs.gpaInput.value === "" ? null : parseFloat(refs.gpaInput.value);
      state.cleared = false;
      render();
    });
    refs.gpaInput.setAttribute("enterkeyhint", "done");
    refs.gpaInput.addEventListener("change", function () {
      if (state.gpa !== null && !isNaN(state.gpa)) jumpToResults();
    });
    refs.gpaInput.addEventListener("keydown", function (e) {
      if (e.key === "Enter") { e.preventDefault(); refs.gpaInput.blur(); }
    });
    group(t("myGpa")).appendChild(refs.gpaInput);

    refs.fafsaSeg = segmented(t("needPaperwork"), "fafsa", [
      { val: "all", label: t("needAny") },
      { val: "yes", label: t("needFiled") },
      { val: "no", label: t("needSkip") }
    ]);

    var essayCheckGroup = el("div", "sf-group");
    var checkLabel = el("label", "sf-check");
    refs.noEssayCheck = el("input");
    refs.noEssayCheck.type = "checkbox";
    refs.noEssayCheck.id = "hrvhs-sf-no-essay";
    refs.noEssayCheck.checked = state.noEssay;
    refs.noEssayCheck.addEventListener("change", function () {
      state.noEssay = refs.noEssayCheck.checked;
      state.cleared = false;
      render();
      if (state.noEssay) jumpToResults();
    });
    checkLabel.appendChild(refs.noEssayCheck);
    checkLabel.appendChild(el("span", null, t("noEssayOnly")));
    essayCheckGroup.appendChild(checkLabel);
    rail.appendChild(essayCheckGroup);

    function chipGroup(labelText, groupKey, values, labelFn) {
      if (!values.length) return;
      var list = listFor(groupKey);
      var g = group(labelText);
      var wrap = el("div", "sf-chips");
      wrap.setAttribute("data-group", groupKey);
      values.forEach(function (v) {
        var c = el("button", "sf-chip", labelFn(v));
        c.type = "button";
        c.setAttribute("data-group", groupKey);
        c.setAttribute("data-val", v);
        c.addEventListener("click", function () {
          toggleIn(list, v);
          state.cleared = false;
          syncChips();
          render();
          if (list.indexOf(v) !== -1) jumpToResults();
        });
        wrap.appendChild(c);
      });
      g.appendChild(wrap);
      if (values.length >= VISIBLE_CHIPS + MIN_HIDDEN) {
        var more = el("button", "sf-more");
        more.type = "button";
        more.setAttribute("data-group", groupKey);
        more.addEventListener("click", function () {
          state.open[groupKey] = !state.open[groupKey];
          syncChips();
        });
        g.appendChild(more);
      }
    }

    chipGroup(t("essayFocus"), "__essay", ESSAY_OPTS, essayLabel);
    GROUPS.forEach(function (g) {
      chipGroup(groupLabel(g), g.key, GROUP_OPTS[g.key], tagLabel);
    });

    /* results head */
    var resultsHead = el("div", "sf-results-head");
    refs.resultsHead = resultsHead;

    /* Phones: a button pinned to the bottom of the screen while the filters
     * fill it, showing the result count and jumping to the list. */
    refs.jumpBar = el("button", "sf-jump");
    refs.jumpBar.type = "button";
    refs.jumpBar.hidden = true;
    refs.jumpCount = el("strong");
    refs.jumpTail = document.createTextNode("");
    var jumpText = el("span");
    jumpText.appendChild(refs.jumpCount);
    jumpText.appendChild(refs.jumpTail);
    refs.jumpBar.appendChild(jumpText);
    var arrow = el("span", "sf-jump-arrow", "↓");
    arrow.setAttribute("aria-hidden", "true");
    refs.jumpBar.appendChild(arrow);
    refs.jumpBar.addEventListener("click", function () {
      jumpToResults(true);
      refs.jumpBar.hidden = true;
    });
    root.appendChild(refs.jumpBar);
    var countP = el("div", "sf-results-count");
    countP.setAttribute("aria-live", "polite");
    refs.countStrong = el("strong", null, String(ITEMS.length));
    refs.countTail = document.createTextNode("");
    countP.appendChild(refs.countStrong);
    countP.appendChild(refs.countTail);
    resultsHead.appendChild(countP);

    var controls = el("div", "sf-sort");
    // The English/Español buttons only show when the page has no set language;
    // on the site's English and Spanish finder pages the header switcher is used.
    var langWrap = el("span", "sf-lang");
    if (payload.show_toggle !== false) [["en", "English"], ["es", "Español"]].forEach(function (o) {
      var b = el("button", "sf-lang-btn" + (lang === o[0] ? " is-active" : ""), o[1]);
      b.type = "button";
      b.setAttribute("lang", o[0]);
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
    if (langWrap.childNodes.length) controls.appendChild(langWrap);

    var sortLabel = el("label", null, t("sort"));
    sortLabel.setAttribute("for", "hrvhs-sf-sort");
    controls.appendChild(sortLabel);
    refs.sortSelect = el("select");
    refs.sortSelect.id = "hrvhs-sf-sort";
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
    refs.clearedNote = el("p", "sf-cleared");
    refs.clearedNote.setAttribute("role", "status");
    main.appendChild(refs.clearedNote);
    refs.grid = el("div", "sf-cards");
    main.appendChild(refs.grid);

    if (payload.synced_at) {
      main.appendChild(el("p", "sf-foot", t("footer")(payload.synced_at)));
    }
    syncChips();
  }

  function clearEverything() {
    clearFilters();
    state.q = "";
    state.cleared = false;
    if (refs.searchInput) refs.searchInput.value = "";
    syncControls();
    render();
  }

  function syncSeg(segEl, val) {
    segEl.querySelectorAll("button").forEach(function (b) {
      var on = b.getAttribute("data-val") === val;
      b.classList.toggle("is-active", on);
      b.setAttribute("aria-pressed", on ? "true" : "false");
    });
  }

  /* Chip state, plus which chips are folded away. A selected chip always
   * stays visible even when its group is collapsed. */
  function syncChips() {
    root.querySelectorAll(".sf-chips[data-group]").forEach(function (wrap) {
      var key = wrap.getAttribute("data-group");
      var list = listFor(key);
      var chips = wrap.querySelectorAll(".sf-chip");
      var open = !!state.open[key] || chips.length < VISIBLE_CHIPS + MIN_HIDDEN;
      chips.forEach(function (c, idx) {
        var on = list.indexOf(c.getAttribute("data-val")) !== -1;
        c.classList.toggle("is-active", on);
        c.setAttribute("aria-pressed", on ? "true" : "false");
        c.hidden = !open && idx >= VISIBLE_CHIPS && !on;
      });
      var more = wrap.parentNode.querySelector(".sf-more");
      if (more) {
        more.textContent = open ? t("showFewer") : t("showMore");
        more.setAttribute("aria-expanded", open ? "true" : "false");
      }
    });
  }

  function syncControls() {
    syncSeg(refs.degreeSeg, state.degree);
    syncSeg(refs.fafsaSeg, state.fafsa);
    refs.gpaInput.value = state.gpa !== null && !isNaN(state.gpa) ? String(state.gpa) : "";
    refs.noEssayCheck.checked = state.noEssay;
    syncChips();
  }

  /* ---------- rendering ---------- */
  function renderCard(it) {
    var card = el("article", "sf-card");
    card.style.setProperty("--sf-cat", orgColor(it.org));

    var orgRow = el("div", "sf-card-cat");
    orgRow.appendChild(el("span", "sf-dot"));
    orgRow.appendChild(document.createTextNode(it.org));
    card.appendChild(orgRow);

    card.appendChild(el("h3", null, it.name));

    var amtRow = el("div", "sf-amount-row");
    amtRow.appendChild(el("div", "sf-amount", amountLabel(it)));
    amtRow.appendChild(el("div", "sf-awards", awardsLabel(it)));
    card.appendChild(amtRow);

    var pills = el("div", "sf-pills");
    cardPills(it).forEach(function (p) {
      var cls = "sf-pill" + (p.cls ? " " + p.cls : "");
      pills.appendChild(p.apply
        ? pressable(cls + " sf-pill-filter", p.text, p.on(), function () { filterOnly(p.apply); })
        : el("span", cls, p.text));
    });
    card.appendChild(pills);

    var topics = cardTopics(it);
    if (topics.length) {
      var wrap = el("div", "sf-topics");
      cardTopicEntries(it).forEach(function (e) {
        var on = state.tags[e.group].indexOf(e.value) !== -1;
        wrap.appendChild(pressable("sf-topic", tagLabel(e.value), on, function () { filterByTag(e.group, e.value); }));
      });
      card.appendChild(wrap);
    }

    // Links to this site arrive as relative paths; links elsewhere stay absolute.
    // In Spanish, use the scholarship's Spanish page when one exists.
    var href = (lang === "es" && it.link_es) ? it.link_es : it.link;
    if (href && /^(https?:\/\/|\/(?!\/))/i.test(href)) {
      var foot = el("div", "sf-card-foot");
      var a = el("a", null, t("viewApply"));
      a.href = href;
      a.target = "_blank";
      a.rel = "noopener";
      foot.appendChild(a);
      card.appendChild(foot);
      // The link stretches over the whole card (see .has-link in finder.css);
      // the tag and pill buttons sit above it and still filter.
      card.classList.add("has-link");
    }
    return card;
  }

  function renderActive() {
    refs.activeWrap.textContent = "";
    var pills = [];
    if (state.q) pills.push({ label: "“" + state.q + "”", clear: function () { state.q = ""; refs.searchInput.value = ""; state.cleared = false; } });
    if (state.degree !== "all") pills.push({ label: degreeLabel(state.degree), clear: function () { state.degree = "all"; } });
    if (state.gpa !== null && !isNaN(state.gpa)) pills.push({ label: t("gpaLe")(state.gpa), clear: function () { state.gpa = null; } });
    if (state.fafsa !== "all") pills.push({ label: state.fafsa === "yes" ? t("requiresFafsa") : t("skipsFafsa"), clear: function () { state.fafsa = "all"; } });
    if (state.noEssay) pills.push({ label: t("noEssayPill"), clear: function () { state.noEssay = false; } });
    ONLY_KEYS.forEach(function (k) {
      if (state.only[k]) pills.push({ label: onlyLabel(k), clear: function () { state.only[k] = false; } });
    });
    state.essays.forEach(function (e) {
      pills.push({ label: t("essayOf")(essayLabel(e)), clear: function () { toggleIn(state.essays, e); } });
    });
    GROUPS.forEach(function (g) {
      state.tags[g.key].forEach(function (v) {
        pills.push({ label: tagLabel(v), clear: function () { toggleIn(state.tags[g.key], v); } });
      });
    });

    pills.forEach(function (p) {
      var pill = el("span", "sf-active-pill");
      pill.appendChild(document.createTextNode(p.label));
      var x = el("button", null, "×");
      x.type = "button";
      x.setAttribute("aria-label", t("removeFilter")(p.label));
      x.addEventListener("click", function () { p.clear(); syncControls(); render(); });
      pill.appendChild(x);
      refs.activeWrap.appendChild(pill);
    });
    if (pills.length) {
      var all = el("button", "sf-active-clear", t("clearAll"));
      all.type = "button";
      all.addEventListener("click", clearEverything);
      refs.activeWrap.appendChild(all);
    }
    refs.activeWrap.hidden = !pills.length;

    refs.clearedNote.textContent = state.cleared ? t("clearedForSearch") : "";
    refs.clearedNote.hidden = !state.cleared;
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
      var resetBtn = el("button", null, t("emptyReset"));
      resetBtn.type = "button";
      resetBtn.addEventListener("click", clearEverything);
      empty.appendChild(resetBtn);
      refs.grid.appendChild(empty);
    } else {
      sorted.forEach(function (it) { refs.grid.appendChild(renderCard(it)); });
    }

    var parts = t("ofScholarships")(filtered.length, ITEMS.length);
    refs.countStrong.textContent = parts[0];
    refs.countTail.textContent = parts[1];
    refs.jumpCount.textContent = parts[0];
    refs.jumpTail.textContent = parts[1];
    renderActive();
    updateCounts();
    updateJumpBar();
  }

  /* Show the floating button only on a narrow screen, while some of the
   * filters are on screen and the top of the list is still below it. */
  function updateJumpBar() {
    var bar = refs.jumpBar;
    if (!bar || !refs.rail || !refs.resultsHead) return;
    var show = false;
    if (NARROW && NARROW.matches) {
      var vh = window.innerHeight || document.documentElement.clientHeight;
      var r = refs.rail.getBoundingClientRect();
      var listTop = refs.resultsHead.getBoundingClientRect().top;
      show = r.bottom > 0 && r.top < vh && listTop > vh - 80;
    }
    if (bar.hidden === show) bar.hidden = !show;
  }
  var jumpQueued = false;
  function queueJumpBar() {
    if (jumpQueued) return;
    jumpQueued = true;
    (window.requestAnimationFrame || function (f) { setTimeout(f, 16); })(function () {
      jumpQueued = false;
      updateJumpBar();
    });
  }
  window.addEventListener("scroll", queueJumpBar, { passive: true });
  window.addEventListener("resize", queueJumpBar);
  if (NARROW) {
    if (NARROW.addEventListener) NARROW.addEventListener("change", queueJumpBar);
    else if (NARROW.addListener) NARROW.addListener(queueJumpBar);
  }

  buildUI();
  render();
})();
