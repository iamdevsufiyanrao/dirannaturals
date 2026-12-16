"use client";

import { useEffect } from "react";

/**
 * Opens and closes the mobile menu for every page. It listens in the capture phase and stops the
 * click so the older page scripts, which also bind the menu button, cannot toggle it a second time.
 */
export default function SiteChromeScript() {
  useEffect(() => {
    const onClick = (event: MouseEvent) => {
      const toggle = (event.target as Element | null)?.closest?.("[data-chrome-menu]");
      if (!toggle) return;
      event.stopPropagation();
      const links = toggle.closest("nav")?.querySelector(".nav-links");
      const open = links?.classList.toggle("open") ?? false;
      toggle.setAttribute("aria-expanded", String(open));
    };
    document.addEventListener("click", onClick, true);
    return () => document.removeEventListener("click", onClick, true);
  }, []);

  return null;
}
