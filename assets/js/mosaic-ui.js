/**
 * Mosaic UI Engine (Pure Vanilla JS + Native WebGL):
 * - WebGL GLSL sky shader (mosaic -> prism -> waves with bottom-up cell re-tiling & pointer light)
 * - Live Dark/Light & Ember/Ice shader uniform updates
 * - Inline SVG Pixel-Face Typography with fly-in intro, pointer repel (RADIUS=3.4), and accent shimmer
 * - 3D glass card tilt & pointer-tracking radial sheen
 * - 7x7 pixel SVG icon helper & animated typing placeholder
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

    const ICONS = {
        spark: "...#.../...#.../..###../#######/..###../...#.../...#...",
        eye: "......./..###../.#...#./#..#..#/.#...#./..###../.......",
        window: "#######/#.#.#.#/#######/#.....#/#.....#/#.....#/#######",
        bars: "......#/....#.#/....#.#/..#.#.#/..#.#.#/#.#.#.#/#######",
        bolt: "....##./...##../..##.../.######/...##../..##.../.##....",
        check: "......./......#/.....#./#...#../.#.#.../..#..../.......",
        arrow: "...#.../..###../.#.#.#./#..#..#/...#.../...#.../...#...",
        down: "...#.../...#.../...#.../#..#..#/.#.#.#./..###../...#...",
        "big-x": "#.....#/##...##/.##.##./...#.../.##.##./##...##/#.....#",
    };

    // Multi-frame SVG pixel art sprites
    // Palette key: '#' primary text ink, 'a' accent bright, 's' soft accent, 'd' muted ink, 'g' green, 'w' highlight
    const PIXEL_ARTS = {
        "dog-wag": {
            scale: 9,
            speed: "0.72s",
            frames: [
                [
                    "....#...#.......",
                    "....##.##.......",
                    "...#######......",
                    ".a###w####......",
                    ".#########......",
                    "...######.......",
                    "....aaaaa.......",
                    "....######......",
                    "....#######.....",
                    "....########.##.",
                    "....##..####....",
                    "....##..###.....",
                    "...###..####....",
                ],
                [
                    "....#...#.......",
                    "....##.##.......",
                    "...#######......",
                    ".a###w####......",
                    ".#########......",
                    "...######.......",
                    "....aaaaa.......",
                    "....######......",
                    "....########.##.",
                    "....#########...",
                    "....##..####....",
                    "....##..###.....",
                    "...###..####....",
                ],
                [
                    "....#...#.......",
                    "....##.##.......",
                    "...#######......",
                    ".a###d####......",
                    ".#########......",
                    "...######.......",
                    "....aaaaa....a..",
                    "....######..##..",
                    "....########....",
                    "....########....",
                    "....##..####....",
                    "....##..###.....",
                    "...###..####....",
                ],
            ],
        },
        "heart-bowl": {
            scale: 9,
            speed: "1.1s",
            frames: [
                [
                    ".....aa.aa....",
                    "....aaaaaaa...",
                    ".....aaaaa....",
                    ".......a......",
                    "..............",
                    "...d.....d....",
                    "....d.....d...",
                    ".############.",
                    ".############.",
                    "..##########..",
                    "...########...",
                    "....######....",
                ],
                [
                    "....s.....s...",
                    ".....aa.aa....",
                    "....aaaaaaa...",
                    ".....aaaaa....",
                    "...d...a..d...",
                    "....d.....d...",
                    "..............",
                    ".############.",
                    ".############.",
                    "..##########..",
                    "...########...",
                    "....######....",
                ],
            ],
        },
        "pantry-crate": {
            scale: 8,
            speed: "1.2s",
            frames: [
                [
                    "....gg..g.....",
                    "...g..gg......",
                    "...aaaa.dd....",
                    "...aaaa.ddd...",
                    ".############.",
                    ".#..#....#..#.",
                    ".############.",
                    "..#..#..#..#..",
                    "..##########..",
                ],
                [
                    "....gg..g..s..",
                    "...g..gg......",
                    "...aaaa.dd....",
                    "...aaaa.ddd...",
                    ".############.",
                    ".#..#....#..#.",
                    ".############.",
                    "..#..#..#..#..",
                    "..##########..",
                ],
            ],
        },
        "pan-sizzle": {
            scale: 10,
            speed: "0.9s",
            frames: [
                [
                    ".......s...a....",
                    ".....d...s......",
                    "....##########..",
                    "#####........#..",
                    "....##########..",
                    ".....########...",
                ],
                [
                    "......a....s....",
                    "........s...d...",
                    "....##########..",
                    "#####........#..",
                    "....##########..",
                    ".....########...",
                ],
            ],
        },
        "empty-plate": {
            scale: 10,
            speed: "1.2s",
            frames: [
                [
                    "#.#...####...#..",
                    "###..#....#..#..",
                    ".#..#..aa..#.##.",
                    ".#..#......#.##.",
                    ".#...#....#...#.",
                    ".#....####....#.",
                ],
                [
                    "#.#...####...#..",
                    "###..#....#..#..",
                    ".#..#..ss..#.##.",
                    ".#..#.a..a.#.##.",
                    ".#...#....#...#.",
                    ".#....####....#.",
                ],
            ],
        },
    };

    const reducedMotion = Boolean(
        window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches
    );

    function layoutPixels(text) {
        const normalized = String(text || "")
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/[\u2013\u2014]/g, "-");
        const glyphs = [];
        let x = 0;
        for (const ch of normalized) {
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

    // Populate inline 7x7 pixel icons
    function hydratePixelIcons() {
        const ns = "http://www.w3.org/2000/svg";
        document.querySelectorAll("[data-picon]").forEach((el) => {
            if (el.querySelector("svg")) return;
            const name = el.getAttribute("data-picon") || "spark";
            const rows = (ICONS[name] || ICONS.spark).split("/");
            const size = rows.length;
            const svg = document.createElementNS(ns, "svg");
            svg.setAttribute("viewBox", `0 0 ${size} ${size}`);
            svg.setAttribute("class", "mpt-picon");
            svg.setAttribute("aria-hidden", "true");
            svg.setAttribute("focusable", "false");
            rows.forEach((r, y) => {
                for (let x = 0; x < r.length; x++) {
                    if (r[x] === "#") {
                        const rect = document.createElementNS(ns, "rect");
                        rect.setAttribute("x", String(x + 0.08));
                        rect.setAttribute("y", String(y + 0.08));
                        rect.setAttribute("width", "0.84");
                        rect.setAttribute("height", "0.84");
                        rect.setAttribute("rx", "0.14");
                        svg.appendChild(rect);
                    }
                }
            });
            el.prepend(svg);
        });
    }

    function hydratePixelArt(root = document) {
        const ns = "http://www.w3.org/2000/svg";
        const scope = root && typeof root.querySelectorAll === "function" ? root : document;
        scope.querySelectorAll("[data-pixel-art]").forEach((el) => {
            const name = el.getAttribute("data-pixel-art") || "";
            const spec = PIXEL_ARTS[name];
            if (!spec || !Array.isArray(spec.frames) || spec.frames.length === 0) return;
            if (el.dataset.pixelArtRendered === name && el.querySelector("svg")) return;

            const rows0 = spec.frames[0];
            const cols = Math.max(...rows0.map((r) => r.length));
            const rowsCount = rows0.length;
            const pxAttr = Number(el.getAttribute("data-pixel-scale"));
            const px = pxAttr > 0 ? pxAttr : (spec.scale || 8);

            const svg = document.createElementNS(ns, "svg");
            svg.setAttribute("viewBox", `0 0 ${cols} ${rowsCount}`);
            svg.setAttribute("class", `pixel-art-svg pixel-art-frames-${spec.frames.length}`);
            svg.style.width = `${cols * px}px`;
            svg.style.height = `${rowsCount * px}px`;
            if (spec.speed) svg.style.setProperty("--px-art-speed", spec.speed);
            svg.setAttribute("aria-hidden", "true");
            svg.setAttribute("focusable", "false");

            spec.frames.forEach((rows, idx) => {
                const g = document.createElementNS(ns, "g");
                g.setAttribute("class", `px-art-frame px-art-frame-${idx}`);
                rows.forEach((rowStr, y) => {
                    for (let x = 0; x < rowStr.length; x++) {
                        const ch = rowStr[x];
                        if (ch === "." || ch === " ") continue;
                        const rect = document.createElementNS(ns, "rect");
                        rect.setAttribute("x", String(x + 0.08));
                        rect.setAttribute("y", String(y + 0.08));
                        rect.setAttribute("width", "0.84");
                        rect.setAttribute("height", "0.84");
                        rect.setAttribute("rx", "0.14");
                        const cls = ch === "#" ? "ink" : ch;
                        rect.setAttribute("class", `px-cell-${cls}`);
                        g.appendChild(rect);
                    }
                });
                svg.appendChild(g);
            });

            el.innerHTML = "";
            el.appendChild(svg);
            el.dataset.pixelArtRendered = name;
        });
    }

    // Pixel-face display headlines with fly-in assembly, pointer repel & shimmer
    function initPixelHeadlines() {
        const ns = "http://www.w3.org/2000/svg";
        const allHeroSvgs = [];

        document.querySelectorAll("[data-pixel-lines]").forEach((el) => {
            const raw = el.getAttribute("data-pixel-lines") || "";
            const lines = raw.split("|").map((s) => s.trim()).filter(Boolean);
            if (lines.length === 0) return;

            const layouts = lines.map((line) => layoutPixels(line));
            const wmax = Math.max(...layouts.map((l) => l.width + 1));
            const isSmall = el.getAttribute("data-pixel-size") === "sm";
            const isHero = el.closest(".mpt-hero") !== null;

            const wrap = document.createElement("span");
            wrap.className = "pixel-stack";
            wrap.setAttribute("aria-hidden", "true");
            wrap.style.setProperty("--wmax", String(wmax));
            wrap.style.setProperty("--px-scale", isSmall ? "0.72" : "1");

            const svgs = [];
            const allRects = [];

            layouts.forEach((layout) => {
                const vw = layout.width + 1;
                const vh = layout.height + 1;
                const svg = document.createElementNS(ns, "svg");
                svg.setAttribute("viewBox", `-0.5 -0.5 ${vw} ${vh}`);
                svg.setAttribute("class", "mpt-ptext");
                svg.style.setProperty("--w", String(vw));
                svg.style.setProperty("--wmax", String(wmax));
                svg.style.aspectRatio = `${vw} / ${vh}`;

                layout.glyphs.forEach((g) => {
                    const group = document.createElementNS(ns, "g");
                    group.setAttribute("class", "mpt-glyph");
                    g.cells.forEach(([cx, cy]) => {
                        const rect = document.createElementNS(ns, "rect");
                        const bx = cx + 0.06;
                        const by = cy + 0.06;
                        rect.setAttribute("x", String(bx));
                        rect.setAttribute("y", String(by));
                        rect.setAttribute("width", "0.88");
                        rect.setAttribute("height", "0.88");
                        rect.setAttribute("rx", "0.16");
                        rect.setAttribute("class", "mpt-px");
                        rect.dataset.x = String(bx);
                        rect.dataset.y = String(by);
                        group.appendChild(rect);
                        allRects.push(rect);
                    });
                    svg.appendChild(group);
                });

                wrap.appendChild(svg);
                svgs.push(svg);
                if (isHero) allHeroSvgs.push(svg);
            });

            el.appendChild(wrap);

            // Fly-in assembly on load (immediate for hero/above-fold, scroll-triggered for footer/sections)
            const isScrollReveal = el.hasAttribute("data-pixel-reveal");
            if (!reducedMotion && typeof Element.prototype.animate === "function") {
                const runAssembly = () => {
                    allRects.forEach((rect) => {
                        const dx = (Math.random() - 0.5) * 64;
                        const dy = (Math.random() - 0.5) * 44;
                        const sc = 0.2 + Math.random() * 1.9;
                        const delay = Math.random() * 520;
                        rect.animate(
                            [
                                { transform: `translate(${dx}px, ${dy}px) scale(${sc})`, opacity: 0 },
                                { transform: "translate(0px, 0px) scale(1)", opacity: 1 },
                            ],
                            {
                                duration: 1150,
                                delay,
                                easing: "cubic-bezier(0.16, 1, 0.3, 1)",
                                fill: "backwards",
                            }
                        );
                    });
                };

                if (isScrollReveal && "IntersectionObserver" in window) {
                    let assembled = false;
                    const io = new IntersectionObserver(
                        (entries) => {
                            entries.forEach((entry) => {
                                if (entry.isIntersecting && !assembled) {
                                    assembled = true;
                                    runAssembly();
                                    io.disconnect();
                                }
                            });
                        },
                        { threshold: 0.15 }
                    );
                    io.observe(el);
                } else {
                    runAssembly();
                }
            }

            // Pointer repel physics (RADIUS = 3.4 grid units)
            if (!reducedMotion) {
                const pts = svgs.map((svg) =>
                    Array.from(svg.querySelectorAll(".mpt-px")).map((rect) => ({
                        el: rect,
                        bx: Number(rect.dataset.x || 0),
                        by: Number(rect.dataset.y || 0),
                        cx: Number(rect.dataset.x || 0),
                        cy: Number(rect.dataset.y || 0),
                        tx: Number(rect.dataset.x || 0),
                        ty: Number(rect.dataset.y || 0),
                    }))
                );

                let lastPtr = { x: -1e5, y: -1e5 };
                let animId = 0;
                const RADIUS = 3.4;

                function stepPhysics() {
                    let moving = false;
                    svgs.forEach((svg, si) => {
                        const r = svg.getBoundingClientRect();
                        if (r.width <= 0) return;
                        const vbW = svg.viewBox.baseVal.width || 1;
                        const unit = r.width / vbW;
                        const ux = (lastPtr.x - r.left) / unit - 0.5;
                        const uy = (lastPtr.y - r.top) / unit - 0.5;

                        pts[si].forEach((p) => {
                            const dx = p.bx + 0.44 - ux;
                            const dy = p.by + 0.44 - uy;
                            const d = Math.hypot(dx, dy);
                            if (d < RADIUS) {
                                const push = (1 - d / RADIUS) * 1.55;
                                const nx = d > 0.001 ? dx / d : 0;
                                const ny = d > 0.001 ? dy / d : -1;
                                p.tx = p.bx + nx * push;
                                p.ty = p.by + ny * push;
                            } else {
                                p.tx = p.bx;
                                p.ty = p.by;
                            }

                            p.cx += (p.tx - p.cx) * 0.22;
                            p.cy += (p.ty - p.cy) * 0.22;
                            if (Math.abs(p.tx - p.cx) > 0.004 || Math.abs(p.ty - p.cy) > 0.004) {
                                moving = true;
                            } else {
                                p.cx = p.tx;
                                p.cy = p.ty;
                            }
                            p.el.setAttribute("x", p.cx.toFixed(3));
                            p.el.setAttribute("y", p.cy.toFixed(3));
                        });
                    });

                    if (moving) {
                        animId = requestAnimationFrame(stepPhysics);
                    } else {
                        animId = 0;
                    }
                }

                el.addEventListener("pointermove", (e) => {
                    if (e.pointerType !== "mouse") return;
                    lastPtr = { x: e.clientX, y: e.clientY };
                    if (!animId) animId = requestAnimationFrame(stepPhysics);
                });

                el.addEventListener("pointerleave", () => {
                    lastPtr = { x: -1e5, y: -1e5 };
                    if (!animId) animId = requestAnimationFrame(stepPhysics);
                });

                // Occasional accent shimmer across random pixels
                setInterval(() => {
                    if (document.hidden || allRects.length === 0) return;
                    const count = Math.min(5, allRects.length);
                    for (let i = 0; i < count; i++) {
                        const pick = allRects[Math.floor(Math.random() * allRects.length)];
                        setTimeout(() => {
                            pick.classList.add("is-lit");
                            setTimeout(() => pick.classList.remove("is-lit"), 780);
                        }, i * 85);
                    }
                }, 2200);
            }
        });
    }

    // Real-Time WebGL GLSL Sky (mosaic -> prism -> waves)
    function initWebGLSky() {
        const sky = document.querySelector(".mosaic-backdrop");
        if (!sky) return;

        const canvas = document.createElement("canvas");
        canvas.className = "mpt-canvas";
        sky.prepend(canvas);

        const gl = canvas.getContext("webgl", {
            antialias: false,
            premultipliedAlpha: false,
            powerPreference: "low-power",
        });

        if (!gl) {
            document.documentElement.setAttribute("data-sky", "fallback");
            canvas.remove();
            return;
        }

        const VERT = "attribute vec2 aPos;void main(){gl_Position=vec4(aPos,0.0,1.0);}";
        const FRAG = `precision highp float;
uniform vec2 uRes;
uniform float uTime;
uniform float uMix;
uniform vec2 uPtr;
uniform float uPtrOn;
uniform vec3 uAccent;
uniform float uLight;

float hash(vec2 p){ p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
float noise(vec2 p){
  vec2 i = floor(p); vec2 f = fract(p); vec2 u = f * f * (3.0 - 2.0 * f);
  return mix(mix(hash(i), hash(i + vec2(1.0, 0.0)), u.x), mix(hash(i + vec2(0.0, 1.0)), hash(i + vec2(1.0, 1.0)), u.x), u.y);
}
float fbm(vec2 p){ float v = 0.0; float a = 0.5; for (int i = 0; i < 4; i++){ v += a * noise(p); p = p * 2.03 + 17.0; a *= 0.5; } return v; }
vec3 spectrum(float x){ return 0.5 + 0.5 * cos(6.28318 * (x + vec3(0.0, 0.33, 0.67))); }

vec3 mosaic(vec2 frag){
  float cell = max(uRes.y / 30.0, 9.0);
  vec2 id = floor(frag / cell);
  vec2 f = fract(frag / cell);
  vec2 p = (id + 0.5) * cell / uRes.y;
  float ax = uRes.x / uRes.y;
  float t = uTime * 0.07;
  vec2 l1 = vec2(ax * 0.5 + 0.38 * sin(t * 2.1), 0.56 + 0.14 * cos(t * 1.7));
  vec2 l2 = vec2(ax * 0.5 - 0.55 * cos(t * 1.3), 0.2 + 0.1 * sin(t * 2.3));
  vec2 l3 = vec2(ax * 0.5 + 0.62 * cos(t * 0.9 + 2.0), 0.86 + 0.08 * sin(t * 1.1));
  float L = 0.62 * exp(-2.6 * dot(p - l1, p - l1)) + 0.42 * exp(-3.8 * dot(p - l2, p - l2)) + 0.3 * exp(-5.0 * dot(p - l3, p - l3));
  L += uPtrOn * 0.5 * exp(-14.0 * dot(p - uPtr, p - uPtr));
  float n = fbm(p * 3.0 + vec2(t * 1.6, -t * 1.1));
  L *= 0.45 + n;
  float h = hash(id);
  L *= 0.8 + 0.28 * sin(uTime * (0.5 + h * 1.4) + h * 40.0);
  L = clamp(L, 0.0, 1.0);
  L = floor(L * 8.0 + h * 0.6) / 8.0;
  vec2 q = abs(f - 0.5);
  float tile = smoothstep(0.47, 0.41, max(q.x, q.y));
  vec3 cool = vec3(0.60, 0.70, 0.86);
  vec3 warm = vec3(0.96, 0.88, 0.78);
  vec3 col = mix(cool, warm, smoothstep(0.25, 0.75, n)) * L * 0.62;
  col = mix(col, uAccent * L * 0.78, 0.22 * L);
  col *= tile * (0.82 + 0.36 * f.y);
  vec3 darkBase = col + vec3(0.012, 0.012, 0.016);
  vec3 lightTile = mix(vec3(0.94, 0.95, 0.97), mix(vec3(0.84, 0.89, 0.96), uAccent, 0.25), L * 0.65) * (0.93 + 0.07 * tile);
  return mix(darkBase, lightTile, uLight);
}

vec3 prism(vec2 frag){
  vec2 p = frag / uRes.y;
  float t = uTime * 0.05;
  vec3 col = mix(vec3(0.06, 0.08, 0.13), vec3(0.17, 0.22, 0.31), smoothstep(-0.2, 1.3, p.y + p.x * 0.15));
  float d = dot(p, normalize(vec2(1.0, -0.58)));
  float warp = fbm(vec2(d * 1.2 - t, p.y * 0.8 + t)) * 0.7;
  float bands = d * 2.6 + warp - t * 1.6;
  float s = fract(bands);
  float facet = smoothstep(0.0, 0.03, s) * (1.0 - smoothstep(0.03, 0.6, s));
  vec3 spec = spectrum(bands * 0.31 + p.y * 0.25 + t * 0.5);
  float beam = exp(-pow((d - (0.55 + 0.35 * sin(t * 2.0))) * 2.4, 2.0));
  col += spec * facet * (0.09 + 0.3 * beam);
  col += spec * beam * 0.06;
  float glint = pow(max(0.0, 1.0 - abs(s - 0.02) * 30.0), 3.0) * beam;
  col += vec3(0.9, 0.95, 1.0) * glint * 0.22;
  col += uAccent * 0.03;
  vec3 lightCol = mix(vec3(0.92, 0.94, 0.98), vec3(0.86, 0.90, 0.96), facet) + spec * facet * 0.08 + uAccent * 0.04;
  return mix(col, lightCol, uLight);
}

vec3 waves(vec2 frag){
  vec2 p = frag / uRes.y;
  float t = uTime * 0.11;
  vec3 col = mix(vec3(0.07, 0.04, 0.08), vec3(0.20, 0.11, 0.19), smoothstep(0.0, 1.1, p.y));
  for (int i = 0; i < 5; i++){
    float fi = float(i);
    float y = 0.52 + (fi - 2.0) * 0.055
      + 0.16 * sin(p.x * (1.5 + fi * 0.3) + t * (1.0 + fi * 0.22) + fi * 1.7)
      + 0.05 * sin(p.x * 3.7 - t * 1.4 + fi * 2.3);
    float dist = abs(p.y - y);
    vec3 c = spectrum(fi * 0.16 + p.x * 0.12 - t * 0.25);
    col += c * (exp(-dist * 42.0) * 0.28 + exp(-dist * 7.0) * 0.05);
  }
  col *= 0.88 + 0.24 * fbm(p * 2.2 + t);
  vec3 lightCol = mix(vec3(0.95, 0.93, 0.96), vec3(0.90, 0.88, 0.94), p.y) + (col - vec3(0.1)) * 0.18;
  return mix(col, lightCol, uLight);
}

void main(){
  vec2 frag = gl_FragCoord.xy;
  float m = clamp(uMix, 0.0, 2.0);
  vec3 a; vec3 b = vec3(0.0); float k;
  if (m < 1.0) { k = m; a = mosaic(frag); if (k > 0.001) b = prism(frag); }
  else { k = m - 1.0; a = prism(frag); if (k > 0.001) b = waves(frag); }
  float cell = max(uRes.y / 30.0, 9.0);
  float thr = hash(floor(frag / cell) + 7.0) * 0.65 + (frag.y / uRes.y) * 0.35;
  float w = smoothstep(thr - 0.06, thr + 0.06, k * 1.12 - 0.06);
  vec3 col = mix(a, b, w);
  vec2 uv = frag / uRes;
  float vig = smoothstep(1.25, 0.25, length((uv - 0.5) * vec2(1.0, 1.15)));
  col *= mix(0.55 + 0.45 * vig, 0.92 + 0.08 * vig, uLight);
  col += (hash(frag + fract(uTime)) - 0.5) / 255.0;
  gl_FragColor = vec4(col, 1.0);
}`;

        function compile(type, src) {
            const sh = gl.createShader(type);
            if (!sh) return null;
            gl.shaderSource(sh, src);
            gl.compileShader(sh);
            if (!gl.getShaderParameter(sh, gl.COMPILE_STATUS)) {
                gl.deleteShader(sh);
                return null;
            }
            return sh;
        }

        const vs = compile(gl.VERTEX_SHADER, VERT);
        const fs = compile(gl.FRAGMENT_SHADER, FRAG);
        const prog = gl.createProgram();
        if (!vs || !fs || !prog) {
            document.documentElement.setAttribute("data-sky", "fallback");
            canvas.remove();
            return;
        }
        gl.attachShader(prog, vs);
        gl.attachShader(prog, fs);
        gl.linkProgram(prog);
        if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) {
            document.documentElement.setAttribute("data-sky", "fallback");
            canvas.remove();
            return;
        }

        gl.useProgram(prog);
        const buf = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, buf);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
        const loc = gl.getAttribLocation(prog, "aPos");
        gl.enableVertexAttribArray(loc);
        gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

        const U = {
            res: gl.getUniformLocation(prog, "uRes"),
            time: gl.getUniformLocation(prog, "uTime"),
            mix: gl.getUniformLocation(prog, "uMix"),
            ptr: gl.getUniformLocation(prog, "uPtr"),
            ptrOn: gl.getUniformLocation(prog, "uPtrOn"),
            accent: gl.getUniformLocation(prog, "uAccent"),
            light: gl.getUniformLocation(prog, "uLight"),
        };

        document.documentElement.setAttribute("data-sky", "webgl");

        let w = 1;
        let h = 1;
        let dirty = true;
        let ptr = [0.5, 0.5];
        let ptrTarget = 0;
        let ptrOn = 0;
        let mixVal = 0;
        let targetMix = 0;

        function syncSize() {
            const rect = sky.getBoundingClientRect();
            const scale = Math.min(window.devicePixelRatio || 1, 1.5) * 0.75;
            w = Math.max(1, Math.round(rect.width * scale));
            h = Math.max(1, Math.round(rect.height * scale));
            canvas.width = w;
            canvas.height = h;
            gl.viewport(0, 0, w, h);
            dirty = true;
        }
        syncSize();
        window.addEventListener("resize", syncSize);

        function updateScrollMix() {
            const doc = document.documentElement;
            const maxScroll = Math.max(1, doc.scrollHeight - window.innerHeight);
            const ratio = Math.min(1, Math.max(0, window.scrollY / maxScroll));
            targetMix = ratio * 2.0;
            dirty = true;
        }
        updateScrollMix();
        window.addEventListener("scroll", updateScrollMix, { passive: true });

        document.addEventListener("pointermove", (e) => {
            const r = sky.getBoundingClientRect();
            ptr = [(e.clientX - r.left) / Math.max(1, r.height), (r.bottom - e.clientY) / Math.max(1, r.height)];
            ptrTarget = 1;
            dirty = true;
        });

        document.addEventListener("pointerleave", () => {
            ptrTarget = 0;
        });

        const t0 = performance.now();
        function frame(now) {
            requestAnimationFrame(frame);
            if (document.hidden) return;
            if (reducedMotion && !dirty) return;
            dirty = false;

            const isLight = document.documentElement.getAttribute("data-theme") === "light";
            const accent = document.documentElement.getAttribute("data-accent") === "ice"
                ? [0.55, 0.78, 1.0]
                : [1.0, 0.62, 0.4];

            ptrOn += (ptrTarget - ptrOn) * 0.08;
            mixVal += (targetMix - mixVal) * (reducedMotion ? 1 : 0.12);

            gl.uniform2f(U.res, w, h);
            gl.uniform1f(U.time, reducedMotion ? 12.0 : (now - t0) / 1000);
            gl.uniform1f(U.mix, mixVal);
            gl.uniform2f(U.ptr, ptr[0], ptr[1]);
            gl.uniform1f(U.ptrOn, reducedMotion ? 0 : ptrOn);
            gl.uniform3f(U.accent, accent[0], accent[1], accent[2]);
            gl.uniform1f(U.light, isLight ? 1.0 : 0.0);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        }
        requestAnimationFrame(frame);

        // Ensure theme toggle immediately marks WebGL canvas dirty even in reduced motion
        const observer = new MutationObserver(() => {
            dirty = true;
        });
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ["data-theme", "data-accent"] });
    }

    // Card pointer-tracking sheen + 3D tilt (perspective 900px)
    function initGlassTilt() {
        document.addEventListener("pointermove", (e) => {
            const card = e.target.closest(".card, .mpt-glass, .recipe-card, .cuisine-card, .mpt-composer");
            if (!card) return;
            const r = card.getBoundingClientRect();
            if (r.width <= 0 || r.height <= 0) return;

            const mx = ((e.clientX - r.left) / r.width) * 100;
            const my = ((e.clientY - r.top) / r.height) * 100;
            card.style.setProperty("--mx", `${mx.toFixed(1)}%`);
            card.style.setProperty("--my", `${my.toFixed(1)}%`);

            if (!reducedMotion && e.pointerType === "mouse" && card.matches(".recipe-card, .cuisine-card, .mpt-tilt")) {
                const x = (e.clientX - r.left) / r.width - 0.5;
                const y = (e.clientY - r.top) / r.height - 0.5;
                card.style.transform = `perspective(900px) rotateX(${(-y * 5.5).toFixed(2)}deg) rotateY(${(x * 5.5).toFixed(2)}deg) translateY(-2px)`;
            }
        });

        document.addEventListener("pointerout", (e) => {
            const card = e.target.closest && e.target.closest(".recipe-card, .cuisine-card, .mpt-tilt");
            if (!card) return;
            if (!e.relatedTarget || !card.contains(e.relatedTarget)) {
                card.style.transform = "";
            }
        });
    }

    // Animated typing placeholder inside the Home composer using actual catalog dish titles
    function initTypingPlaceholder() {
        const searchInput = document.getElementById("dish-search-input");
        const typingEl = document.getElementById("composer-typing-ph");
        const typingTextEl = document.getElementById("composer-typing-text");
        if (!searchInput || !typingEl || !typingTextEl) return;

        let examples = [];
        try {
            const parsed = JSON.parse(searchInput.getAttribute("data-typing-samples") || "[]");
            if (Array.isArray(parsed)) {
                examples = parsed.filter((s) => typeof s === "string" && s.trim() !== "");
            }
        } catch (_) {}
        if (examples.length === 0) {
            examples = ["Palak Paneer Skillet", "Garlic Tomato Pasta", "Classic Masala Omelette", "Vegetable Fried Rice"];
        }

        function syncVisibility() {
            const hide = searchInput.value.length > 0 || document.activeElement === searchInput;
            typingEl.hidden = hide;
        }

        searchInput.addEventListener("focus", syncVisibility);
        searchInput.addEventListener("blur", syncVisibility);
        searchInput.addEventListener("input", syncVisibility);

        if (reducedMotion) {
            typingTextEl.textContent = examples[0];
            return;
        }

        let idx = 0;
        let charIdx = 0;
        let deleting = false;

        function tick() {
            if (!typingEl.hidden) {
                const phrase = examples[idx];
                if (!deleting) {
                    charIdx++;
                    typingTextEl.textContent = phrase.slice(0, charIdx);
                    if (charIdx >= phrase.length) {
                        deleting = true;
                        setTimeout(tick, 2000);
                        return;
                    }
                } else {
                    charIdx = Math.max(0, charIdx - 2);
                    typingTextEl.textContent = phrase.slice(0, charIdx);
                    if (charIdx === 0) {
                        deleting = false;
                        idx = (idx + 1) % examples.length;
                        setTimeout(tick, 360);
                        return;
                    }
                }
            }
            setTimeout(tick, deleting ? 18 : 38);
        }
        setTimeout(tick, 700);
    }

    // Scroll choreography (hero fade/lift on scroll + footer back-to-top + image fallback)
    function initScrollAndAssets() {
        const hero = document.querySelector(".mpt-hero");
        const heroHead = hero ? hero.querySelector(".hero-head") : null;
        const cue = document.getElementById("hero-scroll-cue");

        if (hero && !reducedMotion) {
            const onScroll = () => {
                const h = Math.max(1, hero.offsetHeight);
                const p = Math.min(1, Math.max(0, window.scrollY / (h * 0.72)));
                if (heroHead) {
                    heroHead.style.opacity = String(Math.max(0, 1 - p * 1.15));
                    heroHead.style.transform = `translateY(${(-p * 28).toFixed(1)}px)`;
                }
                if (cue) {
                    cue.style.opacity = String(Math.max(0, 1 - p * 2.5));
                }
            };
            window.addEventListener("scroll", onScroll, { passive: true });
            onScroll();
        }

        const topBtn = document.getElementById("footer-back-to-top");
        if (topBtn) {
            topBtn.addEventListener("click", () => {
                window.scrollTo({ top: 0, behavior: reducedMotion ? "auto" : "smooth" });
            });
        }

        const FALLBACK_IMG = "https://www.themealdb.com/images/media/meals/wvqpwt1468339226.jpg";
        document.addEventListener(
            "error",
            (e) => {
                const img = e.target;
                if (!(img instanceof HTMLImageElement)) return;
                if (img.dataset.fallbackApplied) return;
                img.dataset.fallbackApplied = "1";
                img.src = FALLBACK_IMG;
            },
            true
        );
    }

    window.MosaicUI = {
        hydratePixelIcons,
        hydratePixelArt,
    };

    initWebGLSky();
    hydratePixelIcons();
    hydratePixelArt(document);
    initPixelHeadlines();
    initGlassTilt();
    initTypingPlaceholder();
    initScrollAndAssets();
})();
