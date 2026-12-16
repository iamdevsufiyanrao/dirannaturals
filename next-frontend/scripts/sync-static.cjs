const { cp, mkdir, readFile, readdir, writeFile } = require("node:fs/promises");
const path = require("node:path");

const root = path.resolve(__dirname, "../..");
const publicDirectory = path.resolve(__dirname, "../public");
const scripts = [
  "api-client.js",
  "cart-drawer.js",
  "cart.js",
  "checkout.js",
  "pdp.js",
  "script.js",
  "site-pages.js",
];
const styles = [
  "cart-drawer.css",
  "commerce.css",
  "dynamic-store.css",
  "frontend-dynamic.css",
  "home-footer.css",
  "pdp-interactions.css",
  "pdp.css",
  "psd-responsive.css",
  "style.css",
];

async function copyRootFiles(extension) {
  const entries = await readdir(root, { withFileTypes: true });

  await Promise.all(
    entries
      .filter((entry) => entry.isFile() && path.extname(entry.name) === extension)
      .map((entry) => cp(path.join(root, entry.name), path.join(publicDirectory, entry.name))),
  );
}

async function syncStaticFiles() {
  await mkdir(publicDirectory, { recursive: true });
  const appStylesDirectory = path.resolve(__dirname, "../src/app/styles");
  await mkdir(appStylesDirectory, { recursive: true });

  await Promise.all([
    copyRootFiles(".html"),
    copyRootFiles(".css"),
    ...scripts.map((script) => cp(path.join(root, script), path.join(publicDirectory, script))),
    ...styles.map(async (style) => {
      const contents = await readFile(path.join(root, style), "utf8");
      await writeFile(
        path.join(appStylesDirectory, style),
        contents.replace(/url\((["']?)assets\//g, "url($1/assets/"),
      );
    }),
    cp(path.join(root, "assets"), path.join(publicDirectory, "assets"), { recursive: true }),
    cp(path.join(root, "admin"), path.join(publicDirectory, "admin"), { recursive: true }),
  ]);
}

syncStaticFiles().catch((error) => {
  console.error("Could not sync the existing storefront into Next.js public files.", error);
  process.exitCode = 1;
});
