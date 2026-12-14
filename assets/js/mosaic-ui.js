/**
 * Mosaic UI Effects:
 * - Inline SVG pixel-square display typography (adapted from mosaic-prompt-template)
 * - Pointer sheen tracking on glass cards
 * - Typing example placeholder for the Home dish search input
 */

(function () {
    const GLYPHS = {
        A: ".###./#...#/#...#/#####/#...#/#...#/#...#",
        B: "####./#...#/#...#/####./#...#/#...#/####.",
        C: ".###./#...#/#..../#..../#..../#...#/.###.",
        D: "####./#...#/#...#/#...#/#...#/#...#/####.",
        E: "#####/#..../#..../####./#..../#..../#####",
        F: "#####/#..../#..../####./#..../#..../#....",
        G: ".###./#...#/#..../#.###/#...#/#...#/.####",
        H: "#...#/#...#/#...#/#####/#...#/#...#/#...#",
        I: "###/.#./.#./.#./.#./.#./###",
        J: "..###/...#./...#./...#./...#./#..#./.##..",
        K: "#...#/#..#./#.#../##.../#.#../#..#./#...#",
        L: "#..../#..../#..../#..../#..../#..../#####",
        M: "#...#/##.##/#.#.#/#.#.#/#...#/#...#/#...#",
        N: "#...#/##..#/#.#.#/#..##/#...#/#...#/#...#",
        O: ".###./#...#/#...#/#...#/#...#/#...#/.###.",
        P: "####./#...#/#...#/####./#..../#..../#....",
        Q: ".###./#...#/#...#/#...#/#.#.#/#..#./.##.#",
        R: "####./#...#/#...#/####./#.#../#..#./#...#",
        S: ".####/#..../#..../.###./....#/....#/####.",
        T: "#####/..#../..#../..#../..#../..#../..#..",
        U: "#...#/#...#/#...#/#...#/#...#/#...#/.###.",
        V: "#...#/#...#/#...#/#...#/#...#/.#.#./..#..",
        W: "#...#/#...#/#...#/#.#.#/#.#.#/#.#.#/.#.#.",
        X: "#...#/#...#/.#.#./..#../.#.#./#...#/#...#",
        Y: "#...#/#...#/.#.#./..#../..#../..#../..#..",
        Z: "#####/....#/...#./..#../.#.../#..../#####",
        a: "...../...../.###./....#/.####/#...#/.####",
        b: "#..../#..../####./#...#/#...#/#...#/####.",
        c: "..../..../.###/#.../#.../#.../.###",
        d: "....#/....#/.####/#...#/#...#/#...#/.####",
        e: "...../...../.###./#...#/#####/#..../.###.",
        f: ".##/#../###/#../#../#../#..",
        g: "...../...../.####/#...#/#...#/.####/....#/.###.",
        h: "#..../#..../####./#...#/#...#/#...#/#...#",
        i: "#/./#/#/#/#/#",
        j: "..#/.../..#/..#/..#/..#/..#/##.",
        k: "#.../#.../#..#/#.#./##../#.#./#..#",
        l: "#./#./#./#./#./#./.#",
        m: "...../...../##.#./#.#.#/#.#.#/#...#/#...#",
        n: "...../...../####./#...#/#...#/#...#/#...#",
        o: "...../...../.###./#...#/#...#/#...#/.###.",
        p: "...../...../####./#...#/#...#/####./#..../#....",
        q: "...../...../.####/#...#/#...#/.####/....#/....#",
        r: "..../..../#.##/##../#.../#.../#...",
        s: "...../...../.####/#..../.###./....#/####.",
        t: ".#../.#../####/.#../.#../.#../..##",
        u: "...../...../#...#/#...#/#...#/#...#/.####",
        v: "...../...../#...#/#...#/#...#/.#.#./..#..",
        w: "...../...../#...#/#...#/#.#.#/#.#.#/.#.#.",
        x: "...../...../#...#/.#.#./..#../.#.#./#...#",
        y: "...../...../#...#/#...#/#...#/.####/....#/.###.",
        z: "...../...../#####/...#./..#../.#.../#####",
        "0": ".###./#...#/#..##/#.#.#/##..#/#...#/.###.",
        "1": "..#../.##../..#../..#../..#../..#../.###.",
        "2": ".###./#...#/....#/...#./..#../.#.../#####",
        "3": "####./....#/....#/.###./....#/....#/####.",
        "4": "...#./..##./.#.#./#..#./#####/...#./...#.",
        "5": "#####/#..../####./....#/....#/#...#/.###.",
        "6": ".###./#..../#..../####./#...#/#...#/.###.",
        "7": "#####/....#/...#./..#../.#.../.#.../.#...",
        "8": ".###./#...#/#...#/.###./#...#/#...#/.###.",
        "9": ".###./#...#/#...#/.####/....#/....#/.###.",
        ".": "././././././#",
        ",": "././././././#/#",
        "'": "#/#/././././.",
        "!": "#/#/#/#/#/./#",
        "?": ".###./#...#/....#/...#./..#../...../..#..",
        "-": ".../.../.../###/.../.../...",
        ":": "././#/././././#",
        "/": "....#/...#./...#./..#../.#.../.#.../#....",
        "&": ".##../#..#./#.#../.#.../#.#.#/#..#./.##.#",
        "+": "...../..#../..#../#####/..#../..#../.....",
    };

    function layoutPixels(text) {
        const glyphs = [];
        let x = 0;
        for (const ch of text) {
            const g = GLYPHS[ch] || GLYPHS[ch.toUpperCase()];
            if (!g) {
                x += 3;
                continue;
            }
            const rows = g.split("/");
            const w = Math.max(...rows.map((r) => r.length));
            const cells = [];
            rows.forEach((r, y) => {
                for (let i = 0; i < r.length; i++) {
                    if (r[i] === "#") cells.push([x + i, y]);
                }
            });
            glyphs.push({ x, w, cells });
            x += w + 1;
        }
        return { width: Math.max(1, x - 1), height: 8, glyphs };
    }

    function renderPixelHeadline(el) {
        const raw = el.getAttribute("data-pixel-lines") || "";
        const lines = raw.split("|").map((s) => s.trim()).filter(Boolean);
        if (lines.length === 0) return;

        const layouts = lines.map((line) => layoutPixels(line));
        const wmax = Math.max(...layouts.map((l) => l.width));
        const scale = el.getAttribute("data-pixel-size") === "sm" ? 0.65 : 1;

        const ns = "http://www.w3.org/2000/svg";
        const wrap = document.createElement("span");
        wrap.className = "pixel-stack";
        wrap.setAttribute("aria-hidden", "true");
        wrap.style.setProperty("--wmax", String(wmax));
        wrap.style.setProperty("--px-scale", String(scale));

        layouts.forEach((layout) => {
            const svg = document.createElementNS(ns, "svg");
            svg.setAttribute("viewBox", `0 0 ${layout.width} ${layout.height}`);
            svg.setAttribute("class", "pixel-svg");
            svg.style.setProperty("--w", String(layout.width));

            layout.glyphs.forEach((g) => {
                const group = document.createElementNS(ns, "g");
                g.cells.forEach(([cx, cy]) => {
                    const rect = document.createElementNS(ns, "rect");
                    rect.setAttribute("x", String(cx));
                    rect.setAttribute("y", String(cy));
                    rect.setAttribute("width", "0.9");
                    rect.setAttribute("height", "0.9");
                    rect.setAttribute("rx", "0.14");
                    rect.setAttribute("class", "pixel-cell");
                    group.appendChild(rect);
                });
                svg.appendChild(group);
            });
            wrap.appendChild(svg);
        });

        el.appendChild(wrap);

        const reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        if (!reduced) {
            const cells = wrap.querySelectorAll(".pixel-cell");
            setInterval(() => {
                if (document.hidden || cells.length === 0) return;
                const pick = cells[Math.floor(Math.random() * cells.length)];
                pick.classList.add("is-lit");
                setTimeout(() => pick.classList.remove("is-lit"), 750);
            }, 220);
        }
    }

    document.querySelectorAll("[data-pixel-lines]").forEach(renderPixelHeadline);

    // Subtle pointer sheen on glass surfaces
    document.addEventListener("pointermove", function (e) {
        const target = e.target.closest(".card, .recipe-card, .cuisine-card, .composer-card");
        if (!target) return;
        const rect = target.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return;
        const mx = ((e.clientX - rect.left) / rect.width) * 100;
        const my = ((e.clientY - rect.top) / rect.height) * 100;
        target.style.setProperty("--mx", `${mx.toFixed(1)}%`);
        target.style.setProperty("--my", `${my.toFixed(1)}%`);
    });

    // Animated typing placeholder for Home dish search
    const searchInput = document.getElementById("dish-search-input");
    const typingEl = document.getElementById("composer-typing-ph");
    const typingTextEl = document.getElementById("composer-typing-text");
    if (searchInput && typingEl && typingTextEl) {
        const examples = [
            "Garlic tomato pasta under 30 minutes...",
            "Spicy Indian curry with paneer or potatoes...",
            "High-protein chicken dinner, dairy-free...",
            "Quick Japanese or Thai stir-fry...",
        ];
        const reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        let idx = 0;
        let charIdx = 0;
        let deleting = false;

        function syncVisibility() {
            const hide = searchInput.value.length > 0 || document.activeElement === searchInput;
            typingEl.hidden = hide;
        }

        searchInput.addEventListener("focus", syncVisibility);
        searchInput.addEventListener("blur", syncVisibility);
        searchInput.addEventListener("input", syncVisibility);

        if (reduced) {
            typingTextEl.textContent = examples[0];
        } else {
            function tick() {
                if (!typingEl.hidden) {
                    const phrase = examples[idx];
                    if (!deleting) {
                        charIdx++;
                        typingTextEl.textContent = phrase.slice(0, charIdx);
                        if (charIdx >= phrase.length) {
                            deleting = true;
                            setTimeout(tick, 1800);
                            return;
                        }
                    } else {
                        charIdx--;
                        typingTextEl.textContent = phrase.slice(0, charIdx);
                        if (charIdx <= 0) {
                            deleting = false;
                            idx = (idx + 1) % examples.length;
                        }
                    }
                }
                setTimeout(tick, deleting ? 26 : 48);
            }
            tick();
        }
    }
})();
