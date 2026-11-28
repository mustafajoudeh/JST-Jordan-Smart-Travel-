import { getCurrentUser, hasSession, logout } from "../api/auth";

export function initHome() {
    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    const finePointer = window.matchMedia(
        "(hover: hover) and (pointer: fine) and (min-width: 1024px)",
    ).matches;
    const hero = document.querySelector(".cinematic-hero");

    // Desktop-only, deliberately restrained image movement. It is disabled for reduced motion.
    if (hero && finePointer && !reducedMotion) {
        let framePending = false;
        let latestPointer = null;

        const updateHeroPosition = () => {
            if (!latestPointer) {
                framePending = false;
                return;
            }

            const bounds = hero.getBoundingClientRect();
            const x =
                (latestPointer.clientX - bounds.left) / bounds.width - 0.5;
            const y =
                (latestPointer.clientY - bounds.top) / bounds.height - 0.5;

            hero.style.setProperty("--hero-shift-x", `${x * -5}px`);
            hero.style.setProperty("--hero-shift-y", `${y * -3}px`);
            framePending = false;
        };

        hero.addEventListener(
            "pointermove",
            (event) => {
                latestPointer = event;
                if (!framePending) {
                    framePending = true;
                    window.requestAnimationFrame(updateHeroPosition);
                }
            },
            { passive: true },
        );

        hero.addEventListener(
            "pointerleave",
            () => {
                latestPointer = null;
                hero.style.setProperty("--hero-shift-x", "0px");
                hero.style.setProperty("--hero-shift-y", "0px");
            },
            { passive: true },
        );
    }

    // Reveal content only when IntersectionObserver is available and motion is allowed.
    if (!reducedMotion && "IntersectionObserver" in window) {
        document.documentElement.classList.add("has-motion");

        const revealObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("is-visible");
                        observer.unobserve(entry.target);
                    }
                });
            },
            {
                rootMargin: "0px 0px -7% 0px",
                threshold: 0.08,
            },
        );

        document.querySelectorAll(".reveal-on-scroll").forEach((element) => {
            revealObserver.observe(element);
        });
    }

    // Responsive public navigation.
    const menuButton = document.querySelector("[data-menu-toggle]");
    const menu = document.querySelector("[data-site-nav]");

    const closeMenu = () => {
        menuButton?.setAttribute("aria-expanded", "false");
        menuButton?.setAttribute("aria-label", "Open navigation");
        menu?.classList.remove("is-open");
    };

    menuButton?.addEventListener("click", () => {
        const expanded = menuButton.getAttribute("aria-expanded") === "true";
        menuButton.setAttribute("aria-expanded", String(!expanded));
        menuButton.setAttribute(
            "aria-label",
            expanded ? "Open navigation" : "Close navigation",
        );
        menu?.classList.toggle("is-open", !expanded);
    });

    menu?.querySelectorAll("a").forEach((link) => {
        link.addEventListener("click", closeMenu);
    });

    document.addEventListener("click", (event) => {
        if (
            menuButton?.getAttribute("aria-expanded") === "true" &&
            !menu?.contains(event.target) &&
            !menuButton.contains(event.target)
        ) {
            closeMenu();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (
            event.key === "Escape" &&
            menuButton?.getAttribute("aria-expanded") === "true"
        ) {
            closeMenu();
            menuButton.focus();
        }
    });

    // Preserve the existing authentication-aware navigation behavior.
    const authenticated = hasSession();
    document
        .querySelector("[data-auth-links]")
        ?.classList.toggle("hidden", authenticated);
    document
        .querySelector("[data-authenticated-links]")
        ?.classList.toggle("hidden", !authenticated);

    const user = getCurrentUser();
    const dashboardLink = document.querySelector("[data-home-dashboard]");
    if (user && dashboardLink) {
        dashboardLink.href =
            user.role === "system_admin" ? "/admin/dashboard" : "/workspace";
    }

    document.querySelectorAll("[data-logout]").forEach((button) => {
        button.addEventListener("click", () => logout());
    });
}
