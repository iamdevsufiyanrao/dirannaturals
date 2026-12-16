/* Generated from next-frontend/src/lib/article-html.ts — edit that file, then regenerate. */
(() => {
/**
 * Cleans article HTML before it is shown on the storefront.
 *
 * Several articles were saved with every closing tag missing (`<h2>Title<br><p>Text<br><li>Item`),
 * so browsers nested the whole article inside the first heading. When that is detected the
 * blocks are rebuilt; in every case pasted inline styles (fonts, colours, margins) are removed so
 * the article uses the site's own typography.
 */
const BLOCK_START = /<(h[1-6]|p|ul|ol|li|blockquote)\b[^>]*>/gi;
const BLOCK_END = /<\/(h[1-6]|p|ul|ol|li|blockquote)>/i;
/** Inline styles an editor may set on purpose; pasted fonts, sizes and margins are dropped. */
const KEPT_STYLES = ["text-align", "color", "background-color", "text-decoration", "width", "height", "float"];
function cleanAttributes(html, keepStyles) {
    return html
        .replace(/\s+on[a-z]+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi, "")
        .replace(/javascript\s*:/gi, "")
        .replace(/\s+(?:class|data-[\w-]+)\s*=\s*("[^"]*"|'[^']*')/gi, "")
        .replace(/\s+style\s*=\s*("([^"]*)"|'([^']*)')/gi, (_match, _quoted, double, single) => {
        const kept = String(double ?? single ?? "")
            .split(";")
            .map((rule) => rule.trim())
            .filter((rule) => {
            const property = rule.split(":")[0]?.trim().toLowerCase();
            return keepStyles ? KEPT_STYLES.includes(property) : property === "text-align";
        });
        return kept.length ? ` style="${kept.join("; ")}"` : "";
    })
        .replace(/<span>([\s\S]*?)<\/span>/gi, "$1");
}
function trimBreaks(html) {
    return html
        .replace(/^(\s|&nbsp;|<br\s*\/?>)+/i, "")
        .replace(/(\s|&nbsp;|<br\s*\/?>)+$/i, "");
}
function textLength(html) {
    return html.replace(/<[^>]+>/g, "").replace(/&nbsp;/g, " ").trim().length;
}
/** Re-closes inline tags inside one block whose closing tags were lost. */
const ANCHOR = /<a\b[^>]*>/gi;
const hrefOf = (tag) => tag.match(/href\s*=\s*["']([^"']*)["']/i)?.[1] ?? "";
/**
 * Re-closes inline tags inside one block whose closing tags were lost. `previousHref` is the last
 * link of the block before: when the same link reopens at the start of this block it is a copy the
 * browser made of the unclosed link, not real content, and is dropped.
 */
function repairInline(inner, previousHref) {
    const startsBold = /^(\s*<a\b[^>]*>)*\s*<(strong|b)\b[^>]*>/i.test(inner);
    let html = inner.replace(/<\/?(strong|b|em|i|u)\b[^>]*>/gi, "").replace(/<\/a>/gi, "");
    let leading = html.match(/^\s*(<a\b[^>]*>\s*)+/i)?.[0] ?? "";
    if (leading && previousHref && [...leading.matchAll(ANCHOR)].every((tag) => hrefOf(tag[0]) === previousHref)) {
        html = html.slice(leading.length);
        leading = "";
    }
    html = trimBreaks(html.slice(leading.length));
    leading = leading.match(ANCHOR)?.[0] ?? "";
    // One link at a time: a new link closes the one before it.
    let open = Boolean(leading);
    html = html.replace(ANCHOR, (tag) => {
        const result = open ? `</a>${tag}` : tag;
        open = true;
        return result;
    });
    if (startsBold && textLength(html)) {
        const colon = html.replace(/<[^>]+>/g, (tag) => "\u0000".repeat(tag.length)).indexOf(":");
        const lineBreak = html.search(/<br\s*\/?>/i);
        let cut = html.length;
        if (colon > -1 && colon < 140 && (lineBreak === -1 || colon < lineBreak))
            cut = colon + 1;
        else if (lineBreak > -1)
            cut = lineBreak;
        html = `<strong>${html.slice(0, cut)}</strong>${html.slice(cut)}`;
    }
    return `${leading}${html}${open ? "</a>" : ""}`;
}
function lastHref(html, fallback) {
    const tags = html.match(ANCHOR);
    return tags ? hrefOf(tags[tags.length - 1]) : fallback;
}
function rebuildBlocks(html) {
    const tokens = [];
    const matches = [...html.matchAll(BLOCK_START)];
    const before = html.slice(0, matches[0]?.index ?? html.length);
    if (textLength(before))
        tokens.push({ tag: "p", open: "<p>", inner: before });
    matches.forEach((match, index) => {
        const start = (match.index ?? 0) + match[0].length;
        const end = matches[index + 1]?.index ?? html.length;
        tokens.push({ tag: match[1].toLowerCase(), open: match[0], inner: html.slice(start, end) });
    });
    const output = [];
    let list = null;
    const closeList = () => {
        if (list)
            output.push(`</${list}>`);
        list = null;
    };
    let previousHref = "";
    for (const token of tokens) {
        const inner = repairInline(token.inner, previousHref);
        previousHref = lastHref(token.inner, "");
        if (token.tag === "ul" || token.tag === "ol") {
            // A list opened right after a list item is a lost `</li></ul>`, not real nesting.
            if (!list) {
                list = token.tag;
                output.push(`<${token.tag}>`);
            }
            if (textLength(inner))
                output.push(`<li>${inner}</li>`);
            continue;
        }
        if (token.tag === "li") {
            if (!list) {
                list = "ul";
                output.push("<ul>");
            }
            if (textLength(inner))
                output.push(`<li>${inner}</li>`);
            continue;
        }
        closeList();
        if (!textLength(inner))
            continue;
        const open = token.open.replace(/^<[a-z0-9]+/i, `<${token.tag}`);
        // Headings lose their inline bold markers; their own weight is enough.
        const content = /^h[1-6]$/.test(token.tag) ? inner.replace(/<\/?strong>/g, "") : inner;
        output.push(`${open}${content}</${token.tag}>`);
    }
    closeList();
    return output.join("\n");
}
function normalizeArticleHtml(raw) {
    const source = String(raw ?? "");
    const hasBlocks = BLOCK_START.test(source);
    BLOCK_START.lastIndex = 0;
    // Broken legacy content was pasted from another page, so none of its styling is kept.
    if (hasBlocks && !BLOCK_END.test(source))
        return rebuildBlocks(cleanAttributes(source, false));
    return cleanAttributes(source, true);
}

window.DiranNormalizeArticleHtml = normalizeArticleHtml;
})();
