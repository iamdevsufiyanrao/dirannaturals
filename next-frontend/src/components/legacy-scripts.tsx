"use client";

import { useEffect, useRef } from "react";

const scriptPromises = new Map<string, Promise<void>>();
let lastRouteKey: string | undefined;

function loadScript(source: string): Promise<void> {
  const existing = scriptPromises.get(source);
  if (existing) {
    return existing;
  }

  const loading = new Promise<void>((resolve, reject) => {
    const script = document.createElement("script");
    script.src = `${source}?v=${process.env.DIRAN_ASSET_VERSION ?? "dev"}`;
    script.async = false;
    script.onload = () => resolve();
    script.onerror = () => reject(new Error(`Unable to load ${source}`));
    document.body.appendChild(script);
  }).catch((error: unknown) => {
    scriptPromises.delete(source);
    throw error;
  });

  scriptPromises.set(source, loading);
  return loading;
}

type LegacyScriptsProps = {
  sources: string[];
  routeKey: string;
};

export default function LegacyScripts({ sources, routeKey }: LegacyScriptsProps) {
  const sourceKey = sources.join("|");
  const previousRouteKey = useRef(routeKey);

  useEffect(() => {
    let cancelled = false;
    const routeChanged = lastRouteKey !== undefined && lastRouteKey !== routeKey;
    lastRouteKey = routeKey;

    void sourceKey.split("|").reduce(
      (pending, source) => pending.then(() => loadScript(source)),
      Promise.resolve(),
    ).then(() => {
      if (!cancelled && (previousRouteKey.current !== routeKey || routeChanged)) {
        previousRouteKey.current = routeKey;
        window.dispatchEvent(new Event("diran:route-change"));
      }
    }).catch((error: unknown) => {
      console.error("Could not initialize the Diran Naturals page.", error);
    });

    return () => {
      cancelled = true;
    };
  }, [routeKey, sourceKey]);

  return null;
}
