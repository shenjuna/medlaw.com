(() => {
  const MOBILE_BREAKPOINT = 1160;
  let ticking = false;

  const syncSection = (section) => {
    const main = section.querySelector(".medlaw-archive-main");
    const railStack = section.querySelector(".medlaw-rail-stack");
    if (!main || !railStack) {
      return;
    }

    if (window.innerWidth <= MOBILE_BREAKPOINT) {
      railStack.style.minHeight = "";
      return;
    }

    railStack.style.minHeight = "";
    const mainHeight = Math.ceil(main.getBoundingClientRect().height);
    if (mainHeight > 0) {
      railStack.style.minHeight = `${mainHeight}px`;
    }
  };

  const syncAll = () => {
    document.querySelectorAll(".medlaw-archive-layout").forEach((section) => {
      syncSection(section);
    });
  };

  const requestSync = () => {
    if (ticking) {
      return;
    }
    ticking = true;
    window.requestAnimationFrame(() => {
      syncAll();
      ticking = false;
    });
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", requestSync, { once: true });
  } else {
    requestSync();
  }

  window.addEventListener("load", requestSync);
  window.addEventListener("resize", requestSync);

  if ("ResizeObserver" in window) {
    const observer = new ResizeObserver(() => {
      requestSync();
    });

    const bindObserver = () => {
      document.querySelectorAll(".medlaw-archive-layout .medlaw-archive-main").forEach((el) => {
        observer.observe(el);
      });
    };

    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", bindObserver, { once: true });
    } else {
      bindObserver();
    }
  }
})();

