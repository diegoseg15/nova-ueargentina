(() => {
    const STORAGE_KEY = "nova.sidebar.collapsed";
    const MOBILE_QUERY = "(max-width: 760px)";

    const body = document.body;
    const mediaQuery = window.matchMedia(MOBILE_QUERY);

    const collapseButton = document.querySelector("[data-sidebar-toggle]");
    const mobileOpenButton = document.querySelector("[data-sidebar-mobile-toggle]");
    const mobileCloseElements = document.querySelectorAll("[data-sidebar-close]");

    function isMobile() {
        return mediaQuery.matches;
    }

    function setCollapsedState(isCollapsed) {
        if (isMobile()) {
            return;
        }

        body.classList.toggle("is-sidebar-collapsed", isCollapsed);
        collapseButton?.setAttribute("aria-expanded", String(!isCollapsed));
        localStorage.setItem(STORAGE_KEY, String(isCollapsed));
    }

    function openMobileSidebar() {
        body.classList.add("is-sidebar-mobile-open");
    }

    function closeMobileSidebar() {
        body.classList.remove("is-sidebar-mobile-open");
    }

    const savedCollapsedState = localStorage.getItem(STORAGE_KEY) === "true";
    setCollapsedState(savedCollapsedState);

    collapseButton?.addEventListener("click", () => {
        if (isMobile()) {
            openMobileSidebar();
            return;
        }

        const nextState = !body.classList.contains("is-sidebar-collapsed");
        setCollapsedState(nextState);
    });

    mobileOpenButton?.addEventListener("click", openMobileSidebar);

    mobileCloseElements.forEach((element) => {
        element.addEventListener("click", closeMobileSidebar);
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            closeMobileSidebar();
        }
    });

    document.querySelectorAll(".sidebar a").forEach((link) => {
        link.addEventListener("click", () => {
            if (isMobile()) {
                closeMobileSidebar();
            }
        });
    });

    mediaQuery.addEventListener("change", () => {
        closeMobileSidebar();

        const collapsedState = localStorage.getItem(STORAGE_KEY) === "true";
        setCollapsedState(collapsedState);
    });
})();